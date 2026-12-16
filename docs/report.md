# Báo cáo: Hệ thống tiếp nhận bảo hành và sửa chữa thiết bị

## 1. Yêu cầu và phạm vi

Hệ thống cho nhân viên cửa hàng tiếp nhận thiết bị đến bảo hành/sửa chữa: kiểm tra hạn bảo hành, mở phiếu, giữ linh kiện cần thay, theo dõi vòng đời phiếu và hủy phiếu.

| Yêu cầu của đề | Cách đáp ứng |
|---|---|
| ≥ 3 dịch vụ nghiệp vụ, tiến trình riêng, giao tiếp qua API | Warranty (8001), Repair (8002), Inventory (8003), REST/JSON qua HTTP |
| Mỗi dịch vụ có trách nhiệm và dữ liệu riêng | Mỗi dịch vụ một schema MySQL, không khóa ngoại và không query chéo (mục 3) |
| Một quy trình phối hợp cả 3 dịch vụ | Tạo phiếu: Warranty → Repair → Inventory (mục 5.1) |
| Một dịch vụ dùng ở ≥ 2 quy trình | Inventory dùng ở tạo phiếu (giữ), hủy phiếu (trả) và bắt đầu sửa (dùng) |
| Giao diện đủ cho luồng chính | Gateway: đăng nhập, danh sách, tạo phiếu, chi tiết, đổi trạng thái, hủy, kho (giao diện tạm) |
| Đăng nhập xử lý hợp lý, không tính là dịch vụ nghiệp vụ | Gateway đăng nhập session và phân quyền theo vai trò (mục 6.5), dịch vụ con chỉ nhận request có `X-Service-Key` |
| Giả lập dịch vụ ngoài với trạng thái thành công/lỗi/chậm | Inventory nhận `X-Simulate: fail | slow | commit-then-timeout` khi `APP_SIMULATE=true` |
| Xử lý ≥ 2 vấn đề đặc thù | Cả bốn: đồng thời, yêu cầu lặp, lỗi giữa quy trình (bù trừ), hủy/đổi (mục 6) |
| Chậm không phải lỗi: tra trạng thái trước khi gửi lại/hủy/bù trừ | Mục 6.3 |

Ngoài phạm vi (đã thu gọn): thanh toán, thông báo, phân quyền theo vai trò, hàng đợi/broker, phân trang.

## 2. Kiến trúc

```mermaid
flowchart LR
  U[Nhân viên<br/>trình duyệt] -->|session| G[gateway :8000<br/>đăng nhập, giao diện]
  G -->|X-Service-Key| R[repair-service :8002<br/>phiếu, saga]
  G --> W[warranty-service :8001]
  G --> I[inventory-service :8003]
  G --> N[notification-service :8004<br/>thông báo Telegram]
  R --> W
  R --> I
  R -.->|outbox + relay| N
  G --- DG[(wr_gateway)]
  R --- DR[(wr_repair)]
  W --- DW[(wr_warranty)]
  I --- DI[(wr_inventory)]
  N --- DN[(wr_notification)]
```

- Gateway không chứa nghiệp vụ: xác thực nhân viên, gọi dịch vụ và hiển thị.
- Repair là bộ điều phối (saga) của luồng tạo phiếu và hủy phiếu.
- Notification nhận sự kiện bất đồng bộ từ Repair (mục 6.9) và gửi tin qua bot Telegram.
- Mỗi dịch vụ theo luồng Controller → Validator → Service → Repository → Model.
- Công nghệ: Laravel 13, PHP 8.4, MySQL 8, chạy bằng `./run-all.sh` hoặc `docker compose up --build`.

## 3. Dữ liệu từng dịch vụ

| Dịch vụ | Bảng | Cột chính |
|---|---|---|
| Warranty | `devices` | `serial` UNIQUE, `model`, `purchase_date`, `warranty_months`, `repair_count`, `max_free_repairs` (mặc định 3), `image`, `is_active` (xoá thiết bị chỉ đặt false, không xoá dòng) (đường dẫn file trên disk `device_images` của Warranty, trống thì gateway dùng biểu tượng mặc định) |
| Warranty | `warranty_repairs` | `serial`, `ref` UNIQUE (mỗi lần sửa bảo hành một dòng, chống đếm trùng) |
| Repair | `tickets` | `serial`, `customer`, `phone`, `issue`, `in_warranty`, `status`, `part_id`, `qty`, `idempotency_key` UNIQUE, `request_hash`, `failure_reason`, `unit_price` (giá linh kiện chốt lúc giữ hàng), `labor_fee`, `technician_id` + `technician_name` (id người dùng ở gateway, không khóa ngoại) |
| Repair | `ticket_events` | `ticket_id`, `from_status`, `to_status`, `note` (lịch sử đổi trạng thái) |
| Inventory | `parts` | `name`, `available`, `type` (enum `PartType`), `brand`, `price` (VND), `image` (đường dẫn file trên disk `part_images` của Inventory, trống thì gateway dùng ảnh mẫu theo loại), `description`, `is_active`, `low_stock_threshold` (tồn từ mức này trở xuống là "sắp hết") |
| Inventory | `stock_movements` | sổ xuất nhập kho chỉ thêm dòng: `part_id`, `type` (INITIAL / ADJUST_IN / ADJUST_OUT / RESERVE / RELEASE / CONSUME), `quantity`, `balance_after`, `ref`, `actor`, `note` |
| Inventory | `reservations` | `ref` UNIQUE, `part_id`, `qty`, `unit_price` (giá chốt lúc giữ), `status` (RESERVED / RELEASED / CONSUMED) |
| Repair | `outbox_events` | hộp thư đi: `event_id` UNIQUE, `type`, `payload` (JSON), `status` (PENDING / SENT / DEAD), `attempts`, `last_error` |
| Notification | `notifications` | `event_id` UNIQUE, `type`, `ticket_id`, `to_status`, `channel`, `message`, `status` (PENDING / SENT / SKIPPED / FAILED), `error`, `sent_at` |
| Gateway | `users` | tài khoản nhân viên, cột `role` (`ADMIN` / `STAFF` / `TECHNICIAN`) |

Vòng đời phiếu:

```mermaid
stateDiagram-v2
  [*] --> PENDING: tạo phiếu
  PENDING --> RECEIVED: giữ được linh kiện
  PENDING --> FAILED: hết hàng / chắc chắn chưa giữ được
  RECEIVED --> REPAIRING: bắt đầu sửa (Inventory consume)
  REPAIRING --> DONE
  DONE --> RETURNED
  RECEIVED --> CANCELLED: hủy (Inventory release)
```

`PENDING` còn lại khi chưa thể xác định kết quả giữ linh kiện, lệnh đối soát sẽ xử lý tiếp.

## 4. Hợp đồng API

Mọi request tới dịch vụ con cần header `X-Service-Key`. Lỗi trả dạng `{ "message": "...", "error_code": "..." }`. Bộ request mẫu đầy đủ: `postman/warranty-repair.postman_collection.json`.

### Warranty (8001)

| Method | Đường dẫn | Kết quả |
|---|---|---|
| GET | `/devices` | Danh sách thiết bị kèm `valid`, `expires_at`, `repair_count` |
| POST | `/devices` | Đăng ký: body `{serial, model, purchase_date (Y-m-d, không ở tương lai), warranty_months (1-120), max_free_repairs (1-20, tuỳ chọn, mặc định 3)}`, thêm file `image` (jpg/png/webp, tối đa 2 MB) thì gửi multipart, 201, 409 `device_exists`, 422 `validation_failed` |
| GET | `/devices/{serial}/image` | Trả ảnh thiết bị đã tải lên (phục vụ qua API có `X-Service-Key`), 404 `image_not_found` nếu chưa có ảnh |
| PUT | `/devices/{serial}` | Sửa `model`, `purchase_date`, `warranty_months`, `max_free_repairs` (không đổi serial và `repair_count`), kèm file `image` thì gửi multipart `POST` + `_method=PUT` (ảnh mới thay ảnh cũ), `reset_image=1` bỏ ảnh, 404 `device_not_found` |
| DELETE | `/devices/{serial}` | Xoá (ẩn) thiết bị, idempotent, thiết bị biến khỏi `GET /devices` và tra cứu bảo hành (404), nhưng phiếu đang chạy vẫn ghi nhận được lượt sửa. Đăng ký lại serial đã xoá thì khôi phục và giữ `repair_count` |
| GET | `/warranty/{serial}` | `data: {serial, model, purchase_date, warranty_months, expires_at, repair_count, max_free_repairs, valid, invalid_reason}`, `invalid_reason` là `expired` hoặc `repair_limit_reached` (hết hạn xét trước), 404 `device_not_found` |
| POST | `/warranty/{serial}/repairs` | Body `{ref}`, ghi nhận một lần sửa bảo hành, idempotent theo `ref`: 201 lần đầu, 200 gửi lại (không đếm thêm) |

### Inventory (8003)

| Method | Đường dẫn | Kết quả |
|---|---|---|
| GET | `/parts?low_stock=` | Danh sách linh kiện đang hoạt động: tồn kho, `low_stock_threshold`, `is_low_stock`, loại, hãng, giá, ảnh, mô tả, `low_stock=1` chỉ lấy linh kiện sắp hết |
| GET | `/parts/{id}/movements` | 50 biến động kho gần nhất của linh kiện (mới nhất trước): `type`, `quantity`, `balance_after`, `ref`, `actor`, `note`, `created_at`, 404 `part_not_found` |
| GET | `/parts/{id}` | Một linh kiện, 404 `part_not_found` (kể cả đã xoá) |
| POST | `/parts` | Thêm, body `{name, type, available, price, brand?, description?, image?}` (JSON, hoặc multipart khi kèm file `image`: jpg/png/webp ≤ 2 MB, không nhận SVG), 201, 409 `part_exists` nếu trùng tên (gửi lại không tạo bản thứ hai), 422 `validation_failed` |
| GET | `/parts/{id}/image` | Trả ảnh đã tải lên (phục vụ qua API có `X-Service-Key`, file không nằm trong `public/`), 404 `image_not_found` nếu chưa có ảnh |
| PUT | `/parts/{id}` | Sửa thông tin (kèm file `image` thì gửi POST + `_method=PUT` dạng multipart vì PHP không đọc multipart của PUT, ảnh mới thay và xoá ảnh cũ, `reset_image=1` bỏ ảnh, không gửi gì thì giữ nguyên), `stock_delta` (nguyên, âm/dương) cộng/trừ kho nguyên tử cùng giao dịch, không ghi đè số tuyệt đối, 409 `out_of_stock` nếu giảm quá số còn, 409 `part_exists` |
| POST | `/parts/{id}/stock-in` | Nhập thêm hàng, body `{quantity, note?}` (`quantity` nguyên 1-100000), cộng kho nguyên tử và ghi sổ `ADJUST_IN` kèm `note` (trống thì ghi "Nhập kho") và người thao tác (`X-User`), 422 `validation_failed`, 404 `part_not_found` |
| DELETE | `/parts/{id}` | "Xoá" = ẩn (`is_active=false`), không xoá dòng vì phiếu và lượt giữ còn tham chiếu, idempotent về kết quả (lần hai 404), linh kiện đã ẩn không nhận lượt giữ mới nhưng lượt giữ cũ vẫn trả/dùng được |
| POST | `/reservations` | Body `{ref, part_id, qty}`, trả kèm `unit_price` (giá chốt lúc giữ), 201 giữ mới, 200 gửi lại cùng `ref`, 409 `out_of_stock`, 404 `part_not_found` |
| GET | `/reservations/{ref}` | Tra lượt giữ, 404 `reservation_not_found` |
| POST | `/reservations/{ref}/release` | Trả kho, idempotent, 409 `already_consumed` |
| POST | `/reservations/{ref}/consume` | Đánh dấu đã dùng, idempotent, 409 `already_released` |

### Notification (8004)

| Method | Đường dẫn | Kết quả |
|---|---|---|
| POST | `/notifications` | Body `{event_id, type, ticket_id, serial, customer, to_status}`, idempotent theo `event_id`: 201 xử lý lần đầu, 200 nhận lại sự kiện đã gửi (không gửi tin thứ hai), trạng thái `SENT`, hoặc `SKIPPED` khi chưa cấu hình bot, 422 `validation_failed`, 503 `delivery_failed` khi Telegram lỗi (bản ghi `FAILED`, gửi lại cùng `event_id` sẽ thử lại) |
| GET | `/notifications?ticket_id=` | 50 thông báo gần nhất (mới nhất trước), lọc theo phiếu nếu có |

### Repair (8002)

| Method | Đường dẫn | Kết quả |
|---|---|---|
| POST | `/tickets` | Header `Idempotency-Key` bắt buộc, body `{serial, customer, phone, issue, part_id, qty, technician_id?, technician_name?}` (có kỹ thuật viên thì phiếu được phân công ngay lúc tạo, gateway luôn gửi kèm). 201 tạo mới, 200 gửi lại, 202 chưa rõ kết quả (PENDING), 409 `out_of_stock` / `idempotency_key_conflict`, 422 `device_not_found` / `validation_failed`, 503 `warranty_unavailable` / `inventory_unavailable` |
| GET | `/stats` | Số liệu dashboard: `total`, `by_status` (đủ mọi trạng thái), `in_warranty`, `out_of_warranty`, `created_today`, `top_parts` (`[{part_id, qty}]`, chỉ tính phiếu đã giữ được linh kiện) |
| GET | `/tickets?status=&technician_id=` | Danh sách (mới nhất trước, tối đa 100), mỗi phiếu có `unit_price`, `labor_fee`, `technician_*` và `total_fee` |
| GET | `/tickets/{id}` | Chi tiết kèm `events` |
| POST | `/tickets/{id}/status` | Body `{status}`, 422 `invalid_transition`, 503 khi Inventory lỗi (phiếu giữ nguyên) |
| POST | `/tickets/lookup` | Tra cứu công khai: body `{id?, phone?}`, nhập một trong hai hoặc cả hai (cả hai thì phải cùng khớp, phone so theo chữ số), trả danh sách `[{id, status, in_warranty, total_fee, timeline[{status, at}]}]`. Chỉ có `phone` thì trả tối đa 10 phiếu mới nhất của số đó. Không có ghi chú nội bộ, không khớp thì 404 `ticket_not_found` (cùng một thông báo), thiếu cả hai thì 422 |
| POST | `/tickets/{id}/assign` | Body `{technician_id, technician_name}`, chỉ khi phiếu `RECEIVED`/`REPAIRING`, ngược lại 409 `ticket_not_open`, ghi vào lịch sử |
| POST | `/tickets/{id}/quote` | Body `{labor_fee}` (0-10.000.000 VND), chỉ khi `RECEIVED`/`REPAIRING`/`DONE`, ngược lại 409 `ticket_not_open` |
| POST | `/tickets/{id}/cancel` | 409 `ticket_pending` / `cancel_not_allowed` |
| POST | `/tickets/reconcile` | Body `{older_than}` (giây, mặc định 60), trả `{checked, received, failed, pending}` |

Header `X-Simulate` gửi tới Repair được chuyển tiếp xuống Inventory. Giao diện gateway không có ô chọn lỗi giả lập, demo bằng `curl` hoặc `scripts/e2e.sh`.

## 5. Sơ đồ tuần tự

### 5.1 Tạo phiếu (cả 3 dịch vụ)

```mermaid
sequenceDiagram
  participant G as Gateway
  participant R as Repair
  participant W as Warranty
  participant I as Inventory
  G->>R: POST /tickets (Idempotency-Key)
  R->>R: tìm key cũ (có thì trả phiếu cũ)
  R->>W: GET /warranty/{serial}
  W-->>R: valid, expires_at
  R->>R: lưu phiếu PENDING (key UNIQUE)
  R->>I: POST /reservations (ref=T{id})
  I-->>R: 201 RESERVED
  R->>R: PENDING → RECEIVED
  R-->>G: 201 phiếu
```

### 5.2 Hủy phiếu

```mermaid
sequenceDiagram
  participant G as Gateway
  participant R as Repair
  participant I as Inventory
  G->>R: POST /tickets/{id}/cancel
  R->>R: khóa dòng phiếu, kiểm tra trạng thái RECEIVED
  R->>I: POST /reservations/T{id}/release
  I-->>R: RELEASED (kho được cộng lại)
  R->>R: RECEIVED → CANCELLED
  R-->>G: 200
```

### 5.3 Giữ linh kiện bị timeout (trạng thái chưa rõ)

```mermaid
sequenceDiagram
  participant R as Repair
  participant I as Inventory
  R->>I: POST /reservations (ref=T7)
  Note over I: ghi DB xong rồi trả lời chậm
  I--xR: timeout 3 giây
  R->>I: GET /reservations/T7
  I-->>R: RESERVED
  R->>R: PENDING → RECEIVED (không giữ lần hai)
```

Nếu tra cứu trả 404 thì Repair gửi lại cùng `ref` một lần (idempotent), sau đó tra thêm một lần nữa. Chỉ khi chắc chắn kho không có lượt giữ mới đánh `FAILED`, không tra được thì để `PENDING`.

## 6. Xử lý các vấn đề đặc thù

### 6.1 Đồng thời

Trừ kho bằng một câu lệnh nguyên tử `UPDATE parts SET available = available - :qty WHERE id = :id AND available >= :qty`, số dòng bị ảnh hưởng bằng 0 nghĩa là hết hàng. Hai lệnh cùng tranh linh kiện cuối: đúng một lệnh thắng, kho không âm. `release`/`consume` khóa dòng lượt giữ (`SELECT ... FOR UPDATE`) để không cộng/dùng hai lần. Repair khóa dòng phiếu khi đổi trạng thái hoặc hủy nên hai thao tác trùng nhau phải xếp hàng.

Mọi thay đổi số tồn (nhập ban đầu, điều chỉnh tay, giữ, trả, dùng) ghi thêm một dòng `stock_movements` trong cùng giao dịch với lệnh đổi kho, kèm `balance_after`, nên sổ và số tồn không thể lệch nhau, lệnh bị từ chối hay rollback thì không để lại dòng nào, và gửi lại cùng `ref` không ghi thêm. Người thao tác (`actor`) đến từ header `X-User` (email đăng nhập) do gateway gửi, Repair chuyển tiếp xuống Inventory, dịch vụ con không xác thực người dùng, chỉ ghi nhận để truy vết.

### 6.2 Yêu cầu lặp

- Repair: `Idempotency-Key` UNIQUE, gửi lại trả phiếu cũ (200), không tạo phiếu hay giữ kho lần nữa. Cùng key nhưng khác nội dung (`request_hash`) trả 409. Hai yêu cầu cùng key song song: ràng buộc UNIQUE đảm bảo chỉ một phiếu.
- Inventory: `ref` UNIQUE, giữ lại cùng `ref` trả lượt cũ, `release`/`consume` lặp trả kết quả cũ.
- Gateway: form mang sẵn khóa sinh một lần, nên bấm đúp hay F5 chỉ tạo một phiếu.

### 6.3 Lỗi giữa quy trình và trạng thái chưa rõ

Phân biệt hai loại kết quả khi gọi dịch vụ khác:

| Loại | Dấu hiệu | Xử lý |
|---|---|---|
| Rõ: bị từ chối | HTTP 4xx nghiệp vụ (hết hàng, không tìm thấy) | Kết thúc ngay: phiếu `FAILED` |
| Chưa rõ | Timeout, mất kết nối, 5xx | Không đoán: tra `GET /reservations/{ref}` trước khi gửi lại, hủy hay bù trừ |

- Tạo phiếu: quy trình ở mục 5.3. Phiếu `PENDING` quá 60 giây được đối soát bằng `php artisan tickets:reconcile` hoặc `POST /tickets/reconcile`.
- Hủy phiếu: nếu `release` bị timeout thì tra lượt giữ, đã `RELEASED` thì coi như hủy thành công, chưa rõ thì trả 503 và giữ phiếu nguyên để thử lại.
- Bắt đầu sửa: `consume` timeout thì tra lượt giữ, đã `CONSUMED` thì phiếu sang `REPAIRING`, chưa rõ thì trả 503 và giữ `RECEIVED`, gửi lại an toàn vì `consume` idempotent.
- Warranty chỉ đọc nên lỗi ở bước này không lưu gì, client gửi lại bình thường.

### 6.4 Hủy và đổi

Chỉ hủy được phiếu `RECEIVED` (trả linh kiện). Phiếu `PENDING` trả 409 `ticket_pending`, phiếu đang sửa, đã xong hoặc đã trả trả 409 `cancel_not_allowed` vì linh kiện đã dùng. Hủy lặp trả 200 và không cộng kho lần hai. Đổi trạng thái chỉ theo thứ tự `RECEIVED → REPAIRING → DONE → RETURNED`.

### 6.5 Phân quyền

Gateway là nơi duy nhất biết người dùng, quyền được kiểm bằng Laravel Gate theo vai trò và áp vào route (`can:`), đồng thời ẩn nút trên giao diện. Thao tác trái quyền trả 403, không có request nào đi tiếp tới dịch vụ phía sau. Vai trò không hợp lệ trong CSDL không có quyền nào.

| Thao tác | `ADMIN` | `STAFF` | `TECHNICIAN` |
|---|---|---|---|
| Xem phiếu, chi tiết, kho | Có | Có | Có |
| Tạo phiếu | Có | Có | Không |
| Hủy phiếu | Có | Có | Không |
| Đổi trạng thái sửa chữa | Có | Không | Có |
| Đối soát phiếu chờ | Có | Không | Không |
| Phân công kỹ thuật viên | Có | Có | Không |
| Đặt phí công | Có | Không | Có |
| Thêm, sửa, xoá linh kiện, điều chỉnh tồn kho | Có | Không | Không |

Ảnh linh kiện: byte nằm trên disk `part_images` của Inventory (`PART_IMAGES_DISK`, mặc định `local` = `storage/app/private`, đổi `s3` khi chạy nhiều instance), tên file ngẫu nhiên, DB chỉ giữ đường dẫn. Gateway không lưu file: nhận form, chuyển sang Inventory dạng multipart, rồi phục vụ ảnh qua route `GET /inventory/{id}/image` (cần đăng nhập, URL có `?v=tên-file` để cache an toàn). Linh kiện chưa có ảnh dùng ảnh SVG mẫu theo loại ở `gateway/public/images/parts`.

### 6.6 Hạn mức sửa miễn phí (Warranty ↔ Repair)

Bảo hành còn hiệu lực khi chưa quá hạn VÀ thiết bị đã sửa miễn phí dưới `max_free_repairs` lần (đặt riêng cho từng thiết bị lúc đăng ký, mặc định 3). Số lần sửa thuộc dữ liệu của Warranty nên Repair không tự đếm: khi phiếu trong bảo hành (`in_warranty`) chuyển sang `DONE`, Repair gọi `POST /warranty/{serial}/repairs` với `ref = T{ticketId}` ngay trong giao dịch chuyển trạng thái. Lời gọi idempotent nhờ `warranty_repairs.ref` UNIQUE nên timeout rồi gửi lại không đếm hai lần, Warranty không trả lời thì giao dịch rollback, phiếu giữ nguyên `REPAIRING` và client gửi lại sau (đếm thiếu còn tệ hơn là chậm). Phiếu đã tạo lúc còn lượt vẫn được xử lý nốt dù lần sửa của nó làm thiết bị hết lượt.

### 6.7 Tra cứu công khai

Khách vào `/track` ở gateway, không đăng nhập. Gateway giới hạn 10 lần mỗi phút theo IP (`throttle:10,1`, quá thì 429 mà không gọi sang Repair) vì mã phiếu tăng dần nên kẻ dò chỉ có số điện thoại để đoán. Repair đối chiếu mã phiếu và số điện thoại (chỉ so chữ số), sai bên nào cũng trả cùng một lỗi 404 để không lộ mã phiếu nào tồn tại, và chỉ trả trạng thái, chi phí, mốc thời gian, các dòng lịch sử cùng trạng thái (phân công, đổi phí công) bị loại vì là ghi chú nội bộ.

### 6.8 Chi phí và phân công (snapshot giá giữa các dịch vụ)

Giá linh kiện nằm ở Inventory nhưng phí khách trả phải ổn định theo thời điểm tiếp nhận. Vì vậy Inventory ghi giá hiện tại vào lượt giữ (`reservations.unit_price`, gửi lại cùng `ref` vẫn trả giá cũ), Repair đọc giá đó từ phản hồi giữ hàng (hoặc từ lượt giữ tra lại sau timeout) và lưu vào phiếu (`tickets.unit_price`) trong cùng giao dịch chuyển `PENDING → RECEIVED`. Đổi giá trong kho sau đó không ảnh hưởng phiếu cũ. `total_fee = 0` nếu còn bảo hành, ngược lại `unit_price × qty + labor_fee`. Phí công chỉnh được tới lúc `DONE`, phân công chỉ khi `RECEIVED`/`REPAIRING`. Cả hai ghi một dòng vào lịch sử phiếu nhưng không phát thông báo vì trạng thái không đổi. Kỹ thuật viên là người dùng của gateway: gateway lấy tên từ CSDL của mình rồi gửi `technician_id` và `technician_name` sang Repair, nên Repair không cần truy cập schema của gateway.

### 6.9 Thông báo bất đồng bộ (outbox)

Tạo `notification-service` thứ 5 để tách việc báo tin khỏi luồng xử lý phiếu: gửi tin chậm hoặc lỗi không được làm chậm hay làm hỏng thao tác của nhân viên.

- Outbox: mỗi lần phiếu đổi trạng thái (trừ `PENDING` nội bộ), Repair ghi một dòng `outbox_events` trong cùng giao dịch với việc đổi trạng thái và ghi lịch sử (`applyTransition`). Phiếu đã đổi thì chắc chắn có sự kiện, giao dịch rollback thì sự kiện cũng mất. Repair không bao giờ gọi Notification trong request của người dùng.
- Relay: lệnh `php artisan outbox:relay` chạy nền (trong `run-all.sh`, và container `repair-relay` ở Docker) lấy sự kiện `PENDING` theo thứ tự `id` rồi gọi `POST /notifications` với `event_id`. Dịch vụ nhận lỗi hoặc không trả lời thì dừng lượt đó (giữ thứ tự thông báo của một phiếu), thử lại sau vài giây, kèm ngắt mạch. Bị từ chối vì dữ liệu sai (4xx) thì đánh dấu `DEAD` để không kẹt hàng đợi.
- Giao ít nhất một lần và khử trùng: relay có thể gửi lại một sự kiện (mất phản hồi, chạy hai lần), nên Notification coi `event_id` là khóa idempotent (UNIQUE): sự kiện đã `SENT`/`SKIPPED` chỉ trả bản ghi cũ. Giới hạn còn lại: nếu Telegram đã nhận tin mà phản hồi bị mất thì lần gửi lại có thể làm tin hiện hai lần (Telegram không có khóa idempotent).
- Telegram: `TELEGRAM_BOT_TOKEN` và `TELEGRAM_CHAT_ID` đọc từ `.env`, chưa đặt thì trạng thái `SKIPPED` (chạy được khi dev). Tin gửi dạng văn bản thuần, không `parse_mode`, token không được ghi vào log hay phản hồi lỗi.
- Gateway hiển thị mục "Thông báo đã gửi" ở trang phiếu, dịch vụ thông báo lỗi chỉ ẩn mục này.

### 6.10 Dashboard (ghép dữ liệu ở gateway)

Trang `/dashboard` (trang đích sau khi đăng nhập) là API composition: gateway gọi `GET /stats` của Repair, `GET /devices` của Warranty và `GET /parts` của Inventory, rồi ghép lại, ví dụ lấy tên linh kiện từ Inventory cho `top_parts` của Repair vì Repair chỉ biết `part_id`. Ba nguồn được gọi độc lập, nguồn nào lỗi thì chỉ các ô dùng nguồn đó hiện "Không lấy được dữ liệu", trang vẫn hiện. Không dịch vụ nào query chéo schema của dịch vụ khác.

### 6.11 Truy vết và ngắt mạch

- `X-Request-Id`: middleware `RequestId` ở cả 5 app nhận mã hợp lệ từ phía gọi (8-64 ký tự `A-Za-z0-9._-`) hoặc tự sinh UUID, đưa vào `Context` (nên tự có trong mọi dòng log dạng `{"request_id": ...}`), trả lại ở header phản hồi, và `ServiceGateway`/`ServiceClient` chuyển tiếp sang dịch vụ tiếp theo. Một thao tác trên giao diện vì vậy tìm được ở log của cả gateway, repair, warranty và inventory bằng cùng một mã.
- Ngắt mạch (`App\Support\CircuitBreaker`, ở Gateway và Repair): đếm lỗi liên tiếp theo từng dịch vụ trong Cache (mất kết nối, timeout, 5xx, 4xx nghiệp vụ không tính). Đủ 5 lần trong 60 giây thì mở mạch 20 giây: gọi ngay bị từ chối mà không chờ timeout. Hết 20 giây là "nửa mở": một lần lỗi nữa mở lại ngay, một lần thành công đóng hẳn.
- Với Repair, mạch mở được coi như "chưa rõ kết quả" giống timeout: saga không tự kết luận thất bại, phiếu `PENDING` chờ đối soát. Ở Gateway, mạch mở trả `service_unavailable` kèm thông báo "đang tạm ngưng", trang vẫn hiện như khi dịch vụ chết.

## 7. Kiểm thử

Lệnh chạy và cách tái hiện nằm ở `README.md`. Kết quả của lần chạy cuối:

| Loại | Phạm vi | Kết quả |
|---|---|---|
| PHPUnit `warranty-service` | tra cứu, hết hạn, serial lạ, sai key, đăng ký thiết bị, hạn mức sửa miễn phí idempotent | 12 test đạt |
| PHPUnit `inventory-service` | giữ/trả/dùng, idempotent theo ref, hết hàng, simulate fail, CRUD linh kiện, sổ xuất nhập, giá chốt lúc giữ | 33 test đạt |
| PHPUnit `repair-service` | tạo phiếu, idempotency, timeout trước/sau khi ghi, lỗi liên tục, PENDING, đối soát, vòng đời, hủy, outbox, thống kê, chi phí và phân công, đếm lần sửa bảo hành, tra cứu công khai, ngắt mạch | 59 test đạt |
| PHPUnit `notification-service` | nhận sự kiện idempotent, gửi Telegram thành công/lỗi/chưa cấu hình, truy vết | 8 test đạt |
| PHPUnit `gateway` | chặn khách chưa đăng nhập, đăng nhập, form, chuyển `Idempotency-Key`, xử lý lỗi dịch vụ, phân quyền theo vai trò, dashboard, kho, thiết bị, chi phí/phân công, tra cứu công khai và giới hạn tần suất | 60 test đạt |
| `scripts/e2e.sh` (curl, dịch vụ thật, MySQL) | 13 nhóm tình huống gồm simulate `fail`/`slow`/`commit-then-timeout`, đăng nhập, phân quyền qua gateway và thông báo outbox | đạt ở lần chạy trước khi thêm nhóm 13 (outbox) và kiểm dashboard, chưa chạy lại sau đó |
| `scripts/concurrency.sh` | 10 yêu cầu song song vào linh kiện còn 1, cùng `ref`, cùng `Idempotency-Key` | đúng 1 thành công, kho = 0, một phiếu |
| `postman/*.json` | 66 request có script kiểm tra, chạy bằng Collection Runner | chưa chạy thử trong Postman |

Ghi chú: test PHPUnit chạy trên SQLite in-memory nên không kiểm khóa dòng của MySQL, phần đó được kiểm bằng `scripts/concurrency.sh`.

## 8. Phân công và tự đánh giá

| Hạng mục | Người thực hiện | Mức hoàn thành |
|---|---|---|
| Thiết kế kiến trúc, 4 ứng dụng, Docker | Nhóm 1 người | Hoàn thành |
| Warranty, Inventory, Repair (backend) | Nhóm 1 người | Hoàn thành |
| Gateway (đăng nhập, giao diện tạm) | Nhóm 1 người | Hoàn thành giao diện tạm, sẽ làm đẹp sau |
| Kiểm thử, Postman, báo cáo | Nhóm 1 người | Hoàn thành, Postman chưa chạy thử |

Hạn chế đã biết:

- Phân quyền chỉ kiểm ở Gateway, dịch vụ con không biết người dùng và lịch sử phiếu không ghi nhân viên nào đã thao tác.
- Đối soát phải chạy tay (không có lịch tự động). Nút đối soát trên giao diện luôn dùng `older_than=0` nên bỏ qua ngưỡng 60 giây vốn để tránh đụng phiếu đang được xử lý, chỉ nên bấm khi đã chắc không có yêu cầu tạo phiếu nào đang chạy.
- Khóa dòng phiếu giữ trong lúc gọi Inventory nên mỗi phiếu chỉ xử lý được một thao tác tại một thời điểm.
- Seed Inventory chỉ thêm linh kiện còn thiếu (không ghi đè tồn kho). Seed Warranty tính lại ngày mua theo ngày chạy, nên tình trạng còn/hết hạn của thiết bị mẫu có thể đổi sau khi seed lại.

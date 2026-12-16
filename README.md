# Hệ thống tiếp nhận bảo hành và sửa chữa thiết bị

Đồ án môn học: hệ thống kiến trúc vi dịch vụ gồm 5 app Laravel (PHP 8.4, MySQL), mỗi app là một tiến trình riêng với schema MySQL riêng, giao tiếp với nhau qua REST/JSON. Báo cáo đầy đủ (kiến trúc, dữ liệu, sơ đồ tuần tự, xử lý lỗi, kết quả kiểm thử) nằm ở [docs/report.md](docs/report.md).

## Kiến trúc

```
Trình duyệt ──► gateway :8000 ──┬──► warranty-service :8001   (wr_warranty)
 (session login, Blade UI)      ├──► repair-service   :8002   (wr_repair) ──► warranty-service
                                │                                          └─► inventory-service
                                ├──► inventory-service :8003  (wr_inventory)
                                └──► notification-service :8004 (wr_notification) ──► Telegram bot
 repair-service ─ outbox (bảng outbox_events) ─ tiến trình relay ─► notification-service
```

| App | Cổng | Vai trò | Schema |
|---|---|---|---|
| `gateway` | 8000 | Đăng nhập, giao diện, gọi các dịch vụ (không tính là dịch vụ nghiệp vụ) | `wr_gateway` |
| `warranty-service` | 8001 | Tra cứu hạn bảo hành theo serial | `wr_warranty` |
| `repair-service` | 8002 | Phiếu tiếp nhận, vòng đời trạng thái, hủy, điều phối saga | `wr_repair` |
| `inventory-service` | 8003 | Tồn kho, giữ/trả/dùng linh kiện, mô phỏng lỗi | `wr_inventory` |
| `notification-service` | 8004 | Nhận sự kiện đổi trạng thái phiếu, gửi tin qua bot Telegram, lưu lịch sử | `wr_notification` |

Nguyên tắc chính:

- Mỗi dịch vụ chỉ truy cập CSDL của mình, không khóa ngoại và không query chéo schema.
- Dịch vụ con chỉ nhận request có đúng header `X-Service-Key`.
- Ghi liên dịch vụ idempotent: `Idempotency-Key` ở Repair, `ref` UNIQUE ở Inventory.
- Timeout không có nghĩa là thất bại: tra lại trạng thái (`GET /reservations/{ref}`) trước khi gửi lại, hủy hoặc bù trừ.
- Trừ kho nguyên tử bằng `UPDATE ... WHERE available >= qty`, nên đặt hàng đồng thời không làm âm kho.
- Truy vết: mọi request mang `X-Request-Id` (gateway sinh, các dịch vụ chuyển tiếp) và mã này nằm trong mọi dòng log.
- Chịu lỗi: Gateway và Repair ngắt mạch khi một dịch vụ lỗi liên tiếp (5 lần), mở mạch 20 giây rồi tự thử lại.

## Chức năng

- Tạo phiếu tiếp nhận: kiểm tra bảo hành, lưu phiếu, giữ linh kiện (Warranty → Repair → Inventory).
- Vòng đời phiếu: `RECEIVED → REPAIRING → DONE → RETURNED`, hủy phiếu (chỉ khi mới tiếp nhận) trả linh kiện về kho.
- Chống gửi trùng, xử lý timeout/trạng thái chưa rõ, đối soát phiếu `PENDING`.
- Giao diện tạm cho nhân viên: đăng nhập, danh sách, tạo phiếu, chi tiết và thao tác, tồn kho.
- Tạo phiếu bắt buộc chọn kỹ thuật viên phụ trách. Kỹ thuật viên chỉ thấy và thao tác các phiếu được giao cho mình, quản trị và tiếp nhận thấy tất cả.
- Lịch sử xuất nhập kho theo từng linh kiện (ai, khi nào, phiếu nào), nhập thêm hàng kèm ghi chú và cảnh báo "Sắp hết" theo ngưỡng của từng linh kiện. Ba thẻ thống kê ở trang kho bấm để lọc.
- Thông báo bất đồng bộ: mỗi lần phiếu đổi trạng thái, Repair ghi một sự kiện vào outbox cùng giao dịch, tiến trình relay gửi sang `notification-service`, nơi gửi tin qua bot Telegram. Dịch vụ thông báo chết thì phiếu vẫn xử lý bình thường, sự kiện chờ và được gửi lại, không gửi trùng.
- Khách tra cứu phiếu không cần đăng nhập tại `/track` (nhập mã phiếu hoặc số điện thoại, một trong hai là đủ, giới hạn 10 lần/phút): chỉ thấy trạng thái, chi phí và mốc thời gian, không thấy ghi chú nội bộ, không khớp thì báo "không tìm thấy". Tra bằng số điện thoại ra tối đa 10 phiếu mới nhất.
- Đăng ký thiết bị bảo hành ở trang Thiết bị, mỗi thiết bị được sửa miễn phí tối đa 3 lần: Repair báo Warranty mỗi khi phiếu trong bảo hành sửa xong (idempotent), đủ 3 lần thì thiết bị hết bảo hành dù còn hạn.
- Chi phí và phân công: giá linh kiện được chốt vào phiếu lúc giữ hàng (đổi giá kho sau đó không làm lệch phiếu cũ), phí công do kỹ thuật viên đặt, khách trả 0 nếu còn bảo hành, phân công kỹ thuật viên và lọc "Phiếu giao cho tôi".
- Dashboard tổng quan: số phiếu theo trạng thái, trong/ngoài bảo hành, linh kiện sắp hết và dùng nhiều nhất, ghép từ cả ba dịch vụ (một dịch vụ lỗi chỉ ẩn ô của nó).
- Phân quyền theo vai trò ở Gateway (xem bảng dưới).

## Phân quyền

Phân quyền kiểm ở Gateway (route `can:` và ẩn nút trên giao diện), thao tác trái quyền trả 403 và không gọi sang dịch vụ phía sau. Các dịch vụ con vẫn chỉ xác thực bằng `X-Service-Key`, không biết người dùng là ai.

| Thao tác | `ADMIN` | `STAFF` (tiếp nhận) | `TECHNICIAN` (kỹ thuật) |
|---|---|---|---|
| Xem phiếu, chi tiết, kho | Có | Có | Có |
| Tạo phiếu | Có | Có | Không |
| Hủy phiếu | Có | Có | Không |
| Đổi trạng thái sửa chữa | Có | Không | Có |
| Đối soát phiếu chờ | Có | Không | Không |
| Phân công kỹ thuật viên | Có | Có | Không |
| Đăng ký thiết bị | Có | Có | Không |
| Đặt phí công | Có | Không | Có |
| Thêm, sửa, xoá linh kiện, điều chỉnh tồn kho | Có | Không | Không |

## Chạy hệ thống

### Docker (khuyến nghị)

Cần Docker và Docker Compose.

```bash
docker compose up --build
```

Mô hình nginx + php-fpm: mỗi app một container php-fpm (`*-app`), một nginx chung (`web`) mở các cổng 8000-8003. Lần đầu mỗi container tự tạo `.env`, cài `vendor`, chạy migrate và seed. Mở http://localhost:8000 (cổng 8000 bị trùng thì đặt `GATEWAY_PORT=8100` trong `.env` ở thư mục gốc, hoặc chạy `GATEWAY_PORT=8100 docker compose up -d`). Ba dịch vụ con trên máy ở các cổng 8101 (warranty), 8102 (repair), 8103 (inventory), muốn chạy `scripts/` hoặc Postman vào bản Docker thì đặt `WARRANTY_URL`, `REPAIR_URL`, `INVENTORY_URL` theo các cổng này. MySQL chỉ nằm trong mạng Docker. Dừng và xóa dữ liệu: `docker compose down -v`.

Thông báo Telegram: tạo bot qua BotFather, đặt `TELEGRAM_BOT_TOKEN` và `TELEGRAM_CHAT_ID` trong `.env` ở thư mục gốc (Docker) hoặc trong `notification-service/.env` (máy cá nhân). Để trống thì dịch vụ vẫn chạy, chỉ lưu thông báo với trạng thái `SKIPPED`. Container `repair-relay` chạy tiến trình gửi outbox, Docker đã có sẵn schema `wr_notification` chỉ khi volume MySQL được tạo mới, nếu không hãy tạo thủ công (xem `docker/mysql/init.sql`).

Công khai ra Internet bằng Cloudflare Tunnel: chỉ trỏ tunnel vào cổng 8000 (gateway), không mở 8001-8004.

```bash
cloudflared tunnel --url http://localhost:8000
```

### Máy cá nhân

Cần PHP 8.4, Composer, MySQL 8.

1. Tạo 5 schema và user theo [docker/mysql/init.sql](docker/mysql/init.sql) (user `wr` / mật khẩu `wr_dev`).
2. Với từng app (`gateway`, `warranty-service`, `repair-service`, `inventory-service`, `notification-service`):

   ```bash
   cd inventory-service
   composer install
   cp .env.example .env && php artisan key:generate
   php artisan migrate
   ```

3. Seed dữ liệu mẫu cho `gateway`, `warranty-service`, `inventory-service` (DB gateway đã có tài khoản cũ thì chạy `php artisan migrate:fresh --seed` ở `gateway` để dùng các tài khoản mới):

   ```bash
   php artisan db:seed
   ```

4. Bật mô phỏng lỗi ở Inventory: đặt `APP_SIMULATE=true` trong `inventory-service/.env`.

   Ảnh linh kiện do người dùng tải lên nằm ở `inventory-service/storage/app/private/parts` (đổi nơi lưu bằng `PART_IMAGES_DISK` trong `inventory-service/.env`). Ảnh thiết bị nằm ở `warranty-service/storage/app/private/devices` (đổi bằng `DEVICE_IMAGES_DISK` trong `warranty-service/.env`).
5. Chạy cả 5 dịch vụ và tiến trình relay outbox từ thư mục gốc:

   ```bash
   ./run-all.sh
   ```

### Tài khoản và dữ liệu mẫu

| Thành phần | Dữ liệu |
|---|---|
| Tài khoản (gateway), mật khẩu đều là `password` | `admin@gmail.com` (quản trị), `staff1@gmail.com` và `staff2@gmail.com` (tiếp nhận), `technician1@gmail.com` (kỹ thuật) |
| Thiết bị (warranty) | `SN-LAP-001` còn hạn, `SN-PHN-002` còn hạn, `SN-TAB-003` hết hạn, `SN-LAP-004` hết hạn, `SN-TV-005` còn hạn, `SN-LAP-006` còn hạn nhưng đã dùng hết 3 lần sửa miễn phí (không còn bảo hành) |
| Linh kiện (inventory) | 1 Màn hình (10), 2 Pin (5), 3 Mainboard (1), 4 Camera (0) |

Hạn bảo hành của thiết bị mẫu tính lùi từ ngày chạy seed, nên trạng thái còn/hết hạn luôn đúng.

## API

Mỗi dịch vụ con yêu cầu `X-Service-Key: wr-dev-key` (giá trị `SERVICE_KEY` trong `.env`). Hợp đồng chi tiết ở [docs/report.md](docs/report.md), bộ request mẫu ở [postman/warranty-repair.postman_collection.json](postman/warranty-repair.postman_collection.json) (import vào Postman rồi chạy bằng Collection Runner, nên reset dữ liệu trước mỗi lần chạy).

| Dịch vụ | Endpoint chính |
|---|---|
| Warranty `:8001` | `GET /devices`, `POST /devices`, `GET /devices/{serial}/image`, `PUT /devices/{serial}`, `DELETE /devices/{serial}`, `GET /warranty/{serial}`, `POST /warranty/{serial}/repairs` |
| Inventory `:8003` | `GET /parts` (`?low_stock=1`), `POST /parts`, `GET /parts/{id}`, `GET /parts/{id}/movements`, `GET /parts/{id}/image`, `PUT /parts/{id}`, `POST /parts/{id}/stock-in`, `DELETE /parts/{id}`, `POST /reservations`, `GET /reservations/{ref}`, `POST /reservations/{ref}/release`, `POST /reservations/{ref}/consume` |
| Notification `:8004` | `POST /notifications` (idempotent theo `event_id`), `GET /notifications?ticket_id=` |
| Repair `:8002` | `POST /tickets` (header `Idempotency-Key`), `GET /stats`, `GET /tickets`, `GET /tickets/{id}`, `POST /tickets/{id}/status`, `POST /tickets/{id}/assign`, `POST /tickets/{id}/quote`, `POST /tickets/lookup`, `POST /tickets/{id}/cancel`, `POST /tickets/reconcile` |

Ví dụ tạo phiếu:

```bash
curl -X POST http://localhost:8002/tickets \
  -H 'X-Service-Key: wr-dev-key' -H 'Idempotency-Key: demo-1' -H 'Content-Type: application/json' \
  -d '{"serial":"SN-LAP-001","customer":"Nguyen Van A","phone":"0901234567","issue":"Man hinh soc","part_id":1,"qty":1}'
```

Gửi lại đúng lệnh trên trả lại cùng phiếu (HTTP 200) và không trừ kho lần nữa.

### Mô phỏng lỗi

Khi Inventory chạy với `APP_SIMULATE=true`, thêm header `X-Simulate` vào request gửi tới Repair, Repair chuyển tiếp xuống Inventory. Giao diện không có ô chọn lỗi giả lập, demo bằng lệnh, ví dụ:

```bash
curl -i -X POST http://localhost:8002/tickets -H 'X-Service-Key: wr-dev-key' -H 'Idempotency-Key: demo-1' -H 'X-Simulate: fail' -H 'Content-Type: application/json' -d '{"serial":"SN-LAP-001","customer":"Nguyen Van A","phone":"0901234567","issue":"Loi test","part_id":1,"qty":1}'
```

Chạy `scripts/e2e.sh` để xem đủ các tình huống. Các giá trị của `X-Simulate`:

| Giá trị | Hành vi của Inventory | Kết quả mong đợi ở Repair |
|---|---|---|
| `fail` | Trả 503 ngay | Phiếu `FAILED`, kho không đổi |
| `slow` | Chậm 5 giây rồi xử lý bình thường | Vượt timeout 3 giây nhưng tra lại thấy đã giữ: phiếu `RECEIVED`, kho trừ đúng một lần |
| `commit-then-timeout` | Ghi DB xong, chờ 10 giây mới trả lời | Tra lại thấy đã giữ: phiếu `RECEIVED`, kho trừ đúng một lần |

Phiếu `PENDING` (không tra được kết quả) được xử lý bằng lệnh đối soát:

```bash
cd repair-service && php artisan tickets:reconcile --older-than=0
```

## Kiểm thử

Test tự động của từng app (SQLite in-memory, không cần MySQL):

```bash
cd repair-service && php artisan test --compact
```

Kịch bản chạy trên hệ thống thật (cần hệ thống đang chạy và Inventory bật `APP_SIMULATE=true`). Hai script này xóa sạch dữ liệu Repair, Inventory, Warranty và Notification (`migrate:fresh`), thêm `DOCKER=1` nếu hệ thống chạy bằng Docker:

```bash
./scripts/e2e.sh          # 13 nhóm tình huống, gồm mô phỏng lỗi, đăng nhập, phân quyền qua gateway và thông báo outbox
./scripts/concurrency.sh  # 10 yêu cầu song song tranh linh kiện cuối
```

## Cấu trúc thư mục

```
gateway/  warranty-service/  repair-service/  inventory-service/  notification-service/   # 5 app Laravel
docker/                  # Dockerfile php-fpm, cấu hình nginx, entrypoint, init.sql của MySQL
docker-compose.yml       # chạy toàn bộ hệ thống
run-all.sh               # chạy 5 app và relay outbox trên máy cá nhân
scripts/                 # kịch bản e2e và đồng thời
postman/                 # bộ request API
docs/                    # báo cáo, sơ đồ
CLAUDE.md                # quy ước code và quy trình làm việc
```

Mỗi dịch vụ theo luồng Controller → Validator → Service → Repository → Model. Chi tiết quy ước xem [CLAUDE.md](CLAUDE.md).

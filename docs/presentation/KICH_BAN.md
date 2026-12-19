# Kịch bản thuyết trình nhóm 15

Tổng thời lượng khoảng 5:05 với giọng đọc hiện tại. Lời dẫn lấy từ [narration.js](narration.js), sửa lời thì sửa ở file đó.

Phần "Người nói" dành cho lúc nhóm tự thuyết trình, chia theo bảng phân công trong báo cáo.

| Người nói | Thời lượng |
|---|---|
| Phạm Hữu Ngọc | khoảng 2:30 |
| Phí Minh Quân | khoảng 1:18 |
| Đỗ Duy Sáng | khoảng 1:16 |

## 1. Mở đầu (0:00)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Phiếu nhận máy rơi xuống bàn, đóng dấu lớp 23CN4, hiện tên từng thành viên.

1. Kính chào thầy và các bạn. Nhóm 15 xin trình bày đề tài xây dựng hệ thống tiếp nhận bảo hành và sửa chữa thiết bị.
2. Nhóm gồm Phạm Hữu Ngọc, Đỗ Duy Sáng và Phí Minh Quân, dưới sự hướng dẫn của thầy Trần Trung.

## 2. Chiếc mainboard cuối cùng (0:13)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Ô kho số 1, hai phiếu từ hai quầy bay vào, số 1 đổi thành -1 màu đỏ.

1. Hãy bắt đầu từ một tình huống ở quầy. Trong kho chỉ còn đúng một chiếc mainboard.
2. Cùng lúc đó, hai nhân viên lập phiếu cho hai khách, và cả hai đều cần nó.
3. Nếu hệ thống đọc số tồn rồi mới trừ, cả hai đều thấy còn hàng. Cửa hàng vừa hứa một món đồ cho hai người.

## 3. Các điểm dễ hỏng (0:31)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Bốn điểm trên một đường thẳng, lần lượt chuyển đỏ.

1. Đó mới là một trong tám vấn đề nhóm phải xử lý. Chỉ một lần lập phiếu đã có nhiều chỗ có thể hỏng.
2. Nhân viên bấm nút hai lần, hệ thống có thể sinh ra hai phiếu.
3. Kho giữ xong linh kiện nhưng câu trả lời không về kịp, và không ai biết phải làm gì tiếp.
4. Khách đổi ý, phiếu bị hủy, thì linh kiện phải quay về kho đúng một lần.

## 4. Chia dịch vụ (0:51)

**Người nói:** Phí Minh Quân

**Trên màn hình:** Bốn tấm thẻ, mỗi dịch vụ một câu hỏi.

1. Để chia hệ thống, nhóm chỉ hỏi một câu: ai quyết định quy tắc này, và ai sở hữu dữ liệu cho quyết định đó?
2. Dịch vụ Bảo hành trả lời: thiết bị còn được sửa miễn phí không.
3. Dịch vụ Sửa chữa biết phiếu đang ở bước nào.
4. Dịch vụ Kho quyết định còn linh kiện để giữ hay không.
5. Và dịch vụ Thông báo nhớ đã báo tin cho khách hay chưa.

## 5. Kiến trúc tổng thể (1:13)

**Người nói:** Đỗ Duy Sáng

**Trên màn hình:** Sơ đồ dựng dần: gateway, bốn dịch vụ, lời gọi đồng bộ, rồi đường thông báo nét đứt.

1. Người dùng chỉ làm việc với gateway. Nơi đây giữ phiên đăng nhập, phân quyền và giao diện.
2. Phía sau là bốn dịch vụ. Mỗi dịch vụ là một tiến trình riêng, có cơ sở dữ liệu riêng, và không ai đọc thẳng dữ liệu của ai.
3. Chúng gọi nhau bằng REST, mỗi lời gọi chờ tối đa 3 giây.
4. Riêng thông báo đi theo một đường khác, đường nét đứt, để gửi tin chậm cũng không làm chậm việc ở quầy.

## 6. Lập một phiếu (1:37)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Ba làn Bảo hành, Sửa chữa, Kho. Phiếu #42 được đóng dấu hai lần.

1. Giờ ta đi theo một phiếu. Trước hết, dịch vụ Sửa chữa hỏi Bảo hành xem máy còn hạn không. Bước này chỉ đọc, hỏng thì làm lại.
2. Tiếp theo, phiếu được lưu ở trạng thái đang xử lý, trước khi gọi sang kho. Nếu hệ thống dừng đột ngột, vẫn còn dấu vết để lần lại.
3. Sau đó, Sửa chữa yêu cầu Kho giữ linh kiện.
4. Kho đồng ý, phiếu chuyển sang đã tiếp nhận. Ba dịch vụ, ba cơ sở dữ liệu, một kết quả thống nhất.

## 7. Mười người, một linh kiện (2:05)

**Người nói:** Phí Minh Quân

**Trên màn hình:** Câu lệnh SQL, mười yêu cầu lao vào một ô, một cái lọt, chín cái bật ra.

1. Quay lại chiếc mainboard cuối cùng. Kho kiểm tra và trừ số tồn trong cùng một câu lệnh, nên không có khoảng hở ở giữa.
2. Nhóm thử cho mười yêu cầu lao vào cùng một lúc.
3. Đúng một yêu cầu thành công. Chín yêu cầu còn lại nhận câu trả lời hết hàng. Kho về không, và không bao giờ âm.

## 8. Kho không trả lời (2:24)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Đồng hồ đếm 3 giây, hai lựa chọn sai bị gạch chéo, rồi câu hỏi "có chưa" đi sang kho.

1. Còn đây là tình huống khó nhất. Sửa chữa nhờ kho giữ linh kiện, kho đã giữ xong.
2. Nhưng câu trả lời bị chậm. Ba giây trôi qua, và không có gì quay về.
3. Nếu coi đó là thất bại, linh kiện sẽ bị giữ mãi mà không thuộc về phiếu nào. Nếu gửi lại bừa, kho có thể bị trừ hai lần.
4. Nhóm chọn cách hỏi lại. Kho ơi, lượt giữ của phiếu này có chưa?
5. Có rồi. Phiếu được tiếp nhận, và kho chỉ bị trừ đúng một lần.

## 9. Gửi lại vẫn an toàn (2:51)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Hai nút bị bấm hai lần, kết quả vẫn là một.

1. Hỏi lại được, vì mỗi thao tác đều mang một mã nhận diện. Bấm nút hai lần, hệ thống nhận ra cùng một mã và trả về cùng một phiếu.
2. Hủy phiếu cũng vậy. Gọi hủy hai lần, linh kiện vẫn chỉ quay về kho một lần.

## 10. Báo tin không cản việc (3:05)

**Người nói:** Phí Minh Quân

**Trên màn hình:** Ba dòng ghi trong một giao dịch, lá thư chờ rồi mới được gửi.

1. Khi phiếu đổi trạng thái, ba thứ được ghi trong cùng một giao dịch: trạng thái mới, một dòng lịch sử, và một tin chờ gửi.
2. Một tiến trình nền đọc hộp thư đi rồi chuyển tin sang dịch vụ Thông báo.
3. Bên nhận gặp sự cố thì tin vẫn nằm yên ở đó, chờ lần gửi sau. Nhân viên ở quầy không phải đợi.

## 11. Sản phẩm (3:25)

**Người nói:** Đỗ Duy Sáng

**Trên màn hình:** Ảnh chụp thật: lập phiếu, chi tiết phiếu, sổ kho, tra cứu trên điện thoại.

1. Đây là sản phẩm thật. Nhân viên lập phiếu trong một hộp thoại, chọn thiết bị, kỹ thuật viên và linh kiện.
2. Mỗi phiếu có một trang riêng: tiến độ, chi phí và toàn bộ lịch sử xử lý.
3. Trong kho, mọi biến động đều được ghi lại, kèm người thao tác và phiếu liên quan.
4. Còn khách thì tự tra cứu trên điện thoại, không cần tài khoản.

## 12. Khi một dịch vụ dừng (3:45)

**Người nói:** Đỗ Duy Sáng

**Trên màn hình:** Công tắc Kho tắt, trang tổng quan chỉ thiếu một ô, năm chấm đỏ rồi ngắt mạch.

1. Nhóm thử tắt hẳn dịch vụ Kho trong lúc hệ thống đang chạy.
2. Trang tổng quan vẫn mở được. Chỉ phần lấy dữ liệu từ kho báo thiếu, các phần còn lại vẫn bình thường.
3. Nếu lỗi liên tiếp 5 lần trong 60 giây, hệ thống tự ngắt mạch 20 giây, thay vì bắt mọi người chờ một dịch vụ đã dừng.

## 13. Kiểm thử (4:03)

**Người nói:** Phí Minh Quân

**Trên màn hình:** Các con số 203, 60, 10, 114 đếm lên, đóng dấu "Tất cả đạt".

1. Tất cả những điều vừa nói đều có kiểm thử đi kèm. 203 bài kiểm thử tự động trên năm ứng dụng.
2. 60 kiểm tra chạy xuyên qua các dịch vụ thật, và 10 kiểm tra cho tình huống tranh chấp.
3. Thêm 114 kiểm tra hợp đồng API bằng Postman. Trong lần chạy cuối, tất cả đều đạt.

## 14. Đối chiếu SOA (4:21)

**Người nói:** Đỗ Duy Sáng

**Trên màn hình:** Sáu nguyên lý có dấu tích, hai thẻ vàng nửa thanh.

1. Đối chiếu với tám nguyên lý của kiến trúc hướng dịch vụ, hệ thống đáp ứng sáu.
2. Hai nguyên lý mới đạt một phần. Các dịch vụ còn dùng chung một máy chủ MySQL, và chưa có nơi đăng ký để tự tìm thấy nhau.

## 15. Hạn chế và hướng đi (4:35)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Ba dòng: hiện tại và việc sẽ làm.

1. Nhóm cũng nhìn rõ những chỗ còn thiếu. Việc đối soát vẫn phải chạy tay, nhóm sẽ đặt lịch cho nó.
2. Mã phiếu tăng dần nên người lạ có thể đoán, cần đổi sang mã ngẫu nhiên.
3. Và các dịch vụ đang dùng chung một khóa, sau này mỗi dịch vụ sẽ có khóa riêng.

## 16. Kết (4:51)

**Người nói:** Phạm Hữu Ngọc

**Trên màn hình:** Nền vàng, câu kết lớn.

1. Điều nhóm học được nhiều nhất không phải là cách tách mã nguồn, mà là biết phải làm gì khi không chắc bên kia đã làm xong hay chưa.
2. Không trả lời không có nghĩa là thất bại. Nhóm 15 xin cảm ơn thầy và các bạn đã lắng nghe.

## Câu hỏi thầy có thể hỏi

**Tại sao không dùng một giao dịch chung cho cả ba dịch vụ?** Mỗi dịch vụ có CSDL riêng nên không gói được trong một giao dịch CSDL duy nhất. Nhóm dùng saga: từng bước có trạng thái riêng, bước giữ linh kiện có thao tác trả lại để bù trừ.

**Nếu tra lại vẫn không được thì sao?** Phiếu giữ trạng thái đang xử lý. Chức năng đối soát lấy các phiếu quá 60 giây và hỏi lại kho để kết luận. Hiện bước này phải chạy tay.

**Có chắc linh kiện không bao giờ bị giữ thừa không?** Chưa chắc hoàn toàn. Nếu kho ghi rất muộn, sau khi phiếu đã kết luận thất bại, lượt giữ có thể bị bỏ lại. Nhóm đã ghi hạn chế này trong báo cáo.

**Vì sao một máy chủ MySQL mà vẫn gọi là CSDL riêng?** Mỗi dịch vụ có schema riêng và không truy vấn chéo. Máy chủ và tài khoản vẫn dùng chung, nên nguyên lý tự chủ mới đạt một phần.

**Thông báo có thể bị gửi trùng không?** Có một trường hợp: Telegram đã nhận nhưng phản hồi bị mất trước khi hệ thống ghi kết quả. Cơ chế này bảo đảm giao ít nhất một lần.

// Kịch bản gốc của bài thuyết trình: giao diện, phụ đề và giọng đọc đều lấy từ đây.
// text: câu hiện trên phụ đề. say: cách đọc khác khi câu có ký hiệu hoặc tiếng Anh (không có thì đọc theo text).
// sfx: [tên hiệu ứng, độ trễ tính bằng mili giây kể từ đầu câu].
window.NARRATION = [
  {
    id: 'title', name: 'Mở đầu', speaker: 'Ngọc',
    beats: [
      { text: 'Kính chào thầy và các bạn. Nhóm 15 xin trình bày đề tài xây dựng hệ thống tiếp nhận bảo hành và sửa chữa thiết bị.', say: 'Kính chào thầy và các bạn. Nhóm mười lăm xin trình bày đề tài xây dựng hệ thống tiếp nhận bảo hành và sửa chữa thiết bị.', sfx: [['paper', 100], ['stamp', 1500]] },
      { text: 'Nhóm gồm Phạm Hữu Ngọc, Đỗ Duy Sáng và Phí Minh Quân, dưới sự hướng dẫn của thầy Trần Trung.', sfx: [['tick', 100], ['tick', 300], ['tick', 500]] }
    ]
  },
  {
    id: 'last-part', name: 'Chiếc mainboard cuối cùng', speaker: 'Ngọc',
    beats: [
      { text: 'Hãy bắt đầu từ một tình huống ở quầy. Trong kho chỉ còn đúng một chiếc mainboard.', say: 'Hãy bắt đầu từ một tình huống ở quầy. Trong kho chỉ còn đúng một chiếc mainboard.', sfx: [['thud', 500]] },
      { text: 'Cùng lúc đó, hai nhân viên lập phiếu cho hai khách, và cả hai đều cần nó.', sfx: [['paper', 200], ['paper', 450]] },
      { text: 'Nếu hệ thống đọc số tồn rồi mới trừ, cả hai đều thấy còn hàng. Cửa hàng vừa hứa một món đồ cho hai người.', sfx: [['tick', 900], ['tick', 1100], ['error', 3000]] }
    ]
  },
  {
    id: 'failures', name: 'Các điểm dễ hỏng', speaker: 'Ngọc',
    beats: [
      { text: 'Đó mới là một trong tám vấn đề nhóm phải xử lý. Chỉ một lần lập phiếu đã có nhiều chỗ có thể hỏng.', sfx: [['whoosh', 200]] },
      { text: 'Nhân viên bấm nút hai lần, hệ thống có thể sinh ra hai phiếu.', sfx: [['click', 200], ['click', 420]] },
      { text: 'Kho giữ xong linh kiện nhưng câu trả lời không về kịp, và không ai biết phải làm gì tiếp.', sfx: [['clock', 300], ['error', 2200]] },
      { text: 'Khách đổi ý, phiếu bị hủy, thì linh kiện phải quay về kho đúng một lần.', sfx: [['paper', 300]] }
    ]
  },
  {
    id: 'boundaries', name: 'Chia dịch vụ', speaker: 'Quân',
    beats: [
      { text: 'Để chia hệ thống, nhóm chỉ hỏi một câu: ai quyết định quy tắc này, và ai sở hữu dữ liệu cho quyết định đó?', sfx: [['whoosh', 100]] },
      { text: 'Dịch vụ Bảo hành trả lời: thiết bị còn được sửa miễn phí không.', sfx: [['thud', 100]] },
      { text: 'Dịch vụ Sửa chữa biết phiếu đang ở bước nào.', sfx: [['thud', 100]] },
      { text: 'Dịch vụ Kho quyết định còn linh kiện để giữ hay không.', sfx: [['thud', 100]] },
      { text: 'Và dịch vụ Thông báo nhớ đã báo tin cho khách hay chưa.', sfx: [['thud', 100]] }
    ]
  },
  {
    id: 'architecture', name: 'Kiến trúc tổng thể', speaker: 'Sáng',
    beats: [
      { text: 'Người dùng chỉ làm việc với gateway. Nơi đây giữ phiên đăng nhập, phân quyền và giao diện.', say: 'Người dùng chỉ làm việc với gateway. Nơi đây giữ phiên đăng nhập, phân quyền và giao diện.', sfx: [['thud', 100]] },
      { text: 'Phía sau là bốn dịch vụ. Mỗi dịch vụ là một tiến trình riêng, có cơ sở dữ liệu riêng, và không ai đọc thẳng dữ liệu của ai.', sfx: [['tick', 200], ['tick', 400], ['tick', 600], ['tick', 800]] },
      { text: 'Chúng gọi nhau bằng REST, mỗi lời gọi chờ tối đa 3 giây.', say: 'Chúng gọi nhau bằng REST, mỗi lời gọi chờ tối đa ba giây.', sfx: [['whoosh', 200]] },
      { text: 'Riêng thông báo đi theo một đường khác, đường nét đứt, để gửi tin chậm cũng không làm chậm việc ở quầy.', sfx: [['whoosh', 300]] }
    ]
  },
  {
    id: 'create', name: 'Lập một phiếu', speaker: 'Ngọc',
    beats: [
      { text: 'Giờ ta đi theo một phiếu. Trước hết, dịch vụ Sửa chữa hỏi Bảo hành xem máy còn hạn không. Bước này chỉ đọc, hỏng thì làm lại.', sfx: [['tick', 1500]] },
      { text: 'Tiếp theo, phiếu được lưu ở trạng thái đang xử lý, trước khi gọi sang kho. Nếu hệ thống dừng đột ngột, vẫn còn dấu vết để lần lại.', sfx: [['stamp', 900]] },
      { text: 'Sau đó, Sửa chữa yêu cầu Kho giữ linh kiện.', sfx: [['whoosh', 200]] },
      { text: 'Kho đồng ý, phiếu chuyển sang đã tiếp nhận. Ba dịch vụ, ba cơ sở dữ liệu, một kết quả thống nhất.', sfx: [['stamp', 700]] }
    ]
  },
  {
    id: 'race', name: 'Mười người, một linh kiện', speaker: 'Quân',
    beats: [
      { text: 'Quay lại chiếc mainboard cuối cùng. Kho kiểm tra và trừ số tồn trong cùng một câu lệnh, nên không có khoảng hở ở giữa.', say: 'Quay lại chiếc mainboard cuối cùng. Kho kiểm tra và trừ số tồn trong cùng một câu lệnh, nên không có khoảng hở ở giữa.', sfx: [['paper', 200]] },
      { text: 'Nhóm thử cho mười yêu cầu lao vào cùng một lúc.', sfx: [['whoosh', 300], ['whoosh', 600]] },
      { text: 'Đúng một yêu cầu thành công. Chín yêu cầu còn lại nhận câu trả lời hết hàng. Kho về không, và không bao giờ âm.', sfx: [['success', 200], ['reject', 1900]] }
    ]
  },
  {
    id: 'timeout', name: 'Kho không trả lời', speaker: 'Ngọc',
    beats: [
      { text: 'Còn đây là tình huống khó nhất. Sửa chữa nhờ kho giữ linh kiện, kho đã giữ xong.', sfx: [['whoosh', 1500], ['tick', 3000]] },
      { text: 'Nhưng câu trả lời bị chậm. Ba giây trôi qua, và không có gì quay về.', sfx: [['clock', 800], ['clock', 1800], ['clock', 2800]] },
      { text: 'Nếu coi đó là thất bại, linh kiện sẽ bị giữ mãi mà không thuộc về phiếu nào. Nếu gửi lại bừa, kho có thể bị trừ hai lần.', sfx: [['error', 1200], ['error', 4300]] },
      { text: 'Nhóm chọn cách hỏi lại. Kho ơi, lượt giữ của phiếu này có chưa?', sfx: [['whoosh', 500]] },
      { text: 'Có rồi. Phiếu được tiếp nhận, và kho chỉ bị trừ đúng một lần.', sfx: [['success', 200]] }
    ]
  },
  {
    id: 'idempotent', name: 'Gửi lại vẫn an toàn', speaker: 'Ngọc',
    beats: [
      { text: 'Hỏi lại được, vì mỗi thao tác đều mang một mã nhận diện. Bấm nút hai lần, hệ thống nhận ra cùng một mã và trả về cùng một phiếu.', sfx: [['click', 3600], ['click', 3850], ['success', 5200]] },
      { text: 'Hủy phiếu cũng vậy. Gọi hủy hai lần, linh kiện vẫn chỉ quay về kho một lần.', sfx: [['click', 1500], ['click', 1800], ['tick', 2800]] }
    ]
  },
  {
    id: 'outbox', name: 'Báo tin không cản việc', speaker: 'Quân',
    beats: [
      { text: 'Khi phiếu đổi trạng thái, ba thứ được ghi trong cùng một giao dịch: trạng thái mới, một dòng lịch sử, và một tin chờ gửi.', sfx: [['tick', 2900], ['tick', 4000], ['tick', 5200]] },
      { text: 'Một tiến trình nền đọc hộp thư đi rồi chuyển tin sang dịch vụ Thông báo.', sfx: [['whoosh', 900]] },
      { text: 'Bên nhận gặp sự cố thì tin vẫn nằm yên ở đó, chờ lần gửi sau. Nhân viên ở quầy không phải đợi.', sfx: [['reject', 600], ['success', 3600]] }
    ]
  },
  {
    id: 'product', name: 'Sản phẩm', speaker: 'Sáng',
    beats: [
      { text: 'Đây là sản phẩm thật. Nhân viên lập phiếu trong một hộp thoại, chọn thiết bị, kỹ thuật viên và linh kiện.', sfx: [['whoosh', 100], ['click', 3200]] },
      { text: 'Mỗi phiếu có một trang riêng: tiến độ, chi phí và toàn bộ lịch sử xử lý.', sfx: [['whoosh', 50]] },
      { text: 'Trong kho, mọi biến động đều được ghi lại, kèm người thao tác và phiếu liên quan.', sfx: [['whoosh', 50]] },
      { text: 'Còn khách thì tự tra cứu trên điện thoại, không cần tài khoản.', sfx: [['whoosh', 50]] }
    ]
  },
  {
    id: 'degrade', name: 'Khi một dịch vụ dừng', speaker: 'Sáng',
    beats: [
      { text: 'Nhóm thử tắt hẳn dịch vụ Kho trong lúc hệ thống đang chạy.', sfx: [['powerdown', 1200]] },
      { text: 'Trang tổng quan vẫn mở được. Chỉ phần lấy dữ liệu từ kho báo thiếu, các phần còn lại vẫn bình thường.', sfx: [['tick', 1900]] },
      { text: 'Nếu lỗi liên tiếp 5 lần trong 60 giây, hệ thống tự ngắt mạch 20 giây, thay vì bắt mọi người chờ một dịch vụ đã dừng.', say: 'Nếu lỗi liên tiếp năm lần trong sáu mươi giây, hệ thống tự ngắt mạch hai mươi giây, thay vì bắt mọi người chờ một dịch vụ đã dừng.', sfx: [['tick', 300], ['tick', 500], ['tick', 700], ['tick', 900], ['tick', 1100], ['powerdown', 3600]] }
    ]
  },
  {
    id: 'tests', name: 'Kiểm thử', speaker: 'Quân',
    beats: [
      { text: 'Tất cả những điều vừa nói đều có kiểm thử đi kèm. 203 bài kiểm thử tự động trên năm ứng dụng.', say: 'Tất cả những điều vừa nói đều có kiểm thử đi kèm. Hai trăm linh ba bài kiểm thử tự động trên năm ứng dụng.', sfx: [['count', 2600]] },
      { text: '60 kiểm tra chạy xuyên qua các dịch vụ thật, và 10 kiểm tra cho tình huống tranh chấp.', say: 'Sáu mươi kiểm tra chạy xuyên qua các dịch vụ thật, và mười kiểm tra cho tình huống tranh chấp.', sfx: [['count', 200], ['count', 3200]] },
      { text: 'Thêm 114 kiểm tra hợp đồng API bằng Postman. Trong lần chạy cuối, tất cả đều đạt.', say: 'Thêm một trăm mười bốn kiểm tra hợp đồng API bằng Postman. Trong lần chạy cuối, tất cả đều đạt.', sfx: [['count', 200], ['stamp', 4600]] }
    ]
  },
  {
    id: 'soa', name: 'Đối chiếu SOA', speaker: 'Sáng',
    beats: [
      { text: 'Đối chiếu với tám nguyên lý của kiến trúc hướng dịch vụ, hệ thống đáp ứng sáu.', sfx: [['tick', 1800], ['tick', 2000], ['tick', 2200], ['tick', 2400], ['tick', 2600], ['tick', 2800]] },
      { text: 'Hai nguyên lý mới đạt một phần. Các dịch vụ còn dùng chung một máy chủ MySQL, và chưa có nơi đăng ký để tự tìm thấy nhau.', say: 'Hai nguyên lý mới đạt một phần. Các dịch vụ còn dùng chung một máy chủ MySQL, và chưa có nơi đăng ký để tự tìm thấy nhau.', sfx: [['thud', 200], ['thud', 500]] }
    ]
  },
  {
    id: 'limits', name: 'Hạn chế và hướng đi', speaker: 'Ngọc',
    beats: [
      { text: 'Nhóm cũng nhìn rõ những chỗ còn thiếu. Việc đối soát vẫn phải chạy tay, nhóm sẽ đặt lịch cho nó.', sfx: [['paper', 1800]] },
      { text: 'Mã phiếu tăng dần nên người lạ có thể đoán, cần đổi sang mã ngẫu nhiên.', sfx: [['paper', 100]] },
      { text: 'Và các dịch vụ đang dùng chung một khóa, sau này mỗi dịch vụ sẽ có khóa riêng.', sfx: [['paper', 100]] }
    ]
  },
  {
    id: 'end', name: 'Kết', speaker: 'Ngọc',
    beats: [
      { text: 'Điều nhóm học được nhiều nhất không phải là cách tách mã nguồn, mà là biết phải làm gì khi không chắc bên kia đã làm xong hay chưa.', sfx: [['whoosh', 100]] },
      { text: 'Không trả lời không có nghĩa là thất bại. Nhóm 15 xin cảm ơn thầy và các bạn đã lắng nghe.', say: 'Không trả lời, không có nghĩa là thất bại. Nhóm mười lăm xin cảm ơn thầy và các bạn đã lắng nghe.', sfx: [['stamp', 300]] }
    ]
  }
];

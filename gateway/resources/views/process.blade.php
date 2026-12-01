@extends('layouts.public')
@section('title', 'Quy trình sửa chữa')
@section('content')
<div class="wrap guide">
    <header class="guide-intro">
        <h1>Quy trình sửa chữa</h1>
        <p>Giữ lại mã phiếu khi gửi máy. Khi cần hỏi tiến độ, hãy cung cấp mã này cho nơi tiếp nhận để nhân viên tra đúng thiết bị và lần sửa chữa.</p>
    </header>
    <ol class="guide-steps">
        <li><h2>Tiếp nhận máy</h2><p>Trước khi mang máy đến, hãy sao lưu dữ liệu quan trọng và mang theo phụ kiện liên quan đến lỗi. Nhân viên ghi số sê-ri, mô tả lỗi, tên và số điện thoại liên hệ. Sau khi kho xác nhận giữ linh kiện, phiếu chuyển sang <strong>Đã tiếp nhận</strong>.</p></li>
        <li><h2>Kiểm tra và sửa chữa</h2><p>Kỹ thuật viên kiểm tra máy theo mô tả trên phiếu. Khi bắt đầu sửa, kỹ thuật viên cập nhật phiếu sang <strong>Đang sửa</strong>. Nhân viên có thể xem thời điểm chuyển trạng thái trong lịch sử xử lý.</p></li>
        <li><h2>Hoàn tất sửa chữa</h2><p>Sau khi hoàn tất công việc, kỹ thuật viên đánh dấu <strong>Sửa xong</strong>. Ở bước này, thiết bị vẫn đang chờ bàn giao. Bạn có thể liên hệ nơi tiếp nhận để trao đổi việc nhận máy.</p></li>
        <li><h2>Bàn giao thiết bị</h2><p>Hãy đối chiếu số sê-ri và thử lại chức năng đã báo lỗi cùng nhân viên. Khi máy được bàn giao, phiếu chuyển sang <strong>Đã trả khách</strong>.</p></li>
    </ol>
    <details><summary>Vì sao phiếu hiển thị “Đang xử lý”?</summary><p>Hệ thống đang chờ xác nhận kết quả giữ linh kiện từ kho. Nhân viên có thể nhờ quản trị viên đối soát phiếu hiện tại để biết kết quả trước khi tiếp tục.</p></details>
    <a class="guide-link" href="{{ route('services') }}">Xem các dịch vụ kỹ thuật</a>
</div>
@endsection

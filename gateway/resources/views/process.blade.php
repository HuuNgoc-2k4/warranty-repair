@extends('layouts.public')
@section('title', 'Quy trình sửa chữa và bảo hành')
@section('content')
<div class="wrap guide">
    <header class="guide-intro">
        <h1>Quy trình</h1>
        <p>Chọn mục phù hợp để xem cần chuẩn bị gì trước khi gửi máy và cách theo dõi thiết bị sau khi tiếp nhận.</p>
        <nav class="actions" aria-label="Chọn quy trình">
            <a class="button" href="#sua-chua">Sửa chữa</a>
            <a class="button" href="#bao-hanh">Bảo hành</a>
        </nav>
    </header>
    <section class="process-guide" id="sua-chua">
        <h2>Sửa chữa</h2>
        <ol class="guide-steps">
            <li><h3>Tiếp nhận máy</h3><p>Trước khi mang máy đến, hãy sao lưu dữ liệu quan trọng và mang theo phụ kiện liên quan đến lỗi. Nhân viên ghi số sê-ri, mô tả lỗi, tên và số điện thoại liên hệ. Sau khi kho xác nhận giữ linh kiện, phiếu chuyển sang <strong>Đã tiếp nhận</strong>.</p></li>
            <li><h3>Kiểm tra và sửa chữa</h3><p>Kỹ thuật viên kiểm tra máy theo mô tả trên phiếu. Khi bắt đầu sửa, kỹ thuật viên cập nhật phiếu sang <strong>Đang sửa</strong>. Nhân viên có thể xem thời điểm chuyển trạng thái trong lịch sử xử lý.</p></li>
            <li><h3>Hoàn tất sửa chữa</h3><p>Sau khi hoàn tất công việc, kỹ thuật viên đánh dấu <strong>Sửa xong</strong>. Ở bước này, thiết bị vẫn đang chờ bàn giao. Bạn có thể liên hệ nơi tiếp nhận để trao đổi việc nhận máy.</p></li>
            <li><h3>Bàn giao thiết bị</h3><p>Hãy đối chiếu số sê-ri và thử lại chức năng đã báo lỗi cùng nhân viên. Khi máy được bàn giao, phiếu chuyển sang <strong>Đã trả khách</strong>.</p></li>
        </ol>
        <details><summary>Vì sao phiếu hiển thị “Đang xử lý”?</summary><p>Hệ thống đang chờ xác nhận kết quả giữ linh kiện từ kho. Nhân viên có thể nhờ quản trị viên đối soát phiếu hiện tại để biết kết quả trước khi tiếp tục.</p></details>
    </section>
    <section class="process-guide" id="bao-hanh">
        <h2>Bảo hành</h2>
        <ol class="guide-steps">
            <li><h3>Chuẩn bị thiết bị</h3><p>Ghi lại số sê-ri trên tem máy và biểu hiện lỗi. Hãy sao lưu dữ liệu quan trọng và mang theo phụ kiện cần để tái hiện lỗi, chẳng hạn bộ sạc nếu máy chỉ tắt khi rút nguồn.</p></li>
            <li><h3>Đối chiếu thời hạn bảo hành</h3><p>Nhân viên tra thiết bị theo số sê-ri rồi đối chiếu tên mẫu và ngày hết hạn với bạn. Nếu máy đã hết hạn, bạn có thể trao đổi về phương án sửa chữa và chi phí trước khi gửi máy.</p></li>
            <li><h3>Nhận phiếu và theo dõi xử lý</h3><p>Kiểm tra thông tin liên hệ, mô tả lỗi và tình trạng bảo hành ghi trên phiếu. Giữ mã phiếu để nhân viên tra tiến độ khi bạn liên hệ.</p></li>
            <li><h3>Nhận lại máy</h3><p>Khi thiết bị đã xử lý xong, đối chiếu số sê-ri với phiếu và thử lại chức năng đã báo lỗi trước khi nhận máy.</p></li>
        </ol>
    </section>
    <a class="guide-link" href="{{ route('services') }}">Xem các dịch vụ kỹ thuật</a>
</div>
@endsection

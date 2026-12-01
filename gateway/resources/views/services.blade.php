@extends('layouts.public')
@section('title', 'Dịch vụ kỹ thuật')
@section('content')
<div class="wrap guide">
    <header class="guide-intro">
        <h1>Dịch vụ kỹ thuật</h1>
        <p>Máy gặp lỗi? Bạn chỉ cần mô tả những gì đã xảy ra. Khi tiếp nhận, nhân viên sẽ đối chiếu bảo hành và ghi lại tình trạng máy để kỹ thuật viên kiểm tra.</p>
    </header>
    <section class="guide-row">
        <h2><svg aria-hidden="true"><use href="#laptop"/></svg>Bảo hành thiết bị</h2>
        <div><p>Nhân viên dùng số sê-ri để tìm đúng máy, đối chiếu tên mẫu và ngày hết hạn bảo hành. Trên phiếu tiếp nhận, bạn có thể kiểm tra số sê-ri và tình trạng bảo hành của thiết bị.</p>
        <details><summary>Tìm số sê-ri ở đâu?</summary><p>Hãy tìm dòng “Serial Number” hoặc “S/N” trên tem ở mặt dưới máy hoặc trên hộp. Nếu tem khó đọc, hãy mang máy đến để nhân viên hỗ trợ nhận diện.</p></details></div>
    </section>
    <section class="guide-row">
        <h2><svg aria-hidden="true"><use href="#tool"/></svg>Sửa chữa máy tính</h2>
        <div><p>Kỹ thuật viên dựa vào mô tả trên phiếu để kiểm tra lỗi. Hãy cho biết bạn đang làm gì khi lỗi xuất hiện, lỗi xảy ra liên tục hay thỉnh thoảng và máy có hiện thông báo nào hay không.</p>
        <details><summary>Nên ghi lỗi như thế nào?</summary><p>Ví dụ, “Máy dùng pin được khoảng 10 phút thì tắt. Khi cắm sạc, máy vẫn chạy bình thường.” Chi tiết về điều kiện xảy ra lỗi giúp kỹ thuật viên thử lại đúng tình huống.</p></details></div>
    </section>
    <section class="guide-row">
        <h2><svg aria-hidden="true"><use href="#box"/></svg>Thay thế linh kiện</h2>
        <div><p>Khi máy cần linh kiện, nhân viên kiểm tra số lượng còn trong kho và ghi linh kiện cần dùng lên phiếu. Kho giữ số lượng này cho phiếu đã tiếp nhận và ghi nhận sử dụng khi máy bắt đầu được sửa.</p>
        <details><summary>Cần đối chiếu gì khi nhận lại máy?</summary><p>Hãy kiểm tra đúng số sê-ri, hỏi nhân viên về linh kiện đã dùng và thử lại thao tác từng gây lỗi trước khi nhận máy.</p></details></div>
    </section>
    <a class="guide-link" href="{{ route('process') }}">Xem quy trình tiếp nhận và bàn giao</a>
</div>
@endsection

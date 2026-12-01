@extends('layouts.public')
@section('title', 'Bảo hành & sửa chữa')
@section('content')
<section class="hero"><div class="wrap hero-grid">
    <div class="intro">
    <h1>Trung tâm dịch vụ máy tính</h1>
    <p class="hero-subtitle">Bảo hành &amp; sửa chữa</p>
    <p>Từ kiểm tra bảo hành đến bàn giao máy, theo dõi từng lần sửa chữa trên cùng một phiếu tiếp nhận.</p>
    <div class="actions">@if(auth()->guest() || auth()->user()->can('tickets.create'))<a class="button primary" href="{{ route('tickets.create') }}"><svg aria-hidden="true"><use href="#ticket"/></svg>Tạo phiếu tiếp nhận</a>@endif<a class="button" href="{{ route('tickets.index') }}"><svg aria-hidden="true"><use href="#search"/></svg>Tra cứu phiếu</a></div>
    </div>
    <figure class="art"><img src="/antam/laptop.webp" alt="Laptop màu cam với biểu tượng khiên bảo hành, bánh răng và tua vít" width="1060" height="795" fetchpriority="high"><figcaption><svg aria-hidden="true"><use href="#laptop"/></svg> Bảo hành thiết bị máy tính</figcaption></figure>
</div></section>
<section class="services wrap" id="dich-vu">

    <h2>Dịch vụ kỹ thuật</h2>
    <div class="cards">
        <article><div class="tile peach"><svg aria-hidden="true"><use href="#laptop"/></svg></div><h3>Bảo hành thiết bị</h3><p>Đối chiếu số sê-ri và thời hạn bảo hành ngay khi tiếp nhận máy.</p></article>
        <article><div class="tile lilac"><svg aria-hidden="true"><use href="#tool"/></svg></div><h3>Sửa chữa và bảo dưỡng</h3><p>Chẩn đoán lỗi, thay linh kiện, vệ sinh PC, card đồ họa và tản nhiệt nước.</p></article>
        <article><div class="tile yellow"><svg aria-hidden="true"><use href="#box"/></svg></div><h3>Lắp ráp và bố trí góc máy</h3><p>Lắp PC từ linh kiện rời, đi dây và kết nối lại thiết bị khi chuyển góc làm việc.</p></article>
    </div>
    <a class="guide-link" href="{{ route('services') }}">Xem chi tiết dịch vụ</a>
</section>
<section class="wrap process" id="quy-trinh"><h2>Quy trình</h2>
<div class="process-options">
    <article><h3>Sửa chữa</h3><p>Chuẩn bị máy, theo dõi phiếu sửa chữa và kiểm tra thiết bị khi bàn giao.</p><a class="guide-link" href="{{ route('process') }}#sua-chua">Xem quy trình sửa chữa</a></article>
    <article><h3>Bảo hành</h3><p>Tra số sê-ri, đối chiếu thời hạn bảo hành và theo dõi máy sau khi tiếp nhận.</p><a class="guide-link" href="{{ route('process') }}#bao-hanh">Xem quy trình bảo hành</a></article>
</div></section>
<section class="wrap faq" id="hoi-dap"><h2>Hỏi đáp</h2>
<details><summary>Tôi cần chuẩn bị gì khi mang máy đi bảo hành?</summary><p>Hãy sao lưu dữ liệu quan trọng, ghi lại số sê-ri, biểu hiện lỗi và mang theo phụ kiện liên quan đến lỗi.</p></details>
<details><summary>Làm sao để theo dõi tiến độ sửa chữa?</summary><p>Nhân viên có thể đăng nhập mục Tra cứu phiếu để xem trạng thái. Nếu là khách hàng, bạn có thể cung cấp mã phiếu cho nơi tiếp nhận để được cập nhật.</p></details></section>
@endsection

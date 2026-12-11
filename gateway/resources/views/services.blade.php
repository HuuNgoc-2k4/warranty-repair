@extends('layouts.app')
@section('title', 'Dịch vụ kỹ thuật')
@section('content')
<div class="grid gap-8">
    <header class="page-head block">
<h1 class="page-title">Dịch vụ kỹ thuật</h1>
        <p class="page-sub max-w-3xl">Chọn dịch vụ theo tình trạng máy, từ kiểm tra bảo hành đến vệ sinh, lắp ráp và bố trí góc làm việc. Nếu cần hỗ trợ tại nhà, hãy cho nhân viên biết địa chỉ và hạng mục cần làm để xác nhận lịch và chi phí.</p>
    </header>
    @include('partials.service-rates', ['rows' => [
        ['Vệ sinh PC', '299.000', '699.000'],
        ['Cài đặt phần mềm', '—', '—'],
        ['Kiểm tra và chẩn đoán lỗi', '200.000', '300.000'],
        ['Lắp PC từ linh kiện mua nơi khác', '500.000', '800.000'],
        ['Vệ sinh card đồ họa', '300.000 – 500.000', '—'],
        ['Bảo dưỡng PC dùng tản nhiệt nước custom', '800.000 – 1.800.000', '—'],
        ['Bố trí góc máy', '—', '900.000'],
        ['Vệ sinh tại nhà với keo tản nhiệt thường', '—', '699.000'],
        ['Vệ sinh tại nhà với keo tản nhiệt Cooler', '—', '749.000'],
        ['Vệ sinh góc máy khi chuyển nhà', '—', '888.000 – 999.000'],
        ['Tra keo tản nhiệt và đi dây', '399.000', '799.000'],
        ['Lắp PC từ linh kiện mua lẻ tại cửa hàng', '299.000', '499.000'],
    ]])
    <a class="link" href="{{ route('process') }}">Xem quy trình tiếp nhận và bàn giao</a>
</div>
@endsection

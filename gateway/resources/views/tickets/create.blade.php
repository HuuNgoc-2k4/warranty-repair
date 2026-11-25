@extends('layouts.app')
@section('title', 'Tạo phiếu')
@push('styles')
<link rel="stylesheet" href="{{ asset('antam/intake.css') }}">
@endpush
@section('content')
<div class="intake">
    <a class="intake-back" href="{{ route('tickets.index') }}">‹ &nbsp; Danh sách phiếu</a>
    <h1>Tạo phiếu <em>tiếp nhận.</em></h1>
    <form id="intake-form" method="POST" action="{{ route('tickets.store') }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
        <div class="intake-editor">
            <div class="intake-steps" aria-label="Các bước tiếp nhận" hidden>
                @foreach (['Thiết bị', 'Khách hàng', 'Linh kiện'] as $label)
                    <button type="button" data-step="{{ $loop->index }}" aria-controls="step-{{ $loop->index }}"><span>{{ $loop->iteration }}</span>{{ $label }}</button>
                @endforeach
            </div>
            <section class="intake-step" id="step-0" aria-labelledby="device-heading">
                <h2 id="device-heading" tabindex="-1">Tình trạng thiết bị</h2>
                <p class="step-help">Chọn máy để kiểm tra bảo hành và ghi nhận lỗi.</p>
                <label for="serial">Thiết bị tiếp nhận</label>
                <select id="serial" name="serial" required>
                    <option value="">Chọn thiết bị theo số sê-ri</option>
                    @foreach ($devices as $device)
                        <option value="{{ $device['serial'] }}" data-model="{{ $device['model'] }}" data-warranty="{{ $device['valid'] ? 'Còn bảo hành' : 'Hết bảo hành' }} · {{ $device['expires_at'] }}" @selected(old('serial') === $device['serial'])>{{ $device['model'] }} · {{ $device['serial'] }} ({{ $device['valid'] ? 'còn' : 'hết' }} bảo hành đến {{ $device['expires_at'] }})</option>
                    @endforeach
                </select>
                <label for="issue">Mô tả lỗi</label>
                <textarea id="issue" name="issue" rows="4" required maxlength="2000" placeholder="Ví dụ: Máy khởi động nhưng màn hình không hiển thị.">{{ old('issue') }}</textarea>
            </section>
            <section class="intake-step" id="step-1" aria-labelledby="customer-heading">
                <h2 id="customer-heading" tabindex="-1">Thông tin khách hàng</h2>
                <p class="step-help">Ghi lại người liên hệ để tiện trao đổi khi sửa máy.</p>
                <label for="customer">Tên khách hàng</label>
                <input id="customer" name="customer" value="{{ old('customer') }}" required maxlength="255" autocomplete="name" placeholder="Họ và tên">
                <label for="phone">Số điện thoại</label>
                <input id="phone" name="phone" value="{{ old('phone') }}" required type="tel" autocomplete="tel" minlength="8" maxlength="20" pattern="[0-9\+\-\s]{8,20}" title="Nhập từ 8 đến 20 ký tự gồm chữ số, khoảng trắng, dấu cộng hoặc dấu gạch ngang.">
            </section>
            <section class="intake-step" id="step-2" aria-labelledby="parts-heading">
                <h2 id="parts-heading" tabindex="-1">Linh kiện cần thay</h2>
                <p class="step-help">Chọn linh kiện và kiểm tra lại phiếu trước khi gửi.</p>
                <label for="part_id">Linh kiện</label>
                <select id="part_id" name="part_id" required>
                    <option value="">Chọn linh kiện trong kho</option>
                    @foreach ($parts as $part)
                        <option value="{{ $part['id'] }}" data-name="{{ $part['name'] }}" @selected((string) old('part_id') === (string) $part['id'])>{{ $part['name'] }} (còn {{ $part['available'] }})</option>
                    @endforeach
                </select>
                <label for="qty">Số lượng</label>
                <input id="qty" name="qty" type="number" min="1" max="100" value="{{ old('qty', 1) }}" required>
                <details class="demo-options" @if(old('simulate')) open @endif><summary>Tùy chọn mô phỏng</summary>@include('tickets.partials.simulate')</details>
            </section>
            <div class="intake-controls">
                <button type="button" id="previous-step" hidden>Quay lại</button>
                <button type="button" class="primary" id="next-step" hidden>Tiếp tục</button>
                <button class="primary" id="submit-ticket">Tạo phiếu</button>
            </div>
        </div>
        <aside class="receipt" aria-labelledby="receipt-title" hidden>
            <div class="receipt-art"><img src="{{ asset('antam/laptop.webp') }}" width="1060" height="795" alt=""></div>
            <div class="receipt-sheet">
                <div class="receipt-heading"><h2 id="receipt-title">Phiếu tiếp nhận</h2><span>Bản nháp</span></div>
                <dl>
                    @foreach (['model'=>'Thiết bị', 'serial'=>'Số sê-ri', 'warranty'=>'Bảo hành', 'customer'=>'Khách hàng', 'phone'=>'Điện thoại', 'part'=>'Linh kiện'] as $key=>$label)
                        <div><dt>{{ $label }}</dt><dd data-preview="{{ $key }}">—</dd></div>
                    @endforeach
                </dl>
                <div class="receipt-issue"><strong>Mô tả lỗi</strong><p data-preview="issue">—</p></div>
            </div>
        </aside>
    </form>
</div>
@endsection
@push('scripts')
<script src="{{ asset('antam/intake.js') }}" defer></script>
@endpush

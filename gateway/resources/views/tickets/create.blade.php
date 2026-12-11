@extends('layouts.app')
@section('title', 'Tạo phiếu')
@section('content')
<a class="back-link" href="{{ route('tickets.index') }}">&larr; Danh sách phiếu</a>
<div class="page-head mt-2">
    <div class="min-w-0">
        <h1 class="page-title">Tạo phiếu <span class="text-fire">tiếp nhận.</span></h1>
    </div>
</div>
{{-- Các class .intake-* và id là điểm bám của intake.js; giao diện do Tailwind quyết định --}}
<form id="intake-form" method="POST" action="{{ route('tickets.store') }}" class="grid items-start gap-6 lg:grid-cols-[minmax(0,1.6fr)_minmax(0,1fr)]">
    @csrf
    <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
    <div class="panel overflow-hidden p-0 sm:p-0">
        <div class="intake-steps grid grid-cols-3 gap-1 border-b border-line bg-ink/60 p-2" aria-label="Các bước tiếp nhận" hidden>
            @foreach (['Thiết bị', 'Khách hàng', 'Linh kiện'] as $label)
                <button type="button" data-step="{{ $loop->index }}" aria-controls="step-{{ $loop->index }}"
                        class="flex min-h-[44px] flex-col items-center justify-center gap-1 rounded-lg px-2 py-2 text-xs font-semibold text-neutral-300 transition hover:text-white aria-[current=step]:bg-raised aria-[current=step]:text-white sm:flex-row sm:gap-2 sm:text-sm">
                    <span class="grid h-6 w-6 place-items-center rounded-full border border-line2 font-mono text-xs">{{ $loop->iteration }}</span>{{ $label }}
                </button>
            @endforeach
        </div>

        <section class="intake-step p-5 sm:p-6" id="step-0" aria-labelledby="device-heading">
            <h2 class="panel-title" id="device-heading" tabindex="-1">Tình trạng thiết bị</h2>
            <p class="mb-5 mt-1 text-sm text-neutral-400">Chọn máy để kiểm tra bảo hành và ghi nhận lỗi.</p>
            <div class="form-stack">
                <div>
                    <label class="label" for="serial">Thiết bị tiếp nhận</label>
                    <select id="serial" name="serial" class="input" required>
                        <option value="">Chọn thiết bị theo số sê-ri</option>
                        @foreach ($devices as $device)
                            <option value="{{ $device['serial'] }}" data-model="{{ $device['model'] }}" data-warranty="{{ $device['valid'] ? 'Còn bảo hành' : 'Hết bảo hành' }} · {{ $device['expires_at'] }}" @selected(old('serial') === $device['serial'])>{{ $device['serial'] }} - {{ $device['model'] }} ({{ $device['valid'] ? 'còn' : 'hết' }} bảo hành đến {{ $device['expires_at'] }})</option>
                        @endforeach
                    </select>
                    <p id="device-warranty" role="status" class="mt-2 break-words rounded-lg border-l-2 border-emerald-400 bg-emerald-400/10 px-3 py-2 text-sm text-emerald-300" hidden></p>
                </div>
                <div>
                    <label class="label" for="issue">Mô tả lỗi</label>
                    <textarea id="issue" name="issue" rows="4" class="input" required maxlength="2000" placeholder="Ví dụ: Máy khởi động nhưng màn hình không hiển thị.">{{ old('issue') }}</textarea>
                </div>
            </div>
        </section>

        <section class="intake-step p-5 sm:p-6" id="step-1" aria-labelledby="customer-heading">
            <h2 class="panel-title" id="customer-heading" tabindex="-1">Thông tin khách hàng</h2>
            <p class="mb-5 mt-1 text-sm text-neutral-400">Ghi lại người liên hệ để tiện trao đổi khi sửa máy.</p>
            <div class="form-stack">
                <div>
                    <label class="label" for="customer">Tên khách hàng</label>
                    <input id="customer" name="customer" class="input" value="{{ old('customer') }}" required maxlength="255" autocomplete="name" placeholder="Họ và tên">
                </div>
                <div>
                    <label class="label" for="phone">Số điện thoại</label>
                    <input id="phone" name="phone" class="input" value="{{ old('phone') }}" required type="tel" autocomplete="tel" minlength="8" maxlength="20" pattern="[0-9\+\-\s]{8,20}" title="Nhập từ 8 đến 20 ký tự gồm chữ số, khoảng trắng, dấu cộng hoặc dấu gạch ngang.">
                </div>
            </div>
        </section>

        <section class="intake-step p-5 sm:p-6" id="step-2" aria-labelledby="parts-heading">
            <h2 class="panel-title" id="parts-heading" tabindex="-1">Linh kiện cần thay</h2>
            <p class="mb-5 mt-1 text-sm text-neutral-400">Chọn linh kiện và kiểm tra lại phiếu trước khi gửi.</p>
            <div class="form-stack">
                <div>
                    <label class="label" for="part_id">Linh kiện</label>
                    <select id="part_id" name="part_id" class="input" required>
                        <option value="">Chọn linh kiện trong kho</option>
                        @foreach ($parts as $part)
                            <option value="{{ $part['id'] }}" data-name="{{ $part['name'] }}" @selected((string) old('part_id') === (string) $part['id'])>{{ $part['name'] }} (còn {{ $part['available'] }})</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="qty">Số lượng</label>
                    <input id="qty" name="qty" type="number" class="input" min="1" max="100" value="{{ old('qty', 1) }}" required>
                </div>
                <details class="rounded-lg border border-line p-3" @if(old('simulate')) open @endif>
                    <summary class="min-h-[44px] cursor-pointer py-2 text-sm font-semibold text-neutral-300">Tùy chọn mô phỏng</summary>
                    <div class="pt-2">@include('tickets.partials.simulate')</div>
                </details>
            </div>
        </section>

        <div class="flex items-center justify-end gap-3 border-t border-line p-4 sm:px-6">
            <button type="button" class="btn mr-auto" id="previous-step" hidden>Quay lại</button>
            <button type="button" class="btn btn-primary" id="next-step" hidden>Tiếp tục</button>
            <button class="btn btn-primary" id="submit-ticket">Tạo phiếu</button>
        </div>
    </div>

    <aside class="receipt panel h-fit lg:sticky lg:top-24" aria-labelledby="receipt-title" hidden>
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-dashed border-line2 pb-4">
            <h2 class="panel-title" id="receipt-title">Phiếu tiếp nhận</h2>
            <span class="badge badge-ok">Bản nháp</span>
        </div>
        <dl class="mt-4 grid gap-3 text-sm">
            @foreach (['model'=>'Thiết bị', 'serial'=>'Số sê-ri', 'warranty'=>'Bảo hành', 'customer'=>'Khách hàng', 'phone'=>'Điện thoại', 'part'=>'Linh kiện'] as $key=>$label)
                <div class="grid grid-cols-[6rem_minmax(0,1fr)] gap-3"><dt class="text-neutral-400">{{ $label }}</dt><dd class="break-words text-right font-semibold text-white" data-preview="{{ $key }}">—</dd></div>
            @endforeach
        </dl>
        <div class="mt-4 border-t border-dashed border-line2 pt-4 text-sm"><strong class="text-white">Mô tả lỗi</strong><p class="mt-1 whitespace-pre-line break-words text-neutral-300" data-preview="issue">—</p></div>
    </aside>
</form>
@endsection
@push('scripts')
<script src="{{ asset('antam/intake.js') }}" defer></script>
@endpush

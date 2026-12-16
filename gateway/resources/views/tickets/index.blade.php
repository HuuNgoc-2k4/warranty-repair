@php use App\Enums\TicketStatus; @endphp
@extends('layouts.app')
@section('title', 'Phiếu bảo hành')
@php
    $pendingCount = collect($tickets)->where('status', TicketStatus::PENDING->value)->count();
    $query = fn (?string $value, ?bool $mineOn = null) => array_filter(['status' => $value, 'mine' => ($mineOn ?? $mine) ? 1 : null]);
    $countTotal = $counts ? array_sum($counts) : null;
@endphp
@section('content')
    <div class="flex items-center gap-2 mb-3">
        <h1 class="text-xl font-semibold mr-auto">Phiếu bảo hành</h1>
        @can('tickets.create')
            <button type="button" data-open="ticket-create" class="btn btn-primary">@include('layouts.partials.icon', ['name' => 'plus', 'class' => 'size-4']) Tạo phiếu bảo hành</button>
        @endcan
    </div>

    {{-- Thanh tổng quan: tỷ lệ phiếu theo trạng thái, đồng thời là bộ lọc --}}
    <div class="card p-3 mb-3 space-y-3">
        @if ($countTotal)
            <div class="flex h-2.5 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Tỷ lệ phiếu bảo hành theo trạng thái">
                @foreach (TicketStatus::cases() as $case)
                    @if (($counts[$case->value] ?? 0) > 0)
                        <span class="h-full" style="width: {{ round($counts[$case->value] / $countTotal * 100, 2) }}%; background: {{ $case->color() }}" title="{{ $case->label() }}: {{ $counts[$case->value] }}"></span>
                    @endif
                @endforeach
            </div>
        @endif
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
            <a href="{{ route('tickets.index', $query(null)) }}" class="flex items-center gap-2 min-h-11 px-3 rounded-lg border text-sm {{ $status ? 'border-slate-200 hover:bg-slate-50' : 'border-indigo-600 bg-indigo-50 text-indigo-700 font-medium' }}">
                @include('layouts.partials.icon', ['name' => 'list', 'class' => 'size-4'])
                <span class="flex-1 min-w-0">Tất cả</span>
                @if ($countTotal !== null)<span class="font-semibold">{{ $countTotal }}</span>@endif
            </a>
            @foreach (TicketStatus::cases() as $case)
                @php $count = $counts[$case->value] ?? null; @endphp
                <a href="{{ route('tickets.index', $query($case->value)) }}" class="flex items-center gap-2 min-h-11 px-3 rounded-lg border text-sm {{ $status === $case->value ? 'border-indigo-600 bg-indigo-50 text-indigo-700 font-medium' : 'border-slate-200 hover:bg-slate-50' }} {{ $count === 0 && $status !== $case->value ? 'text-slate-400' : '' }}">
                    <span class="size-2.5 rounded-full shrink-0" style="background: {{ $case->color() }}"></span>
                    <span class="flex-1 min-w-0 break-words">{{ $case->label() }}</span>
                    @if ($count !== null)<span class="font-semibold">{{ $count }}</span>@endif
                </a>
            @endforeach
        </div>
    </div>

    <div class="flex items-center gap-2 mb-3">
        <div class="relative flex-1">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">@include('layouts.partials.icon', ['name' => 'search', 'class' => 'size-4'])</span>
            <input type="search" data-filter="#ticket-list" placeholder="Mã, serial, tên, SĐT" class="input pl-9" aria-label="Tìm phiếu bảo hành">
        </div>
        @unless ($restricted)
        <a href="{{ route('tickets.index', $query($status, !$mine)) }}" class="btn {{ $mine ? 'border-indigo-600 bg-indigo-50 text-indigo-700' : '' }}">@include('layouts.partials.icon', ['name' => 'user', 'class' => 'size-4']) Của tôi</a>
        @endunless
    </div>

    @if ($pendingCount > 0)
        <div class="mb-3 flex flex-wrap items-center gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            <p class="flex-1 min-w-0">{{ $pendingCount }} phiếu bảo hành chưa rõ kho đã giữ linh kiện hay chưa.</p>
            @can('tickets.reconcile')
                <form method="POST" action="{{ route('tickets.reconcile') }}">
                    @csrf
                    <button class="btn">@include('layouts.partials.icon', ['name' => 'refresh', 'class' => 'size-4']) Đối soát</button>
                </form>
            @endcan
        </div>
    @endif

    <div id="ticket-list" class="card divide-y divide-slate-100 overflow-hidden">
        @foreach ($tickets as $ticket)
            @php $state = TicketStatus::tryFrom($ticket['status']); @endphp
            <a href="{{ route('tickets.show', $ticket['id']) }}" data-search="{{ mb_strtolower($ticket['id'].' '.$ticket['serial'].' '.$ticket['customer'].' '.($ticket['phone'] ?? '')) }}"
               class="flex items-center gap-3 px-4 py-3 min-h-16 hover:bg-slate-50">
                <span class="size-10 shrink-0 rounded-full grid place-items-center {{ $state?->badge() }}">@include('layouts.partials.icon', ['name' => $state?->icon() ?? 'tickets', 'class' => 'size-5'])</span>
                <span class="flex-1 min-w-0">
                    <span class="block font-medium break-words">{{ $ticket['customer'] }} <span class="text-xs font-normal text-slate-400">#{{ $ticket['id'] }}</span></span>
                    <span class="mt-0.5 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-slate-500">
                        <span class="inline-flex items-center gap-1 break-words">@include('layouts.partials.icon', ['name' => 'device', 'class' => 'size-3.5']){{ $ticket['serial'] }}</span>
                        <span class="inline-flex items-center gap-1 {{ $ticket['in_warranty'] ? 'text-emerald-700' : '' }}">@include('layouts.partials.icon', ['name' => 'shield', 'class' => 'size-3.5']){{ $ticket['in_warranty'] ? 'Còn bảo hành' : 'Hết bảo hành' }}</span>
                        @if (!empty($ticket['technician_name']))
                            <span class="inline-flex items-center gap-1 break-words">@include('layouts.partials.icon', ['name' => 'user', 'class' => 'size-3.5']){{ $ticket['technician_name'] }}</span>
                        @endif
                    </span>
                </span>
                <span class="badge {{ $state?->badge() }}">{{ $state?->label() ?? $ticket['status'] }}</span>
            </a>
        @endforeach
        <p data-empty class="{{ count($tickets) ? 'hidden' : '' }} px-4 py-10 text-center text-sm text-slate-500">{{ count($tickets) ? 'Không có phiếu bảo hành khớp.' : 'Chưa có phiếu bảo hành nào.' }}</p>
    </div>

    @can('tickets.create')
        <x-modal id="ticket-create" title="Tạo phiếu bảo hành">
            <form method="POST" action="{{ route('tickets.store') }}" class="flex flex-col min-h-0 flex-1">
                @csrf
                {{-- Khóa chống gửi trùng: bấm đúp hay F5 sau khi submit vẫn chỉ tạo một phiếu --}}
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">
                <div class="p-4 space-y-4 overflow-y-auto">
                    <div>
                        <label class="label" for="serial">Thiết bị</label>
                        <select id="serial" name="serial" required class="input">
                            <option value="">Chọn thiết bị</option>
                            @foreach ($devices as $device)
                                <option value="{{ $device['serial'] }}" @selected(old('serial') === $device['serial'])>{{ $device['serial'] }} - {{ $device['model'] }} ({{ $device['valid'] ? 'còn' : 'hết' }} bảo hành)</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="label" for="customer">Khách hàng</label>
                            <input id="customer" name="customer" value="{{ old('customer') }}" required maxlength="255" class="input">
                        </div>
                        <div>
                            <label class="label" for="phone">Số điện thoại</label>
                            <input id="phone" name="phone" value="{{ old('phone') }}" required inputmode="tel" class="input">
                        </div>
                    </div>
                    <div>
                        <label class="label" for="issue">Mô tả lỗi</label>
                        <textarea id="issue" name="issue" rows="2" required maxlength="2000" class="input">{{ old('issue') }}</textarea>
                    </div>
                    <div>
                        <label class="label" for="technician_id">Kỹ thuật viên phụ trách</label>
                        <select id="technician_id" name="technician_id" required class="input">
                            <option value="">Chọn kỹ thuật viên</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected((string) old('technician_id') === (string) $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <p class="hint">Chỉ kỹ thuật viên được chọn mới thấy phiếu này.</p>
                    </div>
                    <div class="grid grid-cols-3 gap-4">
                        <div class="col-span-2">
                            <label class="label" for="part_id">Linh kiện thay thế</label>
                            <select id="part_id" name="part_id" required class="input">
                                <option value="">Chọn linh kiện</option>
                                @foreach ($parts as $part)
                                    <option value="{{ $part['id'] }}" @selected((string) old('part_id') === (string) $part['id'])>{{ $part['name'] }} (còn {{ $part['available'] }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label" for="qty">Số lượng</label>
                            <input id="qty" name="qty" type="number" inputmode="numeric" min="1" max="100" value="{{ old('qty', 1) }}" required class="input">
                        </div>
                    </div>
                </div>
                <div class="flex gap-2 justify-end p-4 border-t border-slate-100">
                    <button type="button" data-close class="btn">Đóng</button>
                    <button class="btn btn-primary">Tạo phiếu bảo hành</button>
                </div>
            </form>
        </x-modal>
        @if (old('serial') !== null || old('customer') !== null)
            @push('scripts')<script>openOverlay('ticket-create');</script>@endpush
        @endif
    @endcan
@endsection

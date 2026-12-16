@php
    use App\Enums\TicketStatus;
    $state = TicketStatus::tryFrom($ticket['status']);
    $canStatus = $state?->next() && auth()->user()->can('tickets.status');
    $next = $canStatus ? $state->next() : null;
    $canCancel = $ticket['status'] === 'RECEIVED' && auth()->user()->can('tickets.cancel');
    $canReconcile = $ticket['status'] === 'PENDING' && auth()->user()->can('tickets.reconcile');
@endphp
@extends('layouts.app')
@section('title', 'Phiếu #'.$ticket['id'])
@section('content')
    <a href="{{ route('tickets.index') }}" class="back-link no-print">&larr; Danh sách phiếu</a>
    <div class="page-head mt-2">
        <div class="min-w-0">
            <h1 class="page-title">Phiếu #{{ $ticket['id'] }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-3">
            <span class="badge {{ $state?->badge() ?? 'badge-muted' }}">{{ $state?->label() ?? $ticket['status'] }}</span>
            <button type="button" class="btn no-print" hidden data-print>In phiếu</button>
        </div>
    </div>

    <div class="grid gap-6">
        <div class="panel">
            <dl class="dl-grid">
                <div><dt>Số sê-ri</dt><dd class="font-mono">{{ $ticket['serial'] }}</dd></div>
                <div><dt>Bảo hành</dt><dd class="{{ $ticket['in_warranty'] ? 'text-emerald-400' : 'text-amber-300' }}">{{ $ticket['in_warranty'] ? 'Còn bảo hành' : 'Hết bảo hành' }}</dd></div>
                <div><dt>Khách hàng</dt><dd>{{ $ticket['customer'] }}</dd></div>
                <div><dt>Điện thoại</dt><dd>{{ $ticket['phone'] }}</dd></div>
                <div><dt>Linh kiện</dt><dd>#{{ $ticket['part_id'] }} × {{ $ticket['qty'] }}</dd></div>
                @if ($ticket['failure_reason'])
                    <div><dt>Lý do thất bại</dt><dd class="text-red-300">{{ $ticket['failure_reason'] }}</dd></div>
                @endif
                <div class="sm:col-span-2"><dt>Mô tả lỗi</dt><dd class="whitespace-pre-line">{{ $ticket['issue'] }}</dd></div>
            </dl>
        </div>

        @if ($next || $canCancel || $canReconcile)
            <div class="panel form-stack no-print">
                <h2 class="panel-title">Thao tác</h2>
                @if ($canReconcile)
                    <p class="text-sm text-neutral-300">Chưa rõ kho đã giữ linh kiện hay chưa. Bấm đối soát để tra lại.</p>
                    <form method="POST" action="{{ route('tickets.reconcile') }}">
                        @csrf
                        <button class="btn btn-primary">Đối soát ngay</button>
                    </form>
                @else
                    <div class="form-grid items-start">
                        @if ($next)
                            <form method="POST" action="{{ route('tickets.status', $ticket['id']) }}" class="form-stack">
                                @csrf
                                <input type="hidden" name="status" value="{{ $next['status'] }}">
                                @if ($next['status'] === 'REPAIRING') @include('tickets.partials.simulate', ['suffix' => 'status']) @endif
                                <button class="btn btn-primary">{{ $next['label'] }}</button>
                            </form>
                        @endif
                        @if ($canCancel)
                            <form method="POST" action="{{ route('tickets.cancel', $ticket['id']) }}" class="form-stack" onsubmit="return confirm('Hủy phiếu và trả linh kiện về kho?')">
                                @csrf
                                @include('tickets.partials.simulate', ['suffix' => 'cancel'])
                                <button class="btn btn-danger">Hủy phiếu</button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        @endif

        <div class="panel">
            <h2 class="panel-title mb-5">Lịch sử xử lý</h2>
            <ul class="timeline">
                @forelse ($ticket['events'] ?? [] as $event)
                    @php $to = TicketStatus::tryFrom($event['to_status']); @endphp
                    <li>
                        <span class="block font-mono text-xs text-neutral-400">{{ \Carbon\Carbon::parse($event['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</span>
                        <span class="font-semibold text-white">{{ $to?->label() ?? $event['to_status'] }}</span>
                        @if ($event['note'])<span class="break-words text-neutral-300">- {{ $event['note'] }}</span>@endif
                    </li>
                @empty
                    <li>Chưa có cập nhật.</li>
                @endforelse
            </ul>
        </div>
    </div>
@endsection

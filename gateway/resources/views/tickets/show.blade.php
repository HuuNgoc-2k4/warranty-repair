@php
    use App\Enums\TicketStatus;
    $state = TicketStatus::tryFrom($ticket['status']);
    $next = $state?->next() && auth()->user()->can('tickets.status') ? $state->next() : null;
    $canCancel = $ticket['status'] === 'RECEIVED' && auth()->user()->can('tickets.cancel');
    $canReconcile = $ticket['status'] === 'PENDING' && auth()->user()->can('tickets.reconcile');
    $canAssign = in_array($ticket['status'], ['RECEIVED', 'REPAIRING'], true) && auth()->user()->can('tickets.assign');
    $canQuote = in_array($ticket['status'], ['RECEIVED', 'REPAIRING', 'DONE'], true) && auth()->user()->can('tickets.quote');
    $money = fn ($amount) => number_format((int) $amount, 0, ',', '.').' ₫';
    $time = fn ($value) => \Carbon\Carbon::parse($value)->timezone(config('app.timezone'))->format('d/m/Y H:i');
    $createdAt = $ticket['events'][0]['created_at'] ?? null;
    $partsCost = (int) ($ticket['unit_price'] ?? 0) * (int) $ticket['qty'];
    $laborCost = (int) ($ticket['labor_fee'] ?? 0);
    $costTotal = $partsCost + $laborCost;
    $info = [
        ['Khách hàng', $ticket['customer'], 'user'],
        ['Điện thoại', $ticket['phone'], 'phone'],
        ['Serial', $ticket['serial'], 'device'],
        ['Bảo hành', $ticket['in_warranty'] ? 'Còn bảo hành' : 'Hết bảo hành', 'shield']
    ];
@endphp
@extends('layouts.app')
@section('title', 'Phiếu bảo hành #'.$ticket['id'])
@section('content')
    <div class="flex items-center gap-1 mb-4">
        <a href="{{ route('tickets.index') }}" class="icon-btn -ml-2" aria-label="Danh sách phiếu bảo hành">@include('layouts.partials.icon', ['name' => 'back'])</a>
        <div class="min-w-0">
            <h1 class="text-xl font-semibold leading-tight">Phiếu bảo hành #{{ $ticket['id'] }}</h1>
            @if ($createdAt)<p class="text-xs text-slate-500">Tạo lúc {{ $time($createdAt) }}</p>@endif
        </div>
        <span class="badge ml-3 gap-1 {{ $state?->badge() }}">@if ($state)@include('layouts.partials.icon', ['name' => $state->icon(), 'class' => 'size-3.5'])@endif{{ $state?->label() ?? $ticket['status'] }}</span>
    </div>

    <div class="card mb-4 overflow-hidden">
        <div class="p-4 sm:p-5">@include('tickets.partials.stepper', ['status' => $ticket['status']])</div>
        @if ($canReconcile)
            <form method="POST" action="{{ route('tickets.reconcile') }}" class="flex flex-wrap items-center gap-3 px-4 sm:px-5 py-3 border-t border-slate-100 bg-amber-50">
                @csrf
                <span class="text-amber-700">@include('layouts.partials.icon', ['name' => 'alert'])</span>
                <p class="flex-1 min-w-0 text-sm text-amber-900">Chưa rõ kho đã giữ linh kiện hay chưa.</p>
                <button class="btn">@include('layouts.partials.icon', ['name' => 'refresh', 'class' => 'size-4']) Đối soát</button>
            </form>
        @elseif ($next || $canCancel)
            {{-- Một form cho cả hai nút, mỗi nút có formaction riêng --}}
            <form method="POST" action="{{ $next ? route('tickets.status', $ticket['id']) : route('tickets.cancel', $ticket['id']) }}" class="px-4 sm:px-5 py-3 border-t border-slate-100 bg-slate-50/60">
                @csrf
                @if ($next)
                    <input type="hidden" name="status" value="{{ $next['status'] }}">
                @endif
                <div class="flex flex-wrap items-center gap-2">
                    @if ($next)
                        <button class="btn btn-primary grow sm:grow-0 px-5">@include('layouts.partials.icon', ['name' => \App\Enums\TicketStatus::from($next['status'])->icon(), 'class' => 'size-4']) {{ $next['label'] }}</button>
                    @endif
                    @if ($canCancel)
                        <button formaction="{{ route('tickets.cancel', $ticket['id']) }}" data-confirm="Hủy phiếu bảo hành #{{ $ticket['id'] }}?" data-confirm-text="Linh kiện đã giữ sẽ được trả về kho." data-confirm-label="Hủy phiếu bảo hành" data-danger class="btn btn-danger grow sm:grow-0">Hủy phiếu bảo hành</button>
                    @endif
                </div>
            </form>
        @endif
    </div>

    <div class="grid lg:grid-cols-3 gap-4 items-start">
        <div class="lg:col-span-2 space-y-4 min-w-0">
            <section class="card p-4 sm:p-5">
                <dl class="grid sm:grid-cols-2 gap-x-6 gap-y-4 text-sm">
                    @foreach ($info as [$label, $value, $icon])
                        <div class="flex items-start gap-3 min-w-0">
                            <span class="size-9 shrink-0 rounded-full bg-slate-100 text-slate-500 grid place-items-center">@include('layouts.partials.icon', ['name' => $icon, 'class' => 'size-4'])</span>
                            <div class="min-w-0">
                                <dt class="text-xs text-slate-500">{{ $label }}</dt>
                                <dd class="font-medium break-words">
                                    @if ($icon === 'phone')<a href="tel:{{ $value }}" class="text-indigo-700">{{ $value }}</a>@else{{ $value }}@endif
                                </dd>
                            </div>
                        </div>
                    @endforeach
                </dl>
                <div class="mt-4 rounded-lg bg-slate-50 p-3">
                    <p class="text-xs text-slate-500 mb-0.5">Mô tả lỗi</p>
                    <p class="text-sm break-words whitespace-pre-line">{{ $ticket['issue'] }}</p>
                </div>
                @if ($ticket['failure_reason'])
                    <div class="mt-3 flex items-start gap-2 rounded-lg bg-red-50 p-3 text-sm text-red-800">
                        @include('layouts.partials.icon', ['name' => 'alert', 'class' => 'size-4 mt-0.5'])
                        <p class="min-w-0 break-words"><span class="font-medium">Lý do thất bại:</span> {{ $ticket['failure_reason'] }}</p>
                    </div>
                @endif
            </section>

            <section class="card p-4 sm:p-5">
                <h2 class="font-semibold mb-4">Lịch sử</h2>
                <ol class="relative space-y-4 before:absolute before:left-3 before:top-3 before:bottom-3 before:w-px before:bg-slate-200">
                    @foreach ($ticket['events'] ?? [] as $event)
                        @php $to = TicketStatus::tryFrom($event['to_status']); @endphp
                        <li class="relative pl-10 min-w-0 text-sm">
                            <span class="absolute left-0 top-0 size-6 rounded-full grid place-items-center ring-4 ring-white {{ $to?->badge() ?? 'bg-slate-100 text-slate-600' }}">@include('layouts.partials.icon', ['name' => $to?->icon() ?? 'history', 'class' => 'size-3.5'])</span>
                            <p><span class="font-medium">{{ $to?->label() ?? $event['to_status'] }}</span> <span class="text-xs text-slate-500 ml-1">{{ $time($event['created_at']) }}</span></p>
                            @if ($event['note'])<p class="text-slate-600 break-words">{{ $event['note'] }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </section>

            <details class="card px-4 sm:px-5">
                <summary class="min-h-14 flex items-center gap-2 cursor-pointer font-semibold">Thông báo đã gửi @if ($notifications)<span class="badge bg-slate-100 text-slate-600">{{ count($notifications) }}</span>@endif</summary>
                <div class="pb-4">
                    @if ($notifications === null)
                        <p class="text-sm text-slate-500">Không lấy được thông báo, dịch vụ thông báo đang không phản hồi.</p>
                    @elseif ($notifications === [])
                        <p class="text-sm text-slate-500">Chưa có thông báo nào.</p>
                    @else
                        <ul class="divide-y divide-slate-100 text-sm">
                            @foreach ($notifications as $notification)
                                @php
                                    $delivery = match ($notification['status']) {
                                        'SENT' => ['Đã gửi', 'bg-emerald-100 text-emerald-800'],
                                        'SKIPPED' => ['Chưa cấu hình bot', 'bg-slate-100 text-slate-600'],
                                        'FAILED' => ['Gửi lỗi, đang thử lại', 'bg-red-100 text-red-800'],
                                        default => ['Đang gửi', 'bg-amber-100 text-amber-800']
                                    };
                                @endphp
                                <li class="py-2.5 min-w-0">
                                    <p class="break-words">{{ $notification['message'] }}</p>
                                    <p class="mt-1 flex flex-wrap items-center gap-2 text-xs text-slate-500">{{ $time($notification['created_at']) }} <span class="badge {{ $delivery[1] }}">{{ $delivery[0] }}</span></p>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </div>
            </details>
        </div>

        <div class="space-y-4 min-w-0">
            <section class="card p-4 sm:p-5">
                <p class="text-xs text-slate-500">Khách phải trả</p>
                <p class="mt-0.5 text-xl font-semibold {{ $ticket['in_warranty'] ? 'text-emerald-700' : '' }}">{{ $ticket['in_warranty'] ? 'Miễn phí (trong bảo hành)' : $money($ticket['total_fee'] ?? 0) }}</p>
                @if ($costTotal > 0)
                    <div class="mt-4 flex h-2 rounded-full overflow-hidden bg-slate-100" role="img" aria-label="Cơ cấu chi phí">
                        <span class="bg-indigo-500" style="width: {{ round($partsCost / $costTotal * 100, 2) }}%"></span>
                        <span class="bg-sky-400" style="width: {{ round($laborCost / $costTotal * 100, 2) }}%"></span>
                    </div>
                @endif
                <dl class="mt-3 text-sm space-y-2">
                    <div class="flex items-center justify-between gap-3"><dt class="flex items-center gap-2 text-slate-500"><span class="size-2 rounded-full bg-indigo-500"></span>Linh kiện</dt><dd class="text-right break-words min-w-0">{{ $partName ?? '#'.$ticket['part_id'] }} × {{ $ticket['qty'] }}</dd></div>
                    @isset($ticket['unit_price'])
                        <div class="flex items-center justify-between gap-3"><dt class="pl-4 text-slate-500">Đơn giá</dt><dd>{{ $money($ticket['unit_price']) }} × {{ $ticket['qty'] }}</dd></div>
                    @endisset
                    <div class="flex items-center justify-between gap-3"><dt class="flex items-center gap-2 text-slate-500"><span class="size-2 rounded-full bg-sky-400"></span>Phí công</dt><dd>{{ $money($laborCost) }}</dd></div>
                </dl>
                @if ($canQuote)
                    <form method="POST" action="{{ route('tickets.quote', $ticket['id']) }}" class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                        @csrf
                        <label class="label" for="labor_fee">Phí công</label>
                        <div class="relative"><input id="labor_fee" name="labor_fee" type="number" inputmode="numeric" min="0" step="1000" required value="{{ $laborCost }}" class="input pr-10"><span class="suffix">₫</span></div>
                        <button class="btn w-full">Cập nhật phí công</button>
                    </form>
                @endif
            </section>

            <section class="card p-4 sm:p-5">
                <p class="text-xs text-slate-500 mb-2">Kỹ thuật viên</p>
                <div class="flex items-center gap-3">
                    @if (!empty($ticket['technician_name']))
                        <span class="size-10 shrink-0 rounded-full bg-indigo-100 text-indigo-700 grid place-items-center font-semibold">{{ mb_strtoupper(mb_substr($ticket['technician_name'], 0, 1)) }}</span>
                        <p class="font-medium break-words min-w-0">{{ $ticket['technician_name'] }}</p>
                    @else
                        <span class="size-10 shrink-0 rounded-full border border-dashed border-slate-300 text-slate-400 grid place-items-center">@include('layouts.partials.icon', ['name' => 'user'])</span>
                        <p class="text-slate-500">Chưa phân công</p>
                    @endif
                </div>
                @if ($canAssign)
                    <form method="POST" action="{{ route('tickets.assign', $ticket['id']) }}" class="mt-4 pt-4 border-t border-slate-100 space-y-2">
                        @csrf
                        <select name="technician_id" required aria-label="Kỹ thuật viên" class="input">
                            <option value="">Chọn kỹ thuật viên</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(($ticket['technician_id'] ?? null) === $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <button class="btn w-full">Phân công</button>
                    </form>
                @endif
            </section>
        </div>
    </div>
@endsection

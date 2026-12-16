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
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <h1 class="text-xl font-semibold">Phiếu #{{ $ticket['id'] }}</h1>
        <span class="px-2 py-1 rounded text-xs {{ $state?->badge() }}">{{ $state?->label() ?? $ticket['status'] }}</span>
        <a href="{{ route('tickets.index') }}" class="ml-auto text-sm text-indigo-700 underline">&larr; Danh sách</a>
    </div>

    <div class="bg-white rounded-lg shadow p-4 sm:p-5 mb-4">
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div class="min-w-0"><dt class="text-gray-500">Serial</dt><dd class="break-words">{{ $ticket['serial'] }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Bảo hành</dt><dd>{{ $ticket['in_warranty'] ? 'Còn bảo hành' : 'Hết bảo hành' }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Khách hàng</dt><dd class="break-words">{{ $ticket['customer'] }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Điện thoại</dt><dd class="break-words">{{ $ticket['phone'] }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Linh kiện</dt><dd>#{{ $ticket['part_id'] }} × {{ $ticket['qty'] }}</dd></div>
            @if ($ticket['failure_reason'])
                <div class="min-w-0"><dt class="text-gray-500">Lý do thất bại</dt><dd class="break-words">{{ $ticket['failure_reason'] }}</dd></div>
            @endif
            <div class="min-w-0 sm:col-span-2"><dt class="text-gray-500">Mô tả lỗi</dt><dd class="break-words whitespace-pre-line">{{ $ticket['issue'] }}</dd></div>
        </dl>
    </div>

    @php
        $money = fn ($amount) => number_format((int) $amount, 0, ',', '.').' ₫';
        $canAssign = in_array($ticket['status'], ['RECEIVED', 'REPAIRING'], true) && auth()->user()->can('tickets.assign');
        $canQuote = in_array($ticket['status'], ['RECEIVED', 'REPAIRING', 'DONE'], true) && auth()->user()->can('tickets.quote');
    @endphp
    <div class="bg-white rounded-lg shadow p-4 sm:p-5 mb-4">
        <h2 class="font-semibold mb-3">Chi phí và kỹ thuật viên</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
            <div class="min-w-0"><dt class="text-gray-500">Kỹ thuật viên</dt><dd class="break-words">{{ $ticket['technician_name'] ?? 'Chưa phân công' }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Linh kiện (giá chốt lúc giữ hàng)</dt><dd>{{ isset($ticket['unit_price']) ? $money($ticket['unit_price']).' × '.$ticket['qty'] : '—' }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Phí công</dt><dd>{{ $money($ticket['labor_fee'] ?? 0) }}</dd></div>
            <div class="min-w-0"><dt class="text-gray-500">Khách phải trả</dt><dd class="font-semibold">{{ $ticket['in_warranty'] ? 'Miễn phí (trong bảo hành)' : $money($ticket['total_fee'] ?? 0) }}</dd></div>
        </dl>
        @if ($canAssign || $canQuote)
            <div class="mt-4 flex flex-col sm:flex-row gap-3">
                @if ($canAssign)
                    <form method="POST" action="{{ route('tickets.assign', $ticket['id']) }}" class="flex flex-col sm:flex-row gap-2 sm:flex-1 min-w-0">
                        @csrf
                        <select name="technician_id" required aria-label="Kỹ thuật viên" class="min-h-11 w-full rounded border border-gray-300 bg-white px-3">
                            <option value="">-- Chọn kỹ thuật viên --</option>
                            @foreach ($technicians as $technician)
                                <option value="{{ $technician->id }}" @selected(($ticket['technician_id'] ?? null) === $technician->id)>{{ $technician->name }}</option>
                            @endforeach
                        </select>
                        <button class="min-h-11 px-4 rounded border border-gray-300 hover:bg-gray-100 shrink-0">Phân công</button>
                    </form>
                @endif
                @if ($canQuote)
                    <form method="POST" action="{{ route('tickets.quote', $ticket['id']) }}" class="flex flex-col sm:flex-row gap-2 sm:flex-1 min-w-0">
                        @csrf
                        <input name="labor_fee" type="number" inputmode="numeric" min="0" step="1000" required value="{{ $ticket['labor_fee'] ?? 0 }}" aria-label="Phí công (₫)" class="min-h-11 w-full rounded border border-gray-300 px-3">
                        <button class="min-h-11 px-4 rounded border border-gray-300 hover:bg-gray-100 shrink-0">Cập nhật phí công</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    @if ($next || $canCancel || $canReconcile)
        <div class="bg-white rounded-lg shadow p-4 sm:p-5 mb-4 space-y-3">
            <h2 class="font-semibold">Thao tác</h2>
            @if ($canReconcile)
                <p class="text-sm text-amber-800">Chưa rõ kho đã giữ linh kiện hay chưa. Bấm đối soát để tra lại.</p>
                <form method="POST" action="{{ route('tickets.reconcile') }}">
                    @csrf
                    <button class="px-4 min-h-11 rounded bg-amber-600 text-white hover:bg-amber-700">Đối soát ngay</button>
                </form>
            @else
                <div class="flex flex-col sm:flex-row gap-3 sm:items-end">
                    @if ($next)
                        <form method="POST" action="{{ route('tickets.status', $ticket['id']) }}" class="sm:flex-1">
                            @csrf
                            <input type="hidden" name="status" value="{{ $next['status'] }}">
                            @if ($next['status'] === 'REPAIRING') @include('tickets.partials.simulate', ['suffix' => 'status']) @endif
                            <button class="mt-3 w-full sm:w-auto px-4 min-h-11 rounded bg-indigo-600 text-white hover:bg-indigo-700">{{ $next['label'] }}</button>
                        </form>
                    @endif
                    @if ($canCancel)
                        <form method="POST" action="{{ route('tickets.cancel', $ticket['id']) }}" class="sm:flex-1" onsubmit="return confirm('Hủy phiếu và trả linh kiện về kho?')">
                            @csrf
                            @include('tickets.partials.simulate', ['suffix' => 'cancel'])
                            <button class="mt-3 w-full sm:w-auto px-4 min-h-11 rounded border border-red-300 text-red-700 hover:bg-red-50">Hủy phiếu</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    @endif

    <div class="bg-white rounded-lg shadow p-4 sm:p-5">
        <h2 class="font-semibold mb-3">Lịch sử</h2>
        <ul class="space-y-2 text-sm">
            @foreach ($ticket['events'] ?? [] as $event)
                @php $to = TicketStatus::tryFrom($event['to_status']); @endphp
                <li class="flex flex-wrap gap-x-2 min-w-0">
                    <span class="text-gray-500">{{ \Carbon\Carbon::parse($event['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</span>
                    <span class="font-medium">{{ $to?->label() ?? $event['to_status'] }}</span>
                    @if ($event['note'])<span class="text-gray-600 break-words">- {{ $event['note'] }}</span>@endif
                </li>
            @endforeach
        </ul>
    </div>

    <div class="bg-white rounded-lg shadow p-4 sm:p-5 mt-4">
        <h2 class="font-semibold mb-3">Thông báo đã gửi <span class="text-xs font-normal text-gray-500">(Telegram)</span></h2>
        @if ($notifications === null)
            <p class="text-sm text-gray-500">Không lấy được thông báo, dịch vụ thông báo đang không phản hồi.</p>
        @elseif ($notifications === [])
            <p class="text-sm text-gray-500">Chưa có thông báo nào.</p>
        @else
            <ul class="space-y-2 text-sm">
                @foreach ($notifications as $notification)
                    <li class="flex flex-wrap gap-x-2 min-w-0">
                        <span class="text-gray-500">{{ \Carbon\Carbon::parse($notification['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i:s') }}</span>
                        <span class="break-words min-w-0">{{ $notification['message'] }}</span>
                        @php
                            $delivery = match ($notification['status']) {
                                'SENT' => ['Đã gửi', 'text-emerald-700'],
                                'SKIPPED' => ['Chưa cấu hình bot', 'text-gray-500'],
                                'FAILED' => ['Gửi lỗi, đang thử lại', 'text-red-700'],
                                default => ['Đang gửi', 'text-amber-700']
                            };
                        @endphp
                        <span class="{{ $delivery[1] }}">({{ $delivery[0] }})</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection

@php use App\Enums\TicketStatus; @endphp
@extends('layouts.app')
@section('title', 'Tổng quan')
@section('content')
    @php
        $unavailable = 'Không lấy được dữ liệu, dịch vụ đang không phản hồi.';
        $card = 'bg-white rounded-lg shadow p-4 min-w-0';
    @endphp
    <h1 class="text-xl font-semibold mb-4">Tổng quan</h1>

    <section class="{{ $card }} mb-4">
        <h2 class="font-medium mb-3">Phiếu tiếp nhận <span class="text-xs text-gray-500">(Repair)</span></h2>
        @if ($stats === null)
            <p class="text-sm text-gray-500">{{ $unavailable }}</p>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
                <div class="rounded bg-gray-50 p-3"><div class="text-2xl font-semibold">{{ $stats['total'] }}</div><div class="text-xs text-gray-500">Tổng số phiếu</div></div>
                <div class="rounded bg-gray-50 p-3"><div class="text-2xl font-semibold">{{ $stats['created_today'] }}</div><div class="text-xs text-gray-500">Tạo hôm nay</div></div>
                <div class="rounded bg-gray-50 p-3"><div class="text-2xl font-semibold">{{ $stats['in_warranty'] }}</div><div class="text-xs text-gray-500">Trong bảo hành</div></div>
                <div class="rounded bg-gray-50 p-3"><div class="text-2xl font-semibold">{{ $stats['out_of_warranty'] }}</div><div class="text-xs text-gray-500">Ngoài bảo hành</div></div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                @foreach (TicketStatus::cases() as $case)
                    <a href="{{ route('tickets.index', ['status' => $case->value]) }}" class="flex items-center justify-between gap-2 min-h-11 px-3 rounded border border-gray-200 hover:bg-gray-50">
                        <span class="px-2 py-1 rounded text-xs {{ $case->badge() }}">{{ $case->label() }}</span>
                        <span class="font-medium">{{ $stats['by_status'][$case->value] ?? 0 }}</span>
                    </a>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <section class="{{ $card }}">
            <h2 class="font-medium mb-3">Thiết bị bảo hành <span class="text-xs text-gray-500">(Warranty)</span></h2>
            @if ($warranty === null)
                <p class="text-sm text-gray-500">{{ $unavailable }}</p>
            @else
                <div class="text-2xl font-semibold">{{ $warranty['valid'] }}<span class="text-base font-normal text-gray-500"> / {{ $warranty['total'] }}</span></div>
                <p class="text-xs text-gray-500">thiết bị còn hạn bảo hành</p>
            @endif
        </section>

        <section class="{{ $card }}">
            <h2 class="font-medium mb-3">Linh kiện sắp hết <span class="text-xs text-gray-500">(Inventory)</span></h2>
            @if ($lowStock === null)
                <p class="text-sm text-gray-500">{{ $unavailable }}</p>
            @elseif ($lowStock === [])
                <p class="text-sm text-gray-500">Không có linh kiện nào sắp hết.</p>
            @else
                <ul class="divide-y divide-gray-100 text-sm">
                    @foreach ($lowStock as $part)
                        <li class="flex items-center justify-between gap-2 py-2 min-w-0">
                            <a href="{{ route('inventory.movements', $part['id']) }}" class="text-indigo-700 hover:underline break-words min-w-0">{{ $part['name'] }}</a>
                            <span class="shrink-0 {{ $part['available'] === 0 ? 'text-red-600' : 'text-amber-700' }} font-medium">{{ $part['available'] === 0 ? 'Hết hàng' : 'Còn '.$part['available'] }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="{{ $card }}">
            <h2 class="font-medium mb-3">Linh kiện dùng nhiều nhất <span class="text-xs text-gray-500">(Repair + Inventory)</span></h2>
            @if ($topParts === null)
                <p class="text-sm text-gray-500">{{ $unavailable }}</p>
            @elseif ($topParts === [])
                <p class="text-sm text-gray-500">Chưa có linh kiện nào được dùng.</p>
            @else
                <ol class="divide-y divide-gray-100 text-sm">
                    @foreach ($topParts as $row)
                        <li class="flex items-center justify-between gap-2 py-2 min-w-0">
                            <span class="break-words min-w-0">{{ $row['name'] }}</span>
                            <span class="shrink-0 font-medium">{{ $row['qty'] }}</span>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection

@php use App\Enums\StockMovementType; @endphp
@extends('layouts.app')
@section('title', 'Lịch sử xuất nhập kho')
@section('content')
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <h1 class="text-xl font-semibold break-words min-w-0">Lịch sử xuất nhập: {{ $part['name'] }}</h1>
        <a href="{{ route('inventory.index') }}" class="ml-auto inline-flex items-center min-h-11 px-4 rounded border border-gray-300 hover:bg-gray-100">Về kho</a>
    </div>
    <p class="mb-3 text-sm text-gray-600">Hiện còn {{ $part['available'] }} (cảnh báo khi còn từ {{ $part['low_stock_threshold'] ?? 0 }} trở xuống). Hiển thị các biến động gần nhất.</p>
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 text-left">
                <tr>
                    <th class="px-3 py-2">Thời gian</th>
                    <th class="px-3 py-2">Loại</th>
                    <th class="px-3 py-2 text-right">Số lượng</th>
                    <th class="px-3 py-2 text-right">Tồn sau</th>
                    <th class="px-3 py-2">Phiếu</th>
                    <th class="px-3 py-2">Người thao tác</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movements as $movement)
                    @php
                        $type = StockMovementType::tryFrom((string) $movement['type']);
                        $direction = $type?->direction() ?? 0;
                    @endphp
                    <tr class="border-t border-gray-100">
                        <td class="px-3 py-2 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($movement['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</td>
                        <td class="px-3 py-2">{{ $type?->label() ?? $movement['type'] }}</td>
                        <td class="px-3 py-2 text-right font-medium {{ $direction > 0 ? 'text-emerald-700' : ($direction < 0 ? 'text-red-700' : 'text-gray-600') }}">{{ $direction > 0 ? '+' : ($direction < 0 ? '−' : '') }}{{ $movement['quantity'] }}</td>
                        <td class="px-3 py-2 text-right">{{ $movement['balance_after'] }}</td>
                        <td class="px-3 py-2">
                            @if (preg_match('/^T(\d+)$/', (string) $movement['ref'], $matches))
                                <a href="{{ route('tickets.show', $matches[1]) }}" class="inline-flex items-center min-h-11 text-indigo-700 hover:underline">#{{ $matches[1] }}</a>
                            @else
                                {{ $movement['note'] ?? '—' }}
                            @endif
                        </td>
                        <td class="px-3 py-2 break-words max-w-48">{{ $movement['actor'] ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">Chưa có biến động nào.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection

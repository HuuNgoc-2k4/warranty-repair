{{-- Nội dung drawer lịch sử xuất nhập, được tải bằng fetch từ trang kho --}}
@php use App\Enums\PartType; use App\Enums\StockMovementType; @endphp
@if ($error ?? null)
    <p class="p-4 text-sm text-red-700 break-words">{{ $error }}</p>
@else
    @php
        $available = (int) $part['available'];
        $isLow = !empty($part['is_low_stock']);
        $typeLabel = PartType::tryFrom((string) ($part['type'] ?? ''))?->label();
        [$statusClass, $statusLabel] = $available === 0 ? ['bg-red-100 text-red-800', 'Hết hàng'] : ($isLow ? ['bg-amber-100 text-amber-800', 'Sắp hết'] : ['bg-emerald-100 text-emerald-800', 'Đủ hàng']);
    @endphp
    <div class="p-4 border-b border-slate-100 bg-slate-50">
        <div class="flex items-center gap-3">
            <img src="{{ PartType::imageUrl($part) }}" alt="" class="size-14 shrink-0 rounded-lg object-cover bg-slate-100">
            <div class="min-w-0">
                <p class="font-semibold break-words">{{ $part['name'] }}</p>
                <p class="text-xs text-slate-500 break-words">{{ $part['brand'] ?? '' }}@if ($typeLabel) · {{ $typeLabel }}@endif · {{ number_format($part['price'] ?? 0, 0, ',', '.') }} ₫</p>
            </div>
        </div>
        <div class="mt-4 flex items-end gap-3">
            <div class="flex-1 min-w-0">
                <p class="text-xs text-slate-500">Còn trong kho</p>
                <p class="flex items-center gap-2 flex-wrap"><span class="text-3xl font-semibold leading-tight">{{ $available }}</span><span class="badge {{ $statusClass }}">{{ $statusLabel }}</span></p>
                <p class="text-xs text-slate-500">Báo sắp hết khi còn từ {{ $part['low_stock_threshold'] ?? 0 }} trở xuống</p>
            </div>
            @can('inventory.manage')
                <button type="button" data-stock-in data-id="{{ $part['id'] }}" data-name="{{ $part['name'] }}" data-available="{{ $available }}" class="btn btn-primary shrink-0">@include('layouts.partials.icon', ['name' => 'plus', 'class' => 'size-4']) Nhập thêm</button>
            @endcan
        </div>
    </div>
    <h3 class="px-4 pt-4 pb-1 text-xs font-medium uppercase tracking-wide text-slate-500">Lịch sử gần đây</h3>
    <ul class="divide-y divide-slate-100">
        @forelse ($movements as $movement)
            @php
                $type = StockMovementType::tryFrom((string) $movement['type']);
                $direction = $type?->direction() ?? 0;
                $tone = $direction > 0 ? 'bg-emerald-50 text-emerald-600' : ($direction < 0 ? 'bg-red-50 text-red-600' : 'bg-slate-100 text-slate-500');
            @endphp
            <li class="px-4 py-3 text-sm flex gap-3 items-center">
                <span class="size-9 shrink-0 rounded-full grid place-items-center {{ $tone }}" aria-hidden="true">
                    @if ($direction > 0)
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 19V5M5 12l7-7 7 7"/></svg>
                    @elseif ($direction < 0)
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 5v14M5 12l7 7 7-7"/></svg>
                    @else
                        @include('layouts.partials.icon', ['name' => 'check', 'class' => 'size-4'])
                    @endif
                </span>
                <div class="flex-1 min-w-0">
                    <p class="font-medium break-words">{{ $type?->label() ?? $movement['type'] }}
                        @if (preg_match('/^T(\d+)$/', (string) $movement['ref'], $matches))
                            <a href="{{ route('tickets.show', $matches[1]) }}" class="text-indigo-700 font-normal">#{{ $matches[1] }}</a>
                        @endif
                    </p>
                    @if (!empty($movement['note']))
                        <p class="text-xs text-slate-600 break-words">{{ $movement['note'] }}</p>
                    @endif
                    <p class="text-xs text-slate-500 break-words">{{ \Illuminate\Support\Carbon::parse($movement['created_at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}@if (!empty($movement['actor'])) · {{ $movement['actor'] }}@endif</p>
                </div>
                <div class="text-right shrink-0">
                    <p class="font-semibold {{ $direction > 0 ? 'text-emerald-700' : ($direction < 0 ? 'text-red-700' : 'text-slate-600') }}">{{ $direction > 0 ? '+' : ($direction < 0 ? '−' : '') }}{{ $movement['quantity'] }}</p>
                    <p class="text-xs text-slate-500">còn {{ $movement['balance_after'] }}</p>
                </div>
            </li>
        @empty
            <li class="px-4 py-10 text-center text-sm text-slate-500">Chưa có biến động nào.</li>
        @endforelse
    </ul>
@endif

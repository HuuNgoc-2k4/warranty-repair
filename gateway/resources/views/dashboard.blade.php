@php use App\Enums\TicketStatus; @endphp
@extends('layouts.app')
@section('title', 'Tổng quan')
@section('content')
    @php
        $unavailable = 'Không lấy được dữ liệu.';
        $byStatus = $stats['by_status'] ?? [];
        $statusTotal = array_sum($byStatus);
        // Donut: chu vi vòng tròn bán kính 15.9155 đúng bằng 100 nên độ dài cung bằng phần trăm
        $offset = 0;
        $warrantyPercent = !empty($warranty['total']) ? round($warranty['valid'] / $warranty['total'] * 100) : 0;
        $topMax = max(1, collect($topParts ?? [])->max('qty') ?? 1);
        $tiles = $stats === null ? [] : [
            ['Tổng số phiếu bảo hành', $stats['total'], 'tickets', 'bg-indigo-50 text-indigo-600'],
            ['Tạo hôm nay', $stats['created_today'], 'calendar', 'bg-sky-50 text-sky-600'],
            ['Trong bảo hành', $stats['in_warranty'], 'shield', 'bg-emerald-50 text-emerald-600'],
            ['Ngoài bảo hành', $stats['out_of_warranty'], 'cash', 'bg-amber-50 text-amber-600']
        ];
    @endphp
    <h1 class="text-xl font-semibold mb-3">Tổng quan</h1>

    @if ($stats === null)
        <p class="card p-4 mb-4 text-sm text-slate-500">{{ $unavailable }}</p>
    @else
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mb-4">
            @foreach ($tiles as [$label, $value, $icon, $tone])
                <div class="card p-3 flex items-center gap-3 min-w-0">
                    <span class="size-10 shrink-0 rounded-full grid place-items-center {{ $tone }}">@include('layouts.partials.icon', ['name' => $icon])</span>
                    <div class="min-w-0">
                        <div class="text-2xl font-semibold leading-tight">{{ $value }}</div>
                        <div class="text-xs text-slate-500">{{ $label }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="grid lg:grid-cols-3 gap-4 mb-4">
        <section class="card p-4 lg:col-span-2 min-w-0">
            <h2 class="font-semibold mb-3">Phiếu bảo hành theo trạng thái</h2>
            @if ($stats === null)
                <p class="text-sm text-slate-500">{{ $unavailable }}</p>
            @elseif ($statusTotal === 0)
                <p class="text-sm text-slate-500">Chưa có phiếu bảo hành nào.</p>
            @else
                <div class="flex flex-col sm:flex-row items-center gap-5">
                    <div class="relative size-40 shrink-0">
                        <svg viewBox="0 0 36 36" class="size-full -rotate-90" role="img" aria-label="Biểu đồ phiếu bảo hành theo trạng thái">
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="4"/>
                            @foreach (TicketStatus::cases() as $case)
                                @php
                                    $share = ($byStatus[$case->value] ?? 0) / $statusTotal * 100;
                                    $dashOffset = -$offset;
                                    $offset += $share;
                                @endphp
                                @if ($share > 0)
                                    <circle cx="18" cy="18" r="15.9155" fill="none" stroke="{{ $case->color() }}" stroke-width="4" stroke-dasharray="{{ round($share, 3) }} {{ round(100 - $share, 3) }}" stroke-dashoffset="{{ round($dashOffset, 3) }}"/>
                                @endif
                            @endforeach
                        </svg>
                        <div class="absolute inset-0 grid place-items-center text-center">
                            <div><div class="text-2xl font-semibold leading-none">{{ $statusTotal }}</div><div class="text-xs text-slate-500 mt-1">phiếu</div></div>
                        </div>
                    </div>
                    <ul class="grid grid-cols-1 min-[420px]:grid-cols-2 gap-x-6 flex-1 w-full text-sm">
                        @foreach (TicketStatus::cases() as $case)
                            @php $count = $byStatus[$case->value] ?? 0; @endphp
                            <li>
                                <a href="{{ route('tickets.index', ['status' => $case->value]) }}" class="flex items-center gap-2 min-h-11 {{ $count === 0 ? 'text-slate-400' : '' }}">
                                    <span class="size-2.5 rounded-full shrink-0" style="background: {{ $case->color() }}"></span>
                                    <span class="flex-1 min-w-0 break-words">{{ $case->label() }}</span>
                                    <span class="font-semibold">{{ $count }}</span>
                                    <span class="w-10 text-right text-xs text-slate-400">{{ round($count / $statusTotal * 100) }}%</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </section>

        <section class="card p-4 min-w-0">
            <h2 class="font-semibold mb-3">Bảo hành</h2>
            @if ($warranty === null)
                <p class="text-sm text-slate-500">{{ $unavailable }}</p>
            @else
                <div class="flex items-center gap-4">
                    <div class="relative size-24 shrink-0">
                        <svg viewBox="0 0 36 36" class="size-full -rotate-90" role="img" aria-label="Tỷ lệ thiết bị còn bảo hành">
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#f1f5f9" stroke-width="4"/>
                            <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#10b981" stroke-width="4" stroke-linecap="round" stroke-dasharray="{{ $warrantyPercent }} {{ 100 - $warrantyPercent }}"/>
                        </svg>
                        <div class="absolute inset-0 grid place-items-center text-lg font-semibold">{{ $warrantyPercent }}%</div>
                    </div>
                    <div class="min-w-0">
                        <div class="text-2xl font-semibold">{{ $warranty['valid'] }}<span class="text-base font-normal text-slate-500"> / {{ $warranty['total'] }}</span></div>
                        <p class="text-xs text-slate-500">thiết bị còn hạn bảo hành</p>
                    </div>
                </div>
            @endif
        </section>
    </div>

    <div class="grid md:grid-cols-2 gap-4">
        <section class="card p-4 min-w-0">
            <h2 class="font-semibold mb-2">Sắp hết hàng</h2>
            @if ($lowStock === null)
                <p class="text-sm text-slate-500">{{ $unavailable }}</p>
            @elseif ($lowStock === [])
                <p class="text-sm text-slate-500">Kho vẫn đủ.</p>
            @else
                <ul class="divide-y divide-slate-100 text-sm">
                    @foreach ($lowStock as $part)
                        @php
                            $threshold = max(1, (int) ($part['low_stock_threshold'] ?? 5));
                            $fill = min(100, round($part['available'] / $threshold * 100));
                        @endphp
                        <li>
                            <a href="{{ route('inventory.index', ['part' => $part['id']]) }}" class="block py-2.5 min-h-11">
                                <span class="flex items-center justify-between gap-2">
                                    <span class="break-words min-w-0">{{ $part['name'] }}</span>
                                    <span class="shrink-0 font-medium {{ $part['available'] === 0 ? 'text-red-600' : 'text-amber-700' }}">{{ $part['available'] === 0 ? 'Hết hàng' : 'Còn '.$part['available'] }}</span>
                                </span>
                                <span class="mt-1.5 block h-1.5 rounded-full bg-slate-100 overflow-hidden"><span class="block h-full rounded-full {{ $part['available'] === 0 ? 'bg-red-500' : 'bg-amber-500' }}" style="width: {{ max($fill, 3) }}%"></span></span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

        <section class="card p-4 min-w-0">
            <h2 class="font-semibold mb-2">Linh kiện dùng nhiều nhất</h2>
            @if ($topParts === null)
                <p class="text-sm text-slate-500">{{ $unavailable }}</p>
            @elseif ($topParts === [])
                <p class="text-sm text-slate-500">Chưa có dữ liệu.</p>
            @else
                <ol class="space-y-3 text-sm">
                    @foreach ($topParts as $row)
                        <li class="min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="break-words min-w-0">{{ $row['name'] }}</span>
                                <span class="shrink-0 font-medium">{{ $row['qty'] }}</span>
                            </div>
                            <div class="mt-1 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full bg-indigo-500" style="width: {{ round($row['qty'] / $topMax * 100) }}%"></div></div>
                        </li>
                    @endforeach
                </ol>
            @endif
        </section>
    </div>
@endsection

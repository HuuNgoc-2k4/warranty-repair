@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@section('title', 'Kho linh kiện')
@section('content')
    <div class="flex flex-wrap items-center gap-2 mb-4">
        <h1 class="text-xl font-semibold">Tồn kho linh kiện</h1>
        @can('inventory.manage')
            <a href="{{ route('inventory.create') }}" class="ml-auto inline-flex items-center min-h-11 px-4 rounded bg-indigo-600 text-white hover:bg-indigo-700">Thêm linh kiện</a>
        @endcan
    </div>
    <div class="grid grid-cols-1 min-[480px]:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4">
        @forelse ($parts as $part)
            <div class="bg-white rounded-lg shadow overflow-hidden flex flex-col min-w-0">
                <img src="{{ PartType::imageUrl($part) }}" alt="{{ $part['name'] }}" loading="lazy" class="w-full max-w-full aspect-square object-cover bg-gray-100">
                <div class="p-3 flex flex-col gap-1 flex-1 min-w-0">
                    <div class="flex items-start justify-between gap-2">
                        <h2 class="font-medium break-words min-w-0">{{ $part['name'] }}</h2>
                        <span class="text-xs text-gray-500 shrink-0">#{{ $part['id'] }}</span>
                    </div>
                    <p class="text-sm text-gray-600 break-words">{{ $part['brand'] ?? '—' }}@if ($typeLabel = PartType::tryFrom((string) ($part['type'] ?? ''))?->label()) · {{ $typeLabel }}@endif</p>
                    @if (!empty($part['description']))
                        <p class="text-xs text-gray-500 break-words">{{ $part['description'] }}</p>
                    @endif
                    <div class="mt-auto pt-2 flex items-center justify-between gap-2">
                        <span class="font-semibold">{{ number_format($part['price'] ?? 0, 0, ',', '.') }} ₫</span>
                        @if ($part['available'] === 0)
                            <span class="text-sm text-red-600 font-medium">Hết hàng</span>
                        @elseif (!empty($part['is_low_stock']))
                            <span class="text-sm text-amber-700 font-medium">Sắp hết · còn {{ $part['available'] }}</span>
                        @else
                            <span class="text-sm text-gray-600">Còn {{ $part['available'] }}</span>
                        @endif
                    </div>
                    <a href="{{ route('inventory.movements', $part['id']) }}" class="mt-2 inline-flex items-center justify-center min-h-11 rounded border border-gray-300 hover:bg-gray-100 text-sm">Lịch sử xuất nhập</a>
                    @can('inventory.manage')
                        <div class="flex gap-2 pt-2">
                            <a href="{{ route('inventory.edit', $part['id']) }}" class="flex-1 inline-flex items-center justify-center min-h-11 rounded border border-gray-300 hover:bg-gray-100 text-sm">Sửa</a>
                            <form method="POST" action="{{ route('inventory.destroy', $part['id']) }}" class="flex-1" onsubmit="return confirm('Xoá linh kiện {{ e($part['name']) }} khỏi danh mục? Các phiếu đang dùng linh kiện này không bị ảnh hưởng.')">
                                @csrf
                                @method('DELETE')
                                <button class="w-full min-h-11 rounded border border-red-300 text-red-700 hover:bg-red-50 text-sm">Xoá</button>
                            </form>
                        </div>
                    @endcan
                </div>
            </div>
        @empty
            <p class="col-span-full text-center text-gray-500 py-6">Không có dữ liệu.</p>
        @endforelse
    </div>
@endsection

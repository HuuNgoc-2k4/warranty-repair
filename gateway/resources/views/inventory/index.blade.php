@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@section('title', 'Kho linh kiện')
@section('content')
    <div class="page-head">
        <div class="min-w-0">
            <h1 class="page-title">Kho linh kiện</h1>
            <p class="page-sub">Kiểm tra số lượng còn lại trước khi tiếp nhận thiết bị.</p>
        </div>
        @can('inventory.manage')
            <a class="btn btn-primary" href="{{ route('inventory.create') }}">Thêm linh kiện</a>
        @endcan
    </div>

    {{-- Form lọc: catalog.js lấy lại #catalog-results qua fetch, nên giữ nguyên id và tên field --}}
    <form class="panel p-0 sm:p-0" method="get" action="{{ route('inventory.index') }}" id="catalog-filter">
        <div class="flex flex-wrap items-end gap-4 p-5">
            <label class="min-w-0 flex-1 sm:max-w-xs"><span class="label">Tìm linh kiện</span>
                <input type="search" name="q" class="input" value="{{ $query }}" placeholder="Mã hoặc tên linh kiện">
            </label>
            <label class="min-w-0 w-full sm:w-auto"><span class="label">Tình trạng kho</span>
                <select name="stock" class="input"><option value="">Tất cả linh kiện</option><option value="available" @selected($stock === 'available')>Còn hàng</option><option value="empty" @selected($stock === 'empty')>Hết hàng</option></select>
            </label>
            <button type="submit" class="btn">Tìm</button>
        </div>
        <input type="hidden" name="category" value="{{ $category }}">
        <div class="flex gap-1 overflow-x-auto border-t border-line bg-ink/40 p-2" role="group" aria-label="Lọc theo loại linh kiện">
            @foreach (['' => [], ...PartType::QUICK_FILTERS] as $label => $types)
                <button type="submit" name="category" value="{{ $label }}" aria-pressed="{{ $category === $label ? 'true' : 'false' }}"
                        class="min-h-[44px] flex-none rounded-lg px-4 text-sm font-semibold text-neutral-300 transition hover:text-white aria-pressed:bg-raised aria-pressed:text-white">{{ $label ?: 'Tất cả' }}</button>
            @endforeach
        </div>
    </form>

    <section id="catalog-results" aria-label="Sản phẩm" class="mt-6">
        <div class="mb-4 flex flex-wrap items-center gap-4 text-sm text-neutral-300">
            <p role="status">{{ number_format($products->total(), 0, ',', '.') }} sản phẩm</p>
            @if ($query !== '' || $stock || $category)<a class="link min-h-0" href="{{ route('inventory.index') }}">Xóa bộ lọc</a>@endif
        </div>
        <div class="grid grid-cols-2 gap-3 sm:gap-4 md:grid-cols-3 lg:grid-cols-4">
            @foreach ($products as $part)
                <article class="panel flex min-w-0 flex-col p-3 sm:p-4">
                    <img src="{{ PartType::imageUrl($part) }}" alt="" width="200" height="160" loading="lazy" class="mb-3 aspect-[5/4] w-full max-w-full rounded-lg bg-ink object-contain">
                    <small class="break-words font-mono text-xs text-neutral-400">{{ $part['brand'] ?? PartType::tryFrom($part['type'] ?? '')?->label() }} · #{{ $part['id'] }}</small>
                    <h2 class="mb-2 mt-1 break-words text-base font-bold leading-snug">{{ $part['name'] }}</h2>
                    <strong class="mt-auto text-lg font-semibold text-white">{{ !empty($part['kcc_id']) && !$part['price'] ? 'Liên hệ' : number_format($part['price'] ?? 0, 0, ',', '.').' ₫' }}</strong>
                    <span class="text-sm font-semibold {{ $part['available'] > 0 ? 'text-emerald-400' : 'text-red-300' }}">{{ $part['available'] > 0 ? 'Còn hàng · '.$part['available'] : 'Hết hàng' }}</span>
                    @if (!empty($part['description']))<details class="text-sm text-neutral-300"><summary class="min-h-[44px] cursor-pointer py-2">Mô tả</summary><p class="break-words pb-2">{{ $part['description'] }}</p></details>@endif
                    @can('inventory.manage')
                        <div class="mt-3 flex flex-wrap gap-2">
                            <a class="btn flex-1" href="{{ route('inventory.edit', $part['id']) }}">Sửa</a>
                            <form method="POST" class="flex-1" action="{{ route('inventory.destroy', $part['id']) }}" onsubmit="return confirm('Xoá linh kiện này khỏi danh mục? Các phiếu đang dùng linh kiện này không bị ảnh hưởng.')">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-danger w-full">Xoá</button>
                            </form>
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>
        @if ($products->isEmpty())<p class="empty">{{ session('error') ? 'Chưa tải được tồn kho.' : 'Không có sản phẩm phù hợp.' }}</p>@endif
        @if ($products->hasPages())
            <nav class="mt-6 flex flex-wrap items-center justify-center gap-4 text-sm text-neutral-300" aria-label="Trang sản phẩm">
                @if (!$products->onFirstPage())<a class="btn" href="{{ $products->previousPageUrl() }}">Trang trước</a>@endif
                <span>Trang {{ $products->currentPage() }} / {{ $products->lastPage() }}</span>
                @if ($products->hasMorePages())<a class="btn" href="{{ $products->nextPageUrl() }}">Trang sau</a>@endif
            </nav>
        @endif
    </section>
@endsection
@push('scripts')
<script src="{{ asset('antam/catalog.js') }}" defer></script>
@endpush

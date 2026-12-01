@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@section('title', 'Kho linh kiện')
@section('content')
    <section class="ticket-hero"><div><h1>Kho linh kiện</h1><p>Kiểm tra số lượng còn lại trước khi tiếp nhận thiết bị.</p></div>
        @can('inventory.manage')
            <a class="btn primary" href="{{ route('inventory.create') }}">Thêm linh kiện</a>
        @endcan
    </section>
    <form class="catalog-tools" method="get" action="{{ route('inventory.index') }}" id="catalog-filter">
        <div class="list-tools">
            <label class="search-box">Tìm linh kiện
                <input type="search" name="q" value="{{ $query }}" placeholder="Mã hoặc tên linh kiện">
            </label>
            <label>Tình trạng kho
                <select name="stock"><option value="">Tất cả linh kiện</option><option value="available" @selected($stock === 'available')>Còn hàng</option><option value="empty" @selected($stock === 'empty')>Hết hàng</option></select>
            </label>
            <button type="submit">Tìm</button>
        </div>
        <input type="hidden" name="category" value="{{ $category }}">
        <div class="category-strip" role="group" aria-label="Lọc theo loại linh kiện">
            @foreach (['' => [], ...PartType::QUICK_FILTERS] as $label => $types)
                <button type="submit" name="category" value="{{ $label }}" aria-pressed="{{ $category === $label ? 'true' : 'false' }}">{{ $label ?: 'Tất cả' }}</button>
            @endforeach
        </div>
    </form>
    <section id="catalog-results" aria-label="Sản phẩm">
        <div class="catalog-summary"><p role="status">{{ number_format($products->total(), 0, ',', '.') }} sản phẩm</p>
            @if ($query !== '' || $stock || $category)<a href="{{ route('inventory.index') }}">Xóa bộ lọc</a>@endif
        </div>
        <div class="product-grid">
            @foreach ($products as $part)
                <article class="product-card">
                    <img src="{{ PartType::imageUrl($part) }}" alt="" width="200" height="160" loading="lazy">
                    <small>{{ $part['brand'] ?? PartType::tryFrom($part['type'] ?? '')?->label() }} · #{{ $part['id'] }}</small>
                    <h2>{{ $part['name'] }}</h2>
                    <strong class="product-price">{{ !empty($part['kcc_id']) && !$part['price'] ? 'Liên hệ' : number_format($part['price'] ?? 0, 0, ',', '.').' ₫' }}</strong>
                    <span class="product-stock {{ $part['available'] > 0 ? '' : 'depleted' }}">{{ $part['available'] > 0 ? 'Còn hàng · '.$part['available'] : 'Hết hàng' }}</span>
                    @if (!empty($part['description']))<details><summary>Mô tả</summary><p>{{ $part['description'] }}</p></details>@endif
                    @can('inventory.manage')
                        <div class="actions">
                            <a class="btn" href="{{ route('inventory.edit', $part['id']) }}">Sửa</a>
                            <form method="POST" action="{{ route('inventory.destroy', $part['id']) }}" onsubmit="return confirm('Xoá linh kiện này khỏi danh mục? Các phiếu đang dùng linh kiện này không bị ảnh hưởng.')">
                                @csrf
                                @method('DELETE')
                                <button class="danger">Xoá</button>
                            </form>
                        </div>
                    @endcan
                </article>
            @endforeach
        </div>
        @if ($products->isEmpty())<p class="empty">{{ session('error') ? 'Chưa tải được tồn kho.' : 'Không có sản phẩm phù hợp.' }}</p>@endif
        @if ($products->hasPages())
            <nav class="catalog-pages" aria-label="Trang sản phẩm">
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

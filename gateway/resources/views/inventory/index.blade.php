@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@section('title', 'Kho linh kiện')
@section('content')
    <section class="ticket-hero"><div><h1>Kho linh kiện</h1><p>Kiểm tra số lượng còn lại trước khi tiếp nhận thiết bị.</p></div>
        @can('inventory.manage')
            <a class="btn primary" href="{{ route('inventory.create') }}">Thêm linh kiện</a>
        @endcan
    </section>
    <section class="panel listing" data-list>
        <div class="list-head"><h2>Tồn kho linh kiện</h2></div>
        <div class="list-tools" data-search-box hidden>
            @include('partials.search', ['label' => 'Tìm linh kiện', 'hint' => 'Mã hoặc tên linh kiện'])
            <label>Tình trạng kho
                <select data-stock-filter><option value="">Tất cả linh kiện</option><option value="available">Còn hàng</option><option value="empty">Hết hàng</option></select>
            </label>
        </div>
        <div class="table-scroll"><table>
            <thead><tr><th>Mã</th><th>Linh kiện</th><th class="numeric">Giá</th><th>Tình trạng</th><th class="numeric">Còn lại</th>@can('inventory.manage')<th>Thao tác</th>@endcan</tr></thead>
            <tbody>
            @forelse ($parts as $part)
                @php $available = $part['available'] > 0; @endphp
                <tr data-row data-stock="{{ $available ? 'available' : 'empty' }}">
                    <td>#{{ $part['id'] }}</td><td>
                        <img src="{{ PartType::imageUrl($part) }}" alt="" width="56" height="56" loading="lazy" style="object-fit:contain">
                        <strong>{{ $part['name'] }}</strong>
                        <div>{{ $part['brand'] ?? '—' }} @if ($typeLabel = PartType::tryFrom((string) ($part['type'] ?? ''))?->label()) · {{ $typeLabel }} @endif</div>
                        @if (!empty($part['description']))<small>{{ $part['description'] }}</small>@endif
                    </td>
                    <td class="numeric">{{ number_format($part['price'] ?? 0, 0, ',', '.') }} ₫</td>
                    <td><span class="badge {{ $available ? 'success' : 'error' }}">{{ $available ? 'Còn hàng' : 'Hết hàng' }}</span></td>
                    <td class="numeric">{{ $part['available'] }}</td>
                    @can('inventory.manage')
                        <td><div class="actions">
                            <a class="btn" href="{{ route('inventory.edit', $part['id']) }}">Sửa</a>
                            <form method="POST" action="{{ route('inventory.destroy', $part['id']) }}" onsubmit="return confirm('Xoá linh kiện này khỏi danh mục? Các phiếu đang dùng linh kiện này không bị ảnh hưởng.')">
                                @csrf
                                @method('DELETE')
                                <button class="danger">Xoá</button>
                            </form>
                        </div></td>
                    @endcan
                </tr>
            @empty
                <tr><td colspan="{{ auth()->user()->can('inventory.manage') ? 6 : 5 }}">{{ session('error') ? 'Chưa tải được tồn kho.' : 'Kho chưa có linh kiện.' }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @include('partials.search-status')
    </section>
@endsection

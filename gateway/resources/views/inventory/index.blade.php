@extends('layouts.app')
@section('title', 'Kho linh kiện')
@section('content')
    <section class="ticket-hero"><div><h1>Kho linh kiện</h1><p>Kiểm tra số lượng còn lại trước khi tiếp nhận thiết bị.</p></div></section>
    <section class="panel listing" data-list>
        <div class="list-head"><h2>Tồn kho linh kiện</h2></div>
        <div class="list-tools" data-search-box hidden>
            @include('partials.search', ['label' => 'Tìm linh kiện', 'hint' => 'Mã hoặc tên linh kiện'])
            <label>Tình trạng kho
                <select data-stock-filter><option value="">Tất cả linh kiện</option><option value="available">Còn hàng</option><option value="empty">Hết hàng</option></select>
            </label>
        </div>
        <div class="table-scroll"><table>
            <thead><tr><th>Mã</th><th>Linh kiện</th><th>Tình trạng</th><th class="numeric">Còn lại</th></tr></thead>
            <tbody>
            @forelse ($parts as $part)
                @php $available = $part['available'] > 0; @endphp
                <tr data-row data-stock="{{ $available ? 'available' : 'empty' }}">
                    <td>#{{ $part['id'] }}</td><td>{{ $part['name'] }}</td>
                    <td><span class="badge {{ $available ? 'success' : 'error' }}">{{ $available ? 'Còn hàng' : 'Hết hàng' }}</span></td>
                    <td class="numeric">{{ $part['available'] }}</td>
                </tr>
            @empty
                <tr><td colspan="4">{{ session('error') ? 'Chưa tải được tồn kho.' : 'Kho chưa có linh kiện.' }}</td></tr>
            @endforelse
            </tbody>
        </table></div>
        @include('partials.search-status')
    </section>
@endsection

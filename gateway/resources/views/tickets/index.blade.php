@php use App\Enums\TicketStatus; @endphp
@extends('layouts.app')
@section('title', 'Danh sách phiếu')
@section('content')
    <div class="page-head">
        <div class="min-w-0">
            <h1 class="page-title">Phiếu tiếp nhận</h1>
            <p class="page-sub">Theo dõi thiết bị từ lúc tiếp nhận đến khi bàn giao.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            @can('tickets.reconcile')
                <form method="POST" action="{{ route('tickets.reconcile') }}">
                    @csrf
                    <button class="btn" title="Tra lại Inventory cho các phiếu đang xử lý">Đối soát phiếu chờ</button>
                </form>
            @endcan
            @can('tickets.create')
                <a href="{{ route('tickets.create') }}" class="btn btn-primary"><span aria-hidden="true">＋</span> Tạo phiếu</a>
            @endcan
        </div>
    </div>

    <section class="panel p-0 sm:p-0" data-list>
        <div class="flex flex-wrap items-end gap-4 p-5">
            <h2 class="panel-title mr-auto">Danh sách phiếu</h2>
            @include('partials.search', ['label' => 'Tìm phiếu', 'hint' => 'Mã phiếu, số sê-ri, khách hàng'])
            <form method="GET" class="min-w-0 w-full sm:w-auto">
                <label class="label" for="status">Trạng thái</label>
                <select id="status" name="status" class="input" onchange="this.form.submit()">
                    <option value="">Tất cả trạng thái</option>
                    @foreach (TicketStatus::cases() as $case)
                        <option value="{{ $case->value }}" @selected($status === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </form>
        </div>

        @if (count($tickets))
            <div class="table-wrap">
                <table class="data-table">
                    <thead>
                    <tr>
                        <th>Mã phiếu</th>
                        <th>Số sê-ri</th>
                        <th>Khách hàng</th>
                        <th>Bảo hành</th>
                        <th>Trạng thái</th>
                    </tr>
                    </thead>
                    <tbody>
                    @foreach ($tickets as $ticket)
                        @php $state = TicketStatus::tryFrom($ticket['status']); @endphp
                        <tr data-row>
                            <td><a href="{{ route('tickets.show', $ticket['id']) }}">#{{ $ticket['id'] }}</a></td>
                            <td class="font-mono">{{ $ticket['serial'] }}</td>
                            <td>{{ $ticket['customer'] }}</td>
                            <td>{{ $ticket['in_warranty'] ? 'Còn' : 'Hết' }}</td>
                            <td><span class="badge {{ $state?->badge() ?? 'badge-muted' }}">{{ $state?->label() ?? $ticket['status'] }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        @endif
        @include('partials.search-status')
        @if (empty($tickets))
            <div class="empty">
                <svg class="mx-auto mb-3 h-14 w-14 text-fire" aria-hidden="true" viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><rect x="11" y="9" width="26" height="33" rx="5"/><rect x="18" y="6" width="12" height="7" rx="3"/><path d="M18 22h12m-12 7h8"/></svg>
                @if(session('error'))<h3>Chưa tải được danh sách phiếu</h3><a class="link" href="{{ request()->fullUrl() }}">Thử tải lại</a>
                @elseif($status)<h3>Không có phiếu ở trạng thái này</h3><a class="link" href="{{ route('tickets.index') }}">Xem tất cả phiếu</a>
                @else<h3>Chưa có phiếu nào.</h3><p>Phiếu bảo hành sẽ xuất hiện tại đây khi thiết bị được tiếp nhận.</p>@endif
            </div>
        @endif
    </section>
@endsection

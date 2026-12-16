@php
    use App\Enums\TicketStatus;
    // Ô nhập dùng chung cho hai kiểu tra cứu, kiểu nào có dữ liệu cũ (sau khi gửi lỗi) thì chọn kiểu đó
    $mode = old('phone') !== null && old('id') === null ? 'phone' : 'id';
@endphp
@extends('layouts.app')
@section('title', 'Tra cứu phiếu bảo hành')
@section('content')
    <div class="max-w-md mx-auto mt-2 sm:mt-12">
        <h1 class="text-xl font-semibold mb-4 text-center">Tra cứu phiếu bảo hành</h1>
        <form method="POST" action="{{ route('track.lookup') }}" class="card p-5 space-y-4">
            @csrf
            <div>
                <label class="label" for="mode">Tra cứu theo</label>
                <select id="mode" class="input">
                    <option value="id" @selected($mode === 'id')>Mã phiếu bảo hành</option>
                    <option value="phone" @selected($mode === 'phone')>Số điện thoại</option>
                </select>
            </div>
            <div>
                <label class="label sr-only" for="query">Giá trị tra cứu</label>
                <input id="query" required value="{{ old($mode) }}" class="input">
            </div>
            <button class="btn btn-primary w-full">Tra cứu</button>
        </form>

        @if (count($tickets) > 1)
            <p class="mt-4 text-sm text-slate-600">Có {{ count($tickets) }} phiếu bảo hành, mới nhất trước.</p>
        @endif
        @foreach ($tickets as $ticket)
            @php $state = TicketStatus::tryFrom($ticket['status']); @endphp
            <div class="card p-5 mt-4 space-y-4">
                <div class="flex items-center gap-2">
                    <h2 class="font-semibold">Phiếu bảo hành #{{ $ticket['id'] }}</h2>
                    <span class="badge {{ $state?->badge() }}">{{ $state?->label() ?? $ticket['status'] }}</span>
                </div>
                @include('tickets.partials.stepper', ['status' => $ticket['status']])
                <p class="text-sm">Chi phí: <span class="font-medium">{{ $ticket['in_warranty'] ? 'Miễn phí (trong bảo hành)' : number_format($ticket['total_fee'], 0, ',', '.').' ₫' }}</span></p>
                <ol class="border-l border-slate-200 ml-1.5 space-y-3">
                    @foreach ($ticket['timeline'] as $step)
                        <li class="relative pl-4 text-sm">
                            <span class="absolute -left-[5px] top-1.5 size-2.5 rounded-full bg-indigo-600"></span>
                            <span class="font-medium">{{ TicketStatus::tryFrom($step['status'])?->label() ?? $step['status'] }}</span>
                            <span class="text-xs text-slate-500 ml-1">{{ \Illuminate\Support\Carbon::parse($step['at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endforeach
        @guest
            <p class="mt-4 text-sm text-center"><a href="{{ route('login') }}" class="text-indigo-700 inline-block py-3">Đăng nhập nhân viên</a></p>
        @endguest
    </div>
@endsection
@push('scripts')
<script>
    // Đổi kiểu tra cứu: ô nhập mang tên id hoặc phone để gửi đúng field cho server
    (() => {
        const mode = document.getElementById('mode');
        const query = document.getElementById('query');
        const KINDS = {
            id: { type: 'number', inputmode: 'numeric', placeholder: 'Nhập mã phiếu bảo hành', maxlength: null },
            phone: { type: 'tel', inputmode: 'tel', placeholder: 'Nhập số điện thoại đã đăng ký', maxlength: '20' }
        };
        const apply = (reset) => {
            const kind = KINDS[mode.value];
            query.name = mode.value;
            query.type = kind.type;
            query.inputMode = kind.inputmode;
            query.placeholder = kind.placeholder;
            query.min = mode.value === 'id' ? '1' : '';
            kind.maxlength ? query.setAttribute('maxlength', kind.maxlength) : query.removeAttribute('maxlength');
            if (reset) { query.value = ''; query.focus(); }
        };
        mode.addEventListener('change', () => apply(true));
        apply(false);
    })();
</script>
@endpush

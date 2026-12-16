@php
    use App\Enums\TicketStatus;
    $state = $ticket ? TicketStatus::tryFrom($ticket['status']) : null;
@endphp
@extends('layouts.app')
@section('title', 'Tra cứu phiếu bảo hành')
@section('content')
    <div class="max-w-md mx-auto mt-2 sm:mt-12">
        <h1 class="text-xl font-semibold mb-4 text-center">Tra cứu phiếu bảo hành</h1>
        <form method="POST" action="{{ route('track.lookup') }}" class="card p-5 space-y-4">
            @csrf
            <div class="grid grid-cols-3 gap-3">
                <div>
                    <label class="label" for="id">Mã phiếu bảo hành</label>
                    <input id="id" name="id" type="number" inputmode="numeric" min="1" required value="{{ old('id') }}" class="input">
                </div>
                <div class="col-span-2">
                    <label class="label" for="phone">Số điện thoại đã đăng ký</label>
                    <input id="phone" name="phone" type="tel" inputmode="tel" required maxlength="20" value="{{ old('phone') }}" class="input">
                </div>
            </div>
            <button class="btn btn-primary w-full">Tra cứu</button>
        </form>

        @if ($ticket)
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
        @endif
        @guest
            <p class="mt-4 text-sm text-center"><a href="{{ route('login') }}" class="text-indigo-700 inline-block py-3">Đăng nhập nhân viên</a></p>
        @endguest
    </div>
@endsection

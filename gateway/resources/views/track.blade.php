@php
    use App\Enums\TicketStatus;
    $state = $ticket ? TicketStatus::tryFrom($ticket['status']) : null;
@endphp
@extends('layouts.app')
@section('title', 'Tra cứu phiếu')
@section('content')
    <div class="max-w-md mx-auto mt-2 sm:mt-10">
        <h1 class="text-xl font-semibold mb-4">Tra cứu phiếu sửa chữa</h1>
        <form method="POST" action="{{ route('track.lookup') }}" class="bg-white rounded-lg shadow p-4 sm:p-5 space-y-4">
            @csrf
            <div>
                <label class="block text-sm mb-1" for="id">Mã phiếu</label>
                <input id="id" name="id" type="number" inputmode="numeric" min="1" required value="{{ old('id') }}" class="w-full min-h-11 rounded border border-gray-300 px-3">
            </div>
            <div>
                <label class="block text-sm mb-1" for="phone">Số điện thoại đã đăng ký</label>
                <input id="phone" name="phone" type="tel" inputmode="tel" required maxlength="20" value="{{ old('phone') }}" class="w-full min-h-11 rounded border border-gray-300 px-3">
            </div>
            <button class="w-full min-h-11 rounded bg-indigo-600 text-white font-medium hover:bg-indigo-700">Tra cứu</button>
        </form>

        @if ($ticket)
            <div class="bg-white rounded-lg shadow p-4 sm:p-5 mt-4">
                <div class="flex flex-wrap items-center gap-2 mb-3">
                    <h2 class="font-semibold">Phiếu #{{ $ticket['id'] }}</h2>
                    <span class="px-2 py-1 rounded text-xs {{ $state?->badge() }}">{{ $state?->label() ?? $ticket['status'] }}</span>
                </div>
                <p class="text-sm mb-3">
                    Chi phí:
                    <span class="font-medium">{{ $ticket['in_warranty'] ? 'Miễn phí (trong bảo hành)' : number_format($ticket['total_fee'], 0, ',', '.').' ₫' }}</span>
                </p>
                <ul class="space-y-2 text-sm">
                    @foreach ($ticket['timeline'] as $step)
                        <li class="flex flex-wrap gap-x-2">
                            <span class="text-gray-500">{{ \Illuminate\Support\Carbon::parse($step['at'])->timezone(config('app.timezone'))->format('d/m/Y H:i') }}</span>
                            <span class="font-medium">{{ TicketStatus::tryFrom($step['status'])?->label() ?? $step['status'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
@endsection

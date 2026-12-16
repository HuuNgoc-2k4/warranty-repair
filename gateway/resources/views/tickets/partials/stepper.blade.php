{{-- Thanh tiến độ 4 bước, chỉ hiện với phiếu đang đi theo vòng đời bình thường --}}
@php
    use App\Enums\TicketStatus;
    $steps = [TicketStatus::RECEIVED, TicketStatus::REPAIRING, TicketStatus::DONE, TicketStatus::RETURNED];
    $current = array_search($status, array_map(fn ($step) => $step->value, $steps), true);
@endphp
@if ($current !== false)
    <ol class="flex items-start">
        @foreach ($steps as $index => $step)
            <li class="flex-1 flex flex-col items-center text-center relative min-w-0">
                @if ($index > 0)
                    <span class="absolute top-4 right-1/2 w-full h-0.5 {{ $index <= $current ? 'bg-indigo-600' : 'bg-slate-200' }}"></span>
                @endif
                <span class="relative z-10 size-8 rounded-full grid place-items-center {{ $index < $current ? 'bg-indigo-600 text-white' : ($index === $current ? 'bg-indigo-600 text-white ring-4 ring-indigo-100' : 'bg-white border-2 border-slate-200 text-slate-400') }}">
                    @include('layouts.partials.icon', ['name' => $index < $current ? 'check' : $step->icon(), 'class' => 'size-4'])
                </span>
                <span class="mt-1.5 text-[11px] sm:text-xs leading-tight break-words {{ $index === $current ? 'font-semibold text-slate-900' : ($index < $current ? 'text-slate-600' : 'text-slate-400') }}">{{ $step->label() }}</span>
            </li>
        @endforeach
    </ol>
@endif

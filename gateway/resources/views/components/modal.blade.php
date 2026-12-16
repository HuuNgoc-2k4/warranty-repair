{{-- Popup dùng chung: giữa màn hình trên desktop, trượt từ đáy trên điện thoại. Có drawer=true thì trượt từ phải. Mở bằng data-open="id", đóng bằng data-close. --}}
@props(['id', 'title', 'drawer' => false])
@php $closed = $drawer ? 'translate-x-full' : 'translate-y-6 sm:translate-y-0 sm:scale-95 opacity-0'; @endphp
<div id="{{ $id }}" data-overlay role="dialog" aria-modal="true" aria-labelledby="{{ $id }}-title"
     class="hidden opacity-0 transition-opacity duration-200 fixed inset-0 z-50 bg-slate-900/50 flex {{ $drawer ? 'justify-end' : 'items-end sm:items-center justify-center sm:p-4' }}">
    <div data-panel data-closed="{{ $closed }}"
         class="{{ $closed }} transition duration-200 bg-white shadow-xl w-full flex flex-col min-h-0 {{ $drawer ? 'sm:max-w-md h-full' : 'sm:max-w-lg max-h-[92vh] rounded-t-2xl sm:rounded-2xl' }}">
        <div class="flex items-center gap-2 pl-4 pr-1 h-14 border-b border-slate-100 shrink-0">
            <h2 id="{{ $id }}-title" class="font-semibold min-w-0 break-words mr-auto">{{ $title }}</h2>
            <button type="button" data-close class="size-11 grid place-items-center rounded-lg text-slate-500 hover:bg-slate-100" aria-label="Đóng">@include('layouts.partials.icon', ['name' => 'x'])</button>
        </div>
        <div class="flex flex-col min-h-0 flex-1">{{ $slot }}</div>
    </div>
</div>

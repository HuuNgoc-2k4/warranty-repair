<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Bảo hành & sửa chữa')</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap&subset=vietnamese" rel="stylesheet">
    <style type="text/tailwindcss">
        @layer base {
            body { font-family: 'Inter', ui-sans-serif, system-ui, sans-serif; }
            /* Mũi tên xoay khi mở cho mọi <details> */
            summary { list-style: none; }
            summary::-webkit-details-marker { display: none; }
            details > summary::after { content: ''; margin-left: auto; flex-shrink: 0; width: 1rem; height: 1rem; transition: transform .2s; background: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2364748b' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E") center / contain no-repeat; }
            details[open] > summary::after { transform: rotate(180deg); }
            input[type=number] { -moz-appearance: textfield; }
            input[type=number]::-webkit-inner-spin-button, input[type=number]::-webkit-outer-spin-button { -webkit-appearance: none; margin: 0; }
        }
        @layer components {
            .btn { @apply inline-flex items-center justify-center gap-1.5 min-h-11 px-4 rounded-lg border border-slate-300 bg-white text-sm font-medium text-slate-700 shadow-sm hover:bg-slate-50 hover:border-slate-400 active:bg-slate-100 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-100 transition disabled:opacity-50 disabled:pointer-events-none; }
            .btn-primary { @apply border-indigo-600 bg-indigo-600 text-white hover:bg-indigo-700 hover:border-indigo-700 active:bg-indigo-800; }
            .btn-danger { @apply border-red-200 text-red-700 hover:bg-red-50 hover:border-red-300; }
            .icon-btn { @apply size-11 grid place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-100 transition; }
            .label { @apply block text-[13px] font-medium text-slate-700 mb-1.5; }
            .hint { @apply mt-1 text-xs text-slate-500; }
            .card { @apply bg-white rounded-xl border border-slate-200 shadow-sm; }
            .badge { @apply inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap; }
            .chip { @apply inline-flex items-center min-h-11 px-3.5 rounded-full border border-slate-200 bg-white text-sm whitespace-nowrap hover:bg-slate-50; }
            .chip-on { @apply border-indigo-600 bg-indigo-600 text-white hover:bg-indigo-700; }

            /* Ô nhập: textbox, select, textarea, date, file dùng chung một kiểu */
            .input { @apply block w-full min-h-11 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-900 shadow-sm placeholder:text-slate-400 hover:border-slate-400 focus:outline-none focus:border-indigo-500 focus:ring-4 focus:ring-indigo-100 transition disabled:bg-slate-50 disabled:text-slate-400; }
            select.input { appearance: none; padding-right: 2.5rem; cursor: pointer; background: #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='none' stroke='%2364748b' stroke-width='1.8' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='m5 8 5 5 5-5'/%3E%3C/svg%3E") right .75rem center / 1.1rem no-repeat; }
            textarea.input { min-height: 5.5rem; resize: vertical; line-height: 1.5; }
            input[type=search].input { appearance: none; }
            input[type=date].input { min-width: 0; }
            input[type=file].input { padding: 0 .75rem 0 0; color: #64748b; cursor: pointer; overflow: hidden; }
            input[type=file].input::file-selector-button { margin-right: .75rem; height: 2.75rem; padding: 0 1rem; border: 0; border-right: 1px solid #e2e8f0; background: #eef2ff; color: #4338ca; font-weight: 500; cursor: pointer; transition: background .15s; }
            input[type=file].input::file-selector-button:hover { background: #e0e7ff; }
            .check { @apply size-5 rounded border-slate-300 accent-indigo-600 cursor-pointer; }
            .suffix { @apply absolute right-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-400 pointer-events-none; }
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen antialiased">
@auth
    @php
        $nav = [
            ['dashboard', 'dashboard', 'Tổng quan', 'home'],
            ['tickets.index', 'tickets.*', 'Phiếu bảo hành', 'tickets'],
            ['devices.index', 'devices.*', 'Thiết bị', 'device'],
            ['inventory.index', 'inventory.*', 'Kho', 'box']
        ];
        $role = \App\Enums\UserRole::tryFrom((string) auth()->user()->role)?->label() ?? auth()->user()->role;
    @endphp
    <header class="sticky top-0 z-30 bg-white/90 backdrop-blur border-b border-slate-200">
        <div class="max-w-5xl mx-auto px-4 h-14 flex items-center gap-4">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-lg" aria-label="Bảo hành và sửa chữa, về tổng quan">
                @include('layouts.partials.logo', ['class' => 'size-9'])
                <span class="leading-none">
                    <span class="block text-base font-semibold tracking-tight text-slate-900">Bảo hành</span>
                    <span class="block mt-0.5 text-[11px] text-slate-500">&amp; sửa chữa</span>
                </span>
            </a>
            <nav class="hidden md:flex gap-1 text-sm">
                @foreach ($nav as [$route, $pattern, $label])
                    <a href="{{ route($route) }}" class="px-3 h-9 inline-flex items-center rounded-lg {{ request()->routeIs($pattern) ? 'bg-indigo-50 text-indigo-700 font-medium' : 'text-slate-600 hover:bg-slate-100' }}">{{ $label }}</a>
                @endforeach
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="ml-auto flex items-center gap-2">
                @csrf
                <div class="hidden sm:block text-right leading-tight min-w-0">
                    <div class="text-sm font-medium break-words">{{ auth()->user()->name }}</div>
                    <div class="text-xs text-slate-500">{{ $role }}</div>
                </div>
                <button class="icon-btn" title="Đăng xuất" aria-label="Đăng xuất">@include('layouts.partials.icon', ['name' => 'logout'])</button>
            </form>
        </div>
    </header>
    <nav class="md:hidden fixed bottom-0 inset-x-0 z-30 grid grid-cols-4 bg-white border-t border-slate-200 pb-[env(safe-area-inset-bottom)]">
        @foreach ($nav as [$route, $pattern, $label, $icon])
            <a href="{{ route($route) }}" class="flex flex-col items-center justify-center gap-0.5 min-h-14 text-[11px] {{ request()->routeIs($pattern) ? 'text-indigo-600 font-medium' : 'text-slate-500' }}">
                @include('layouts.partials.icon', ['name' => $icon, 'class' => 'size-6']){{ $label }}
            </a>
        @endforeach
    </nav>
@endauth

<div id="toasts" class="fixed z-[60] top-16 inset-x-3 sm:inset-x-auto sm:right-4 sm:w-96 space-y-2 pointer-events-none">
    @foreach (['success' => 'emerald', 'warning' => 'amber', 'error' => 'red'] as $type => $color)
        @if (session($type))
            <div data-toast @if ($type === 'success') data-autohide @endif class="pointer-events-auto flex items-start gap-2 rounded-lg border border-{{ $color }}-200 bg-{{ $color }}-50 text-{{ $color }}-900 pl-3 pr-1 py-2.5 text-sm shadow-lg">
                <p class="flex-1 min-w-0 break-words py-1">{{ session($type) }}</p>
                <button type="button" data-toast-close class="size-9 grid place-items-center shrink-0 rounded-md hover:bg-black/5" aria-label="Đóng">@include('layouts.partials.icon', ['name' => 'x', 'class' => 'size-4'])</button>
            </div>
        @endif
    @endforeach
    @if ($errors->any())
        <div data-toast class="pointer-events-auto flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 text-red-900 pl-3 pr-1 py-2.5 text-sm shadow-lg">
            <ul class="flex-1 min-w-0 list-disc pl-4 py-1">
                @foreach ($errors->all() as $message)
                    <li class="break-words">{{ $message }}</li>
                @endforeach
            </ul>
            <button type="button" data-toast-close class="size-9 grid place-items-center shrink-0 rounded-md hover:bg-black/5" aria-label="Đóng">@include('layouts.partials.icon', ['name' => 'x', 'class' => 'size-4'])</button>
        </div>
    @endif
</div>

<main class="max-w-5xl mx-auto px-4 py-4 sm:py-6 pb-24 md:pb-8">
    @yield('content')
</main>
@include('layouts.partials.ui')
@stack('scripts')
</body>
</html>

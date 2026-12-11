<!doctype html>
<html lang="vi" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0a0b0d">
    <title>@hasSection('title')@yield('title') · @endif An Tâm · Bảo hành &amp; sửa chữa</title>
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='7' fill='%23ff6a2b'/%3E%3Cg transform='translate(4 4) scale(1)' fill='none' stroke='%23000' stroke-width='2.2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpath d='M12 3 20 6v5.5c0 4.6-3.2 7.8-8 9.5-4.8-1.7-8-4.9-8-9.5V6z'/%3E%3Cpath d='m8.5 12 2.4 2.4 4.6-4.8'/%3E%3C/g%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&display=swap">
    @include('layouts.partials.theme')
    @stack('styles')
</head>
<body class="flex min-h-screen flex-col overflow-x-hidden bg-ink font-sans text-neutral-300 antialiased">
<a href="#content" class="sr-only focus:not-sr-only focus:fixed focus:left-2 focus:top-2 focus:z-50 focus:rounded focus:bg-panel focus:px-3 focus:py-2 focus:text-white">Đến nội dung chính</a>
@include('partials.header')

<main id="content" class="min-w-0 flex-1">
    @if (session('success') || session('warning') || session('error') || $errors->any())
        <div class="container-page pt-6">
            @foreach (['success', 'warning', 'error'] as $type)
                @if (session($type))
                    <div class="notice {{ $type }}" role="status">{{ session($type) }}</div>
                @endif
            @endforeach
            @if ($errors->any())
                <div class="notice error" role="alert"><ul>
                    @foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach
                </ul></div>
            @endif
        </div>
    @endif

    {{-- Trang full-bleed (landing) tự quản container; các trang còn lại dùng khung chuẩn --}}
    @hasSection('bleed')
        @yield('content')
    @else
        <div class="container-page py-8 sm:py-10">@yield('content')</div>
    @endif
</main>

<footer id="footer" class="mt-16 border-t border-line">
    <div class="container-page flex flex-col gap-4 py-8 text-sm text-neutral-400 sm:flex-row sm:items-center sm:justify-between">
        <p class="min-w-0"><span class="font-semibold text-white">An Tâm</span> · Bảo hành &amp; sửa chữa thiết bị. Đồ án môn học, dữ liệu minh họa.</p>
        <nav class="flex flex-wrap gap-x-5" aria-label="Liên kết chân trang">
            @foreach ([[route('services'), 'Dịch vụ'], [route('process'), 'Quy trình'], [route('login'), 'Đăng nhập']] as [$href, $label])
                <a href="{{ $href }}" class="inline-flex min-h-[44px] items-center hover:text-white">{{ $label }}</a>
            @endforeach
        </nav>
    </div>
</footer>

<script src="{{ asset('antam/workspace.js') }}" defer></script>
@include('layouts.partials.ui')
@stack('scripts')
</body>
</html>

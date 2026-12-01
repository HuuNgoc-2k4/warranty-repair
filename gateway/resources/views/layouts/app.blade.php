<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif Bảo hành &amp; sửa chữa</title>
    <link rel="stylesheet" href="{{ asset('antam/workspace.css') }}">
    <link rel="stylesheet" href="{{ asset('antam/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('antam/navigation.css') }}">
    @stack('styles')
</head>
<body>
<a class="skip" href="#content">Đến nội dung chính</a>
@include('partials.sidebar')
<main id="content" class="shell">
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
    @yield('content')
</main>
<script src="{{ asset('antam/workspace.js') }}" defer></script>
@stack('scripts')
</body>
</html>

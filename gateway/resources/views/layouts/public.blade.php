<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f6f6ef">
    <title>@yield('title') · An Tâm</title>
    <link rel="stylesheet" href="{{ asset('antam/home.css') }}?v={{ filemtime(public_path('antam/home.css')) }}">
    <link rel="stylesheet" href="{{ asset('antam/sidebar.css') }}">
    <link rel="stylesheet" href="{{ asset('antam/navigation.css') }}">
</head>
<body id="dau-trang">
<svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="shield" viewBox="0 0 24 24"><path d="M12 2.7 20 6v5.4c0 4.6-3.2 7.9-8 10-4.8-2.1-8-5.4-8-10V6z"/><path d="m8.6 11.8 2.3 2.3 4.5-4.7"/></symbol>
    <symbol id="ticket" viewBox="0 0 24 24"><rect x="4.5" y="4" width="15" height="17" rx="2.5"/><rect x="9" y="2" width="6" height="4" rx="1.4"/><path d="M8.5 11h7M8.5 15h5"/></symbol>
    <symbol id="search" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.6"/><path d="m16 16 5 5"/></symbol>
    <symbol id="user" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path d="M5 20v-2c0-5 14-5 14 0v2"/></symbol>
    <symbol id="laptop" viewBox="0 0 24 24"><rect x="4" y="4.5" width="16" height="12" rx="1.5"/><path d="m4 16.5-2 3h20l-2-3M10 17h4"/></symbol>
    <symbol id="tool" viewBox="0 0 24 24"><path d="M20.5 3.5 17 7l-3-1-1-3a6 6 0 0 0-6 7.7L2.9 15a3 3 0 0 0 4.2 4.2l4.5-4.5a6.5 6.5 0 0 0 8.9-11.2Z"/></symbol>
    <symbol id="box" viewBox="0 0 24 24"><path d="m12 2 9 5-9 5-9-5zM3 7v10l9 5 9-5V7M12 12v10M7.5 4.5l9 5"/></symbol>
    <symbol id="spark" viewBox="0 0 24 24"><path d="m12 2 2.2 7.8L22 12l-7.8 2.2L12 22l-2.2-7.8L2 12l7.8-2.2z"/></symbol>
</svg>
<a class="skip" href="#main">Đến nội dung chính</a>
@include('partials.sidebar')
<main id="main">
    @yield('content')
</main><footer><div class="wrap"><b>An Tâm</b><span>Bảo hành &amp; sửa chữa thiết bị máy tính</span></div></footer>
</body></html>

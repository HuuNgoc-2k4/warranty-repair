@php
    $home = request()->routeIs('home');
    $publicNav = request()->routeIs('home', 'services', 'process') || auth()->guest();
    $links = $publicNav ? [
        ['Trang chủ', '#dau-trang', 'M3 10l9-7 9 7v10h-6v-6H9v6H3z'],
        ['Dịch vụ', 'services', 'M3 4h7v7H3z M14 4h7v7h-7z M3 15h7v6H3z M14 15h7v6h-7z'],
        ['Quy trình', 'process', 'M4 6h5v5H4z M15 14h5v5h-5z M9 8h5a3 3 0 0 1 3 3v3'],
        ['Hỏi đáp', '#hoi-dap', 'M21 11a8 8 0 0 1-8 8H8l-5 3V11a9 9 0 0 1 18 0z M8 10h8 M8 14h5'],
    ] : [
        ['Quản lý phiếu', 'tickets.index', 'M5 4h14v17H5z M8 9h8 M8 14h6'],
        ...(auth()->user()->can('tickets.create') ? [['Tạo phiếu', 'tickets.create', 'M5 4h14v17H5z M9 12h6 M12 9v6']] : []),
        ['Kho linh kiện', 'inventory.index', 'M3 7l9-5 9 5-9 5z M3 7v10l9 5 9-5V7 M12 12v10'],
    ];
@endphp
<header class="mobile-bar">
    <a href="{{ route('home') }}">An Tâm</a>
    <button class="rail-toggle" type="button" aria-controls="site-rail" aria-haspopup="dialog" aria-expanded="false">
    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h18M3 12h18M3 18h18"/></svg> Menu
    </button>
</header>
<dialog class="site-rail" id="site-rail" aria-label="Menu điều hướng" open>
    <div class="rail-inner">
        <a class="rail-brand" href="{{ route('home') }}">
            <span class="rail-logo"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 3 8 3v5c0 5-3 8-8 10-5-2-8-5-8-10V6z M8.5 12l2.4 2.4 4.8-5"/></svg></span>
            <span>An Tâm <small>Bảo hành &amp; sửa chữa</small></span>
        </a>
        <button class="rail-close" type="button" aria-label="Đóng menu">×</button>
        <nav class="rail-links" aria-label="Điều hướng chính">
            @foreach ($links as [$label, $target, $path])
                <a href="{{ str_starts_with($target, '#') ? ($home ? '' : route('home')).$target : route($target) }}"
                    @if(($home && $target === '#dau-trang') || request()->routeIs($target) || ($target === 'tickets.index' && request()->routeIs('tickets.show'))) aria-current="{{ $home ? 'location' : 'page' }}" @endif>
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $path }}"/></svg>{{ $label }}
                </a>
            @endforeach
        </nav>
        <div class="rail-account">
            @if($publicNav)
                <a href="{{ route('tickets.index') }}">@auth Quản lý phiếu @else Đăng nhập @endauth</a>
            @else
                <strong>{{ auth()->user()->name }}</strong>
                <small>{{ \App\Enums\UserRole::tryFrom((string) auth()->user()->role)?->label() ?? auth()->user()->role }}</small>
                <form method="POST" action="{{ route('logout') }}">@csrf<button>Đăng xuất</button></form>
            @endif
        </div>
    </div>
</dialog>
<script src="{{ asset('antam/sidebar.js') }}" defer></script>

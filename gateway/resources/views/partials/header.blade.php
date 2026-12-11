@php
    // Một thanh điều hướng cho mọi trang; mục nghiệp vụ chỉ hiện khi đã đăng nhập đúng quyền
    $links = [
        ['Trang chủ', 'home', 'home'],
        ['Dịch vụ', 'services', 'services'],
        ['Quy trình', 'process', 'process']
    ];
    if (auth()->check()) {
        $links[] = ['Phiếu', 'tickets.index', 'tickets.index,tickets.show'];
        if (auth()->user()->can('tickets.create')) {
            $links[] = ['Tạo phiếu', 'tickets.create', 'tickets.create'];
        }
        $links[] = ['Kho linh kiện', 'inventory.index', 'inventory.*'];
    }
    $linkClass = 'inline-flex min-h-[44px] whitespace-nowrap items-center border-b-2 border-transparent px-1 text-sm text-neutral-400 transition hover:text-white aria-[current=page]:border-fire aria-[current=page]:text-white';
    $role = auth()->check() ? (\App\Enums\UserRole::tryFrom((string) auth()->user()->role)?->label() ?? auth()->user()->role) : null;
@endphp
<header class="border-b border-line">
    {{-- Mobile: logo + nút Menu; từ lg: lưới 3 vùng (logo trái, menu giữa, tài khoản phải) --}}
    <div class="container-page flex items-center justify-between gap-4 py-1 lg:grid lg:grid-cols-[1fr_auto_1fr]">
        <a href="{{ route('home') }}" class="inline-flex min-h-[44px] flex-none items-center gap-3 text-white lg:justify-self-start" aria-label="An Tâm - Trang chủ">
            <span class="grid h-9 w-9 flex-none place-items-center rounded-lg bg-fire text-black">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3 20 6v5.5c0 4.6-3.2 7.8-8 9.5-4.8-1.7-8-4.9-8-9.5V6z"/><path d="m8.5 12 2.4 2.4 4.6-4.8"/></svg>
            </span>
            <span class="leading-tight"><span class="block text-lg font-semibold">An Tâm</span><span class="hidden whitespace-nowrap text-xs text-neutral-400 sm:block">Bảo hành &amp; sửa chữa</span></span>
        </a>

        <nav class="hidden flex-none items-center gap-6 lg:flex" aria-label="Điều hướng chính">
            @foreach ($links as [$label, $route, $active])
                <a href="{{ route($route) }}" class="{{ $linkClass }}" @if(request()->routeIs(...explode(',', $active))) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>

        <div class="hidden flex-none items-center gap-4 text-sm lg:flex lg:justify-self-end">
            @auth
                <span class="hidden max-w-[16rem] truncate text-neutral-400 xl:inline">{{ auth()->user()->name }} · {{ $role }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn">Đăng xuất</button></form>
            @else
                <a href="{{ route('login') }}" class="btn">Đăng nhập</a>
            @endauth
        </div>

        <button type="button" class="btn lg:hidden" data-nav-toggle aria-controls="mobile-nav" aria-expanded="false">Menu</button>
    </div>

    <div id="mobile-nav" class="border-t border-line lg:hidden" hidden>
        <nav class="container-page flex flex-col py-2" aria-label="Điều hướng di động">
            @foreach ($links as [$label, $route, $active])
                <a href="{{ route($route) }}" class="{{ $linkClass }} !border-transparent aria-[current=page]:!text-fire" @if(request()->routeIs(...explode(',', $active))) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
            <div class="mt-2 border-t border-line pt-3">
                @auth
                    <p class="mb-2 break-words text-sm text-neutral-400">{{ auth()->user()->name }} · {{ $role }}</p>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn w-full">Đăng xuất</button></form>
                @else
                    <a href="{{ route('login') }}" class="btn w-full">Đăng nhập</a>
                @endauth
            </div>
        </nav>
    </div>
</header>

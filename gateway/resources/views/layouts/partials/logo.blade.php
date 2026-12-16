{{-- Logo: khiên bảo hành có cờ lê sửa chữa. Cùng hình với public/favicon.svg. @include('layouts.partials.logo', ['class' => 'size-9']) --}}
<svg class="{{ $class ?? 'size-8' }} shrink-0 rounded-[9px] shadow-sm shadow-indigo-500/30" viewBox="0 0 32 32" aria-hidden="true">
    <defs>
        <linearGradient id="logo-gradient" x1="4" y1="2" x2="28" y2="30" gradientUnits="userSpaceOnUse">
            <stop stop-color="#6366f1"/>
            <stop offset="1" stop-color="#7c3aed"/>
        </linearGradient>
    </defs>
    <rect width="32" height="32" rx="9" fill="url(#logo-gradient)"/>
    <path d="M16 6.2 24 9.3v6.3c0 4.6-3.2 8-8 9.9-4.8-1.9-8-5.3-8-9.9V9.3z" fill="#fff"/>
    <path transform="translate(9.95 8.6) scale(.55)" d="M14.7 6.3a4 4 0 0 0-5.4 5.4L3 18v3h3l6.3-6.3a4 4 0 0 0 5.4-5.4l-2.6 2.6-2.4-.6-.6-2.4z" fill="none" stroke="#4f46e5" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/>
</svg>

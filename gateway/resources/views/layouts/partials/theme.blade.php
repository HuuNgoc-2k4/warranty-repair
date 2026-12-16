{{-- Theme dùng chung cho mọi trang: cấu hình Tailwind CDN + bộ component. Sửa giao diện ở đây, đừng viết CSS riêng trong từng view. --}}
<script src="https://cdn.tailwindcss.com"></script>
<script>
    tailwind.config = {
        darkMode: 'class',
        theme: { extend: {
            fontFamily: { sans: ['Inter', 'system-ui', 'sans-serif'] },
            // Một màu nhấn duy nhất (fire); xanh/vàng/đỏ chỉ dùng cho trạng thái
            colors: { ink: '#0b0c0e', panel: '#121316', raised: '#1a1c20', line: '#25282d', line2: '#383c43', fire: '#ff6a2b' }
        } }
    };
</script>
<style type="text/tailwindcss">
    @layer base {
        html { scroll-behavior: smooth; color-scheme: dark; }
        :focus-visible { @apply outline outline-2 outline-offset-2 outline-fire; }
        h1, h2, h3 { @apply font-semibold tracking-tight text-white; }
        [hidden] { display: none !important; }
    }
    @layer components {
        .container-page { @apply mx-auto w-full max-w-5xl px-4 sm:px-6; }
        .page-head { @apply mb-8 flex flex-wrap items-end justify-between gap-4; }
        .page-title { @apply min-w-0 break-words text-2xl leading-tight sm:text-3xl; }
        .page-sub { @apply mt-1 text-neutral-400; }
        .section-title { @apply text-2xl sm:text-3xl; }
        .link { @apply inline-flex min-h-[44px] items-center font-medium text-fire underline-offset-4 hover:underline; }
        .back-link { @apply inline-flex min-h-[44px] items-center text-sm text-neutral-400 hover:text-white; }

        .panel { @apply min-w-0 rounded-lg border border-line bg-panel p-5 sm:p-6; }
        .panel-title { @apply text-lg font-semibold text-white; }

        .btn { @apply inline-flex min-h-[44px] cursor-pointer whitespace-nowrap items-center justify-center gap-2 rounded-md border border-line2 bg-transparent px-4 text-sm font-medium text-white transition hover:bg-raised disabled:opacity-60; }
        .btn-primary { @apply border-fire bg-fire text-black hover:bg-orange-400; }
        .btn-danger { @apply border-red-500/40 text-red-300 hover:bg-red-500/10; }
        .btn-lg { @apply min-h-[48px] px-6 text-base; }

        .label { @apply mb-1.5 block text-sm font-medium text-neutral-300; }
        .input { @apply block min-h-[44px] w-full min-w-0 rounded-md border border-line2 bg-ink px-3 py-2 text-sm text-white placeholder:text-neutral-500 focus:border-fire focus:outline-none focus:ring-1 focus:ring-fire; }
        textarea.input { @apply resize-y; }
        .hint { @apply mt-1.5 block text-xs text-neutral-400; }
        .form-stack { @apply grid gap-5; }
        .form-grid { @apply grid gap-5 sm:grid-cols-2; }

        .badge { @apply inline-flex items-center whitespace-nowrap rounded-full px-2.5 py-0.5 text-xs font-medium; }
        .badge-warn { @apply bg-amber-400/10 text-amber-300; }
        .badge-info { @apply bg-sky-400/10 text-sky-300; }
        .badge-violet { @apply bg-violet-400/10 text-violet-300; }
        .badge-ok { @apply bg-emerald-400/10 text-emerald-300; }
        .badge-muted { @apply bg-white/10 text-neutral-300; }
        .badge-danger { @apply bg-red-400/10 text-red-300; }

        .notice { @apply mb-4 break-words rounded-md border px-4 py-3 text-sm; }
        .notice.success { @apply border-emerald-400/30 bg-emerald-400/10 text-emerald-200; }
        .notice.warning { @apply border-amber-400/30 bg-amber-400/10 text-amber-200; }
        .notice.error { @apply border-red-400/30 bg-red-400/10 text-red-200; }
        .notice ul { @apply list-disc pl-5; }

        .table-wrap { @apply overflow-x-auto; }
        .data-table { @apply w-full min-w-[560px] border-collapse text-left text-sm; }
        .data-table th { @apply whitespace-nowrap border-b border-line px-4 py-3 text-xs font-medium text-neutral-400; }
        .data-table td { @apply break-words border-b border-line px-4 py-2; }
        .data-table tbody tr:hover { @apply bg-raised/50; }
        .data-table a { @apply inline-flex min-h-[44px] items-center font-medium text-fire hover:underline; }

        .dl-grid { @apply grid gap-5 sm:grid-cols-2; }
        .dl-grid dt { @apply text-sm text-neutral-400; }
        .dl-grid dd { @apply mt-0.5 min-w-0 break-words font-medium text-white; }

        .empty { @apply px-4 py-12 text-center text-neutral-400; }
        .empty h3 { @apply text-base text-white; }
        .empty p { @apply mt-1 text-sm; }

        .timeline { @apply ml-1.5 border-l border-line2; }
        .timeline li { @apply relative pb-5 pl-6 text-sm; }
        .timeline li::before { content: ''; @apply absolute -left-[4.5px] top-2 h-2 w-2 rounded-full bg-neutral-500; }
        .timeline li:first-child::before { @apply bg-fire; }
    }
    @media (prefers-reduced-motion: reduce) {
        html { scroll-behavior: auto; }
        * { animation: none !important; transition: none !important; }
    }
    @media print {
        body { background: #fff !important; color: #000 !important; }
        header, footer, .no-print { display: none !important; }
        .panel { border-color: #ccc; background: #fff; }
        h1, h2, h3, .dl-grid dd { color: #000; }
    }
</style>

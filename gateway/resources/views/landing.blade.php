@extends('layouts.app')
@section('title', 'Bảo hành nhanh, minh bạch')
@section('bleed', '1')
@section('content')
@php
    // Dữ liệu mẫu cứng, không gọi dịch vụ nào
    $services = [
        ['Tra cứu bảo hành', 'Nhập số sê-ri, biết ngay còn hạn hay không, kèm ngày hết hạn.', '5 giây'],
        ['Tiếp nhận thiết bị', 'Lập phiếu, ghi tình trạng máy và phụ kiện kèm theo, in mã phiếu.', '10 phút'],
        ['Sửa chữa', 'Kỹ thuật viên chẩn đoán, báo lỗi và sửa; mỗi bước đều ghi vào phiếu.', '1 – 3 ngày'],
        ['Linh kiện chính hãng', 'Giữ linh kiện trong kho ngay khi tạo phiếu, không bán trùng, không thiếu hàng.', 'Giữ tức thì'],
        ['Hủy / hoàn phiếu', 'Hủy phiếu khi cần; linh kiện đã giữ được trả về kho tự động.', '1 phút']
    ];
    $steps = [
        ['Tiếp nhận', 'Đã nhận máy và lập phiếu tại quầy.'],
        ['Đang kiểm tra', 'Kỹ thuật viên đang chẩn đoán lỗi.'],
        ['Chờ linh kiện', 'Đã giữ linh kiện, đang chờ về kho.'],
        ['Đang sửa', 'Đang thay linh kiện và kiểm tra lại.'],
        ['Hoàn tất', 'Máy sẵn sàng, mời khách đến nhận.']
    ];
    $technicians = [
        ['Nguyễn Minh Khoa', 'Laptop & mainboard', 1286, '4,9'],
        ['Trần Thu Hà', 'Màn hình & điện thoại', 944, '4,8'],
        ['Lê Quốc Bảo', 'PC gaming & tản nhiệt nước', 1530, '5,0'],
        ['Phạm Ngọc Anh', 'Máy in & thiết bị văn phòng', 702, '4,7']
    ];
    $plans = [
        ['Tiêu chuẩn', 'Miễn phí', 'Cho cá nhân, thiết bị gia đình.', ['Tra cứu bảo hành không giới hạn', 'Theo dõi phiếu theo mã', 'Xử lý theo thứ tự tiếp nhận'], false],
        ['Ưu tiên', '199.000đ / tháng', 'Cho người cần máy quay lại nhanh.', ['Xếp hàng ưu tiên, cam kết ≤ 48 giờ', 'Giữ linh kiện chính hãng trước', 'Thông báo mỗi khi đổi trạng thái', 'Hỗ trợ trực tuyến 7 ngày'], true],
        ['Doanh nghiệp', 'Liên hệ', 'Cho đội thiết bị từ 20 máy trở lên.', ['Quản lý phiếu theo phòng ban', 'Kỹ thuật viên phụ trách riêng', 'Báo cáo bảo hành hàng tháng'], false]
    ];
    // Ảnh đại diện mẫu: SVG chữ cái đầu, nhúng thẳng để không phụ thuộc file ảnh
    $avatar = fn (string $name): string => 'data:image/svg+xml;utf8,'.rawurlencode(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 96 96"><rect width="96" height="96" fill="#1a1c20"/><text x="48" y="60" font-family="sans-serif" font-size="34" font-weight="600" text-anchor="middle" fill="#e5e5e5">'.mb_substr(collect(explode(' ', $name))->last(), 0, 1).'</text></svg>'
    );
@endphp

{{-- 1. Hero --}}
<section id="hero" class="container-page py-16 sm:py-24">
    <h1 class="break-words text-3xl leading-[1.1] sm:whitespace-nowrap sm:text-4xl md:text-5xl lg:text-6xl">Bảo hành nhanh, minh bạch.</h1>
    <p class="mt-5 max-w-xl text-lg text-neutral-400">Tra hạn bảo hành bằng số sê-ri, tạo phiếu tại quầy và theo dõi máy của bạn đang ở khâu nào, ai đang sửa, bao giờ xong.</p>

    <form id="serial-form" class="mt-10 max-w-xl" novalidate>
        <label for="serial" class="label">Tra hạn bảo hành</label>
        <div class="flex flex-col gap-2 sm:flex-row">
            <input id="serial" name="serial" type="text" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="Số sê-ri, ví dụ LAP-7F3K9Q2"
                   aria-describedby="serial-result" class="input min-h-[48px] flex-1 font-mono">
            <button id="serial-submit" type="submit" class="btn btn-lg">Tra cứu</button>
        </div>
        <div class="mt-1 flex flex-wrap items-center gap-x-1 text-sm text-neutral-500">
            <span>Thử:</span>
            @foreach (['LAP-7F3K9Q2', 'PC-2B8M4X1', 'KB-0000000'] as $sample)
                <button type="button" data-sample="{{ $sample }}" class="inline-flex min-h-[44px] items-center px-2 font-mono text-neutral-300 underline underline-offset-4 hover:text-white">{{ $sample }}</button>
            @endforeach
        </div>
        <div id="serial-result" role="status" aria-live="polite" class="min-h-[1.5rem] break-words text-sm"></div>
        <p class="text-xs text-neutral-500">Dữ liệu minh họa, chưa kết nối hệ thống thật.</p>
    </form>

    <div class="mt-8">
        <a href="{{ route('tickets.create') }}" class="btn btn-primary btn-lg">Tạo phiếu tiếp nhận</a>
    </div>
</section>

{{-- 2. Dịch vụ --}}
<section id="services" class="border-t border-line">
    <div class="container-page py-16">
        <h2 class="section-title">Dịch vụ</h2>
        <ul class="mt-8 grid gap-x-16 sm:grid-cols-2">
            @foreach ($services as [$title, $desc, $eta])
                <li class="min-w-0 border-t border-line py-5">
                    <div class="flex items-baseline justify-between gap-4">
                        <h3 class="break-words text-base">{{ $title }}</h3>
                        <span class="shrink-0 text-sm text-neutral-500">{{ $eta }}</span>
                    </div>
                    <p class="mt-1 text-sm text-neutral-400">{{ $desc }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- 3. Theo dõi tiến độ --}}
<section id="tracking" class="border-t border-line">
    <div class="container-page py-16">
        <h2 class="section-title">Theo dõi tiến độ</h2>
        <p class="mt-2 text-neutral-400">Phiếu mẫu <span class="break-words font-mono text-white">#WR-20481</span> · Laptop Zenbook 14. Bấm từng bước để xem.</p>

        <div class="mt-8 h-1 overflow-hidden rounded-full bg-line" role="progressbar" aria-label="Tiến độ phiếu" aria-valuemin="0" aria-valuemax="100" aria-valuenow="50" id="progress-track">
            <div id="progress-bar" class="h-full bg-fire transition-[width] duration-500" style="width: 0%"></div>
        </div>
        <ol class="mt-4 grid gap-2 sm:grid-cols-5" id="steps">
            @foreach ($steps as $i => [$label, $note])
                <li>
                    <button type="button" data-step="{{ $i }}" data-note="{{ $note }}" class="flex min-h-[44px] w-full flex-col items-start rounded-md px-3 py-2 text-left text-sm text-neutral-500 transition hover:bg-raised aria-[current=step]:bg-raised aria-[current=step]:text-white">
                        <span class="text-xs">{{ $i + 1 }}</span>
                        <span class="break-words font-medium">{{ $label }}</span>
                    </button>
                </li>
            @endforeach
        </ol>
        <p id="step-note" class="mt-4 break-words text-neutral-300" role="status" aria-live="polite"></p>
    </div>
</section>

{{-- 4. Kỹ thuật viên --}}
<section id="technicians" class="border-t border-line">
    <div class="container-page py-16">
        <h2 class="section-title">Kỹ thuật viên</h2>
        <ul class="mt-8 grid gap-8 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($technicians as [$name, $skill, $done, $rating])
                <li class="min-w-0">
                    <img src="{{ $avatar($name) }}" alt="Ảnh đại diện {{ $name }}" width="56" height="56" class="h-14 w-14 max-w-full rounded-full" loading="lazy">
                    <h3 class="mt-4 break-words text-base">{{ $name }}</h3>
                    <p class="mt-0.5 break-words text-sm text-neutral-400">{{ $skill }}</p>
                    <p class="mt-2 text-sm text-neutral-300">{{ number_format($done, 0, ',', '.') }} phiếu · <span aria-hidden="true">★</span> {{ $rating }}<span class="sr-only"> trên 5 sao</span></p>
                </li>
            @endforeach
        </ul>
    </div>
</section>

{{-- 5. Gói dịch vụ --}}
<section id="plans" class="border-t border-line">
    <div class="container-page py-16">
        <h2 class="section-title">Gói dịch vụ</h2>
        <div class="mt-8 grid gap-8 lg:grid-cols-3">
            @foreach ($plans as [$name, $price, $tagline, $features, $featured])
                <article class="flex min-w-0 flex-col border-t pt-5 {{ $featured ? 'border-fire' : 'border-line' }}">
                    <h3 class="flex items-center gap-3 text-base">{{ $name }} @if ($featured)<span class="text-sm font-medium text-fire">Khuyên dùng</span>@endif</h3>
                    <p class="mt-3 break-words text-2xl font-semibold text-white">{{ $price }}</p>
                    <p class="mt-1 text-sm text-neutral-400">{{ $tagline }}</p>
                    <ul class="mt-5 flex-1 space-y-2 text-sm text-neutral-300">
                        @foreach ($features as $feature)
                            <li class="min-w-0 break-words">{{ $feature }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ auth()->check() ? route('tickets.index') : route('login') }}" class="btn mt-6 {{ $featured ? 'btn-primary' : '' }}">
                        {{ auth()->check() ? 'Vào hệ thống' : 'Đăng nhập' }}
                    </a>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endsection

@push('scripts')
<script>
    (function () {
        const samples = {
            'LAP-7F3K9Q2': { ok: true, text: 'Còn bảo hành đến 12/02/2028 (còn 14 tháng).' },
            'PC-2B8M4X1': { ok: false, text: 'Đã hết bảo hành từ 03/09/2026. Vẫn có thể sửa có phí.' }
        };
        const form = document.getElementById('serial-form');
        const input = document.getElementById('serial');
        const button = document.getElementById('serial-submit');
        const result = document.getElementById('serial-result');
        const FAKE_DELAY_MS = 500;

        /** Hiển thị kết quả với màu theo trạng thái. */
        function show(text, color) {
            result.className = 'min-h-[1.5rem] break-words text-sm ' + color;
            result.textContent = text;
        }

        form.addEventListener('submit', function (event) {
            event.preventDefault();
            const value = input.value.trim();
            if (!value) {
                show('Vui lòng nhập số sê-ri.', 'text-red-400');
                input.focus();
                return;
            }
            button.disabled = true;
            show('Đang tra cứu…', 'text-neutral-400');
            setTimeout(function () {
                const found = window.UI.lookupSerial(value, samples);
                if (!found) {
                    show('Không tìm thấy số sê-ri "' + value + '". Kiểm tra lại hoặc tạo phiếu để nhân viên xác minh.', 'text-red-400');
                } else {
                    show(found.text, found.ok ? 'text-emerald-400' : 'text-amber-300');
                }
                button.disabled = false;
            }, FAKE_DELAY_MS);
        });

        document.querySelectorAll('[data-sample]').forEach(function (el) {
            el.addEventListener('click', function () {
                input.value = el.dataset.sample;
                form.requestSubmit();
            });
        });

        // Demo timeline
        const steps = document.querySelectorAll('#steps [data-step]');
        const bar = document.getElementById('progress-bar');
        const track = document.getElementById('progress-track');
        const note = document.getElementById('step-note');
        const LAST_STEP = steps.length - 1;
        const INITIAL_STEP = 2;

        /** Chọn bước hiện tại: cập nhật thanh, trạng thái từng nút và ghi chú. */
        function select(index) {
            const percent = Math.round((index / LAST_STEP) * 100);
            bar.style.width = percent + '%';
            track.setAttribute('aria-valuenow', percent);
            steps.forEach(function (el, i) {
                if (i === index) {
                    el.setAttribute('aria-current', 'step');
                } else {
                    el.removeAttribute('aria-current');
                }
                el.classList.toggle('text-neutral-300', i < index);
            });
            note.textContent = steps[index].querySelector('span:last-child').textContent + ': ' + steps[index].dataset.note;
        }

        steps.forEach(function (el, i) { el.addEventListener('click', function () { select(i); }); });
        select(INITIAL_STEP);
    })();
</script>
@endpush

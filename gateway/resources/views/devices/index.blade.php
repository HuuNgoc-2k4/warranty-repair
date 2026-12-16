@extends('layouts.app')
@section('title', 'Thiết bị')
@section('content')
    <div class="flex items-center gap-2 mb-3">
        <h1 class="text-xl font-semibold mr-auto">Thiết bị</h1>
        <div class="relative flex-1 max-w-xs">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">@include('layouts.partials.icon', ['name' => 'search', 'class' => 'size-4'])</span>
            <input type="search" data-filter="#device-list" placeholder="Serial hoặc tên máy" class="input pl-9" aria-label="Tìm thiết bị">
        </div>
        @can('devices.register')
            <button type="button" id="device-add" class="btn btn-primary">@include('layouts.partials.icon', ['name' => 'plus', 'class' => 'size-4']) Đăng ký</button>
        @endcan
    </div>

    <div id="device-list" class="card divide-y divide-slate-100 overflow-hidden">
        @foreach ($devices as $device)
            @php
                $start = \Illuminate\Support\Carbon::parse($device['purchase_date'])->timestamp;
                $end = \Illuminate\Support\Carbon::parse($device['expires_at'])->timestamp;
                $elapsed = min(100, max(0, round((now()->timestamp - $start) / max(1, $end - $start) * 100)));
                $daysLeft = (int) ceil(($end - now()->timestamp) / 86400);
                $timeLeft = $daysLeft <= 0 ? 'Đã hết hạn' : ($daysLeft <= 90 ? 'Còn '.$daysLeft.' ngày' : 'Còn '.round($daysLeft / 30).' tháng');
                $repairs = (int) ($device['repair_count'] ?? 0);
                $maxRepairs = (int) ($device['max_free_repairs'] ?? 3);
                $barColor = !$device['valid'] ? 'bg-red-400' : ($elapsed >= 80 ? 'bg-amber-500' : 'bg-emerald-500');
                $editData = \Illuminate\Support\Arr::only($device, ['serial', 'model', 'purchase_date', 'warranty_months', 'max_free_repairs', 'image']);
                [$badgeClass, $badgeLabel] = $device['valid'] ? ['bg-emerald-100 text-emerald-800', 'Còn bảo hành']
                    : (($device['invalid_reason'] ?? null) === 'repair_limit_reached' ? ['bg-amber-100 text-amber-800', 'Hết lượt sửa miễn phí'] : ['bg-red-100 text-red-800', 'Hết hạn']);
            @endphp
            <div data-search="{{ mb_strtolower($device['serial'].' '.$device['model']) }}" class="flex items-start md:items-center gap-3 px-4 py-3">
                @if (!empty($device['image']))
                    <img src="{{ route('devices.image', $device['serial']) }}?v={{ basename($device['image']) }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-lg object-cover bg-slate-100">
                @else
                    <span class="size-12 shrink-0 rounded-lg grid place-items-center {{ $device['valid'] ? 'bg-emerald-50 text-emerald-600' : 'bg-slate-100 text-slate-500' }}">@include('layouts.partials.icon', ['name' => 'device', 'class' => 'size-5'])</span>
                @endif
                {{-- Điện thoại: xếp dọc. Từ md: một hàng bốn cột (tên, thời hạn, lượt sửa, trạng thái), cột cố định nên mọi dòng thẳng hàng --}}
                <div class="flex-1 min-w-0 md:grid md:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)_auto_11rem] md:items-center md:gap-x-6">
                    <div class="min-w-0">
                        <div class="flex items-start justify-between gap-3">
                            <p class="font-medium break-words min-w-0">{{ $device['model'] }}</p>
                            <span class="badge shrink-0 md:hidden {{ $badgeClass }}">{{ $badgeLabel }}</span>
                        </div>
                        <p class="mt-0.5 text-xs text-slate-500 break-words">{{ $device['serial'] }}</p>
                    </div>
                    <div class="mt-3 md:mt-0 grid grid-cols-[minmax(0,1fr)_auto] gap-x-5 items-end md:contents">
                        <div>
                            <div class="flex justify-between gap-2 text-xs text-slate-500 mb-1.5">
                                <span>{{ \Illuminate\Support\Carbon::parse($device['purchase_date'])->format('d/m/Y') }} đến {{ \Illuminate\Support\Carbon::parse($device['expires_at'])->format('d/m/Y') }}</span>
                                <span class="shrink-0 {{ $daysLeft <= 0 ? 'text-red-600' : '' }}">{{ $timeLeft }}</span>
                            </div>
                            <div class="h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $barColor }}" style="width: {{ max($elapsed, 3) }}%"></div></div>
                        </div>
                        <div class="text-xs text-slate-500" title="Đã sửa {{ $repairs }}/{{ $maxRepairs }} lần miễn phí">
                            <div class="mb-1.5">Sửa miễn phí</div>
                            {{-- Thanh mini rộng cố định nên giới hạn 3 hay 20 lần cột vẫn cùng một cỡ --}}
                            <div class="flex items-center gap-2 h-1.5">
                                <div class="w-16 h-1.5 rounded-full bg-slate-100 overflow-hidden"><div class="h-full rounded-full {{ $repairs >= $maxRepairs ? 'bg-amber-500' : 'bg-indigo-500' }}" style="width: {{ $repairs > 0 ? max(8, round(min($repairs, $maxRepairs) / max(1, $maxRepairs) * 100)) : 0 }}%"></div></div>
                                <span class="font-medium whitespace-nowrap {{ $repairs >= $maxRepairs ? 'text-amber-700' : 'text-slate-700' }}">{{ $repairs }}/{{ $maxRepairs }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="hidden md:block text-right"><span class="badge {{ $badgeClass }}">{{ $badgeLabel }}</span></div>
                </div>
                @can('devices.manage')
                    <div class="flex flex-col md:flex-row shrink-0 -mr-2">
                        <button type="button" data-serial="{{ $device['serial'] }}" data-edit="{{ json_encode($editData) }}" class="icon-btn" title="Sửa" aria-label="Sửa {{ $device['model'] }}">@include('layouts.partials.icon', ['name' => 'edit'])</button>
                        <form method="POST" action="{{ route('devices.destroy', $device['serial']) }}" data-confirm="Xóa thiết bị {{ $device['model'] }}?" data-confirm-text="Thiết bị biến khỏi danh sách và không tạo được phiếu mới. Phiếu bảo hành đã tạo vẫn giữ nguyên." data-confirm-label="Xóa" data-danger>
                            @csrf
                            @method('DELETE')
                            <button class="icon-btn hover:text-red-600" title="Xóa" aria-label="Xóa {{ $device['model'] }}">@include('layouts.partials.icon', ['name' => 'trash'])</button>
                        </form>
                    </div>
                @endcan
            </div>
        @endforeach
        <p data-empty class="{{ count($devices) ? 'hidden' : '' }} px-4 py-10 text-center text-sm text-slate-500">{{ count($devices) ? 'Không có thiết bị khớp.' : 'Chưa có thiết bị nào.' }}</p>
    </div>

    @can('devices.register')
        @php $restore = collect(old())->except(['_token', 'image'])->all(); @endphp
        <x-modal id="device-form" title="Đăng ký thiết bị mới">
            <form method="POST" action="{{ route('devices.store') }}" enctype="multipart/form-data" class="flex flex-col min-h-0 flex-1">
                @csrf
                <input type="hidden" name="_method" value="POST" id="device-method">
                <div class="p-4 space-y-4 overflow-y-auto">
                    <div>
                        <label for="serial" class="label">Số serial</label>
                        <input id="serial" name="serial" required maxlength="64" value="{{ old('serial') }}" class="input">
                    </div>
                    <div>
                        <label for="model" class="label">Tên thiết bị</label>
                        <input id="model" name="model" required maxlength="255" value="{{ old('model') }}" class="input">
                    </div>
                    <div>
                        <label for="purchase_date" class="label">Ngày mua</label>
                        <input id="purchase_date" name="purchase_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('purchase_date') }}" class="input">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="warranty_months" class="label">Bảo hành (tháng)</label>
                            <div class="relative"><input id="warranty_months" name="warranty_months" type="number" inputmode="numeric" min="1" max="120" required value="{{ old('warranty_months', 12) }}" class="input pr-16"><span class="suffix">tháng</span></div>
                        </div>
                        <div>
                            <label for="max_free_repairs" class="label">Sửa miễn phí tối đa</label>
                            <div class="relative"><input id="max_free_repairs" name="max_free_repairs" type="number" inputmode="numeric" min="1" max="{{ \App\Validators\DeviceValidator::MAX_FREE_REPAIRS_LIMIT }}" required value="{{ old('max_free_repairs', 3) }}" class="input pr-14"><span class="suffix">lần</span></div>
                        </div>
                    </div>
                    <div>
                        <label for="device-image" class="label">Ảnh (jpg, png, webp, tối đa 2 MB)</label>
                        <div class="flex items-center gap-3">
                            <span id="device-preview-empty" class="size-16 shrink-0 rounded-lg grid place-items-center bg-slate-100 text-slate-400 border border-slate-200">@include('layouts.partials.icon', ['name' => 'device', 'class' => 'size-6'])</span>
                            <img id="device-preview" src="" alt="" class="hidden size-16 shrink-0 rounded-lg object-cover bg-slate-100 border border-slate-200">
                            <input id="device-image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="input">
                        </div>
                        <label id="device-reset-image-row" class="hidden mt-2 items-center gap-2 min-h-11 text-sm">
                            <input type="checkbox" name="reset_image" value="1" class="check">
                            Bỏ ảnh hiện tại
                        </label>
                    </div>
                </div>
                <div class="flex gap-2 justify-end p-4 border-t border-slate-100">
                    <button type="button" data-close class="btn">Đóng</button>
                    <button class="btn btn-primary" id="device-submit">Đăng ký</button>
                </div>
            </form>
        </x-modal>
        @push('scripts')
            <script>
                (() => {
                    const form = document.querySelector('#device-form form');
                    const preview = document.getElementById('device-preview');
                    const empty = document.getElementById('device-preview-empty');
                    const resetRow = document.getElementById('device-reset-image-row');
                    const showPreview = (src) => {
                        preview.classList.toggle('hidden', !src);
                        empty.classList.toggle('hidden', !!src);
                        if (src) { preview.src = src; }
                    };

                    // Mở form ở chế độ đăng ký (device = null) hoặc sửa, rồi phủ lại dữ liệu đã nhập nếu lần gửi trước bị trả về
                    window.openDeviceForm = (device, restore) => {
                        const editing = device !== null;
                        form.reset();
                        form.action = editing ? @json(url('/devices')) + '/' + encodeURIComponent(device.serial) : @json(route('devices.store'));
                        document.getElementById('device-method').value = editing ? 'PUT' : 'POST';
                        document.getElementById('device-form-title').textContent = editing ? 'Sửa thiết bị' : 'Đăng ký thiết bị mới';
                        document.getElementById('device-submit').textContent = editing ? 'Lưu thay đổi' : 'Đăng ký';
                        if (editing) {
                            ['serial', 'model', 'purchase_date', 'warranty_months', 'max_free_repairs'].forEach((key) => { form.elements[key].value = device[key] ?? ''; });
                        }
                        Object.entries(restore || {}).forEach(([key, value]) => {
                            const field = form.elements[key];
                            if (field && field.type !== 'file' && field.type !== 'hidden') { field.type === 'checkbox' ? field.checked = !!value : field.value = value; }
                        });
                        // Serial là khóa nên chỉ đọc khi sửa
                        form.elements.serial.readOnly = editing;
                        form.elements.serial.classList.toggle('bg-slate-50', editing);
                        form.elements.serial.classList.toggle('text-slate-500', editing);
                        syncSelects(form);
                        resetRow.classList.toggle('hidden', !(editing && device.image));
                        resetRow.classList.toggle('flex', editing && !!device.image);
                        showPreview(editing && device.image ? @json(url('/devices')) + '/' + encodeURIComponent(device.serial) + '/image?v=' + encodeURIComponent(device.image.split('/').pop()) : '');
                        openOverlay('device-form');
                    };

                    document.getElementById('device-add').addEventListener('click', () => openDeviceForm(null));
                    document.addEventListener('click', (e) => {
                        const button = e.target.closest('[data-edit][data-serial]');
                        if (button) { openDeviceForm(JSON.parse(button.dataset.edit)); }
                    });
                    document.getElementById('device-image').addEventListener('change', (e) => {
                        const file = e.target.files[0];
                        if (file) { showPreview(URL.createObjectURL(file)); }
                    });

                    @if (old('serial') !== null)
                        const failedEdit = @json(old('_method')) === 'PUT';
                        const failedDevice = failedEdit ? JSON.parse(document.querySelector('[data-serial="' + CSS.escape(@json(old('serial'))) + '"]')?.dataset.edit ?? 'null') : null;
                        openDeviceForm(failedDevice, {!! json_encode($restore) !!});
                    @endif
                })();
            </script>
        @endpush
    @endcan
@endsection

@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@section('title', 'Kho')
@php
    // Dữ liệu người dùng đã nhập ở lần gửi bị trả về, để phủ lại vào popup
    $maxStock = max(1, collect($parts)->max('available') ?? 1);
    $outCount = collect($parts)->where('available', 0)->count();
    $lowCount = collect($parts)->filter(fn ($part) => !empty($part['is_low_stock']) && $part['available'] > 0)->count();
    $restore = collect(old())->except(['_token', '_method', 'part_id', 'image'])->all();
    // Ảnh mẫu theo loại, dùng để xem trước khi linh kiện chưa có ảnh riêng
    $sampleImages = collect(PartType::cases())->mapWithKeys(fn ($case) => [$case->value => PartType::imageUrl(['id' => 0, 'type' => $case->value])])->all() + ['' => PartType::imageUrl(['id' => 0])];
@endphp
@section('content')
    <div class="flex items-center gap-2 mb-3">
        <h1 class="text-xl font-semibold mr-auto">Kho</h1>
        <div class="relative flex-1 max-w-xs">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">@include('layouts.partials.icon', ['name' => 'search', 'class' => 'size-4'])</span>
            <input type="search" data-filter="#part-list" placeholder="Tên, hãng, loại" class="input pl-9" aria-label="Tìm linh kiện">
        </div>
        @can('inventory.manage')
            <button type="button" id="part-add" class="btn btn-primary">@include('layouts.partials.icon', ['name' => 'plus', 'class' => 'size-4']) Thêm</button>
        @endcan
    </div>

    @if (count($parts))
        {{-- Ba thẻ thống kê cũng là bộ lọc: bấm để chỉ hiện nhóm đó, bấm "Tổng" hoặc bấm lại để bỏ lọc --}}
        <div class="grid grid-cols-3 gap-3 mb-3">
            @foreach ([['', 'Tổng', count($parts), 'box', 'bg-indigo-50 text-indigo-600'], ['low', 'Sắp hết', $lowCount, 'alert', 'bg-amber-50 text-amber-600'], ['out', 'Hết hàng', $outCount, 'x', 'bg-red-50 text-red-600']] as [$key, $label, $value, $icon, $tone])
                <button type="button" data-status-filter="{{ $key }}" aria-pressed="false" class="card p-3 flex items-center gap-3 min-w-0 min-h-14 text-left hover:border-slate-300 hover:bg-slate-50 transition focus-visible:outline-none focus-visible:ring-4 focus-visible:ring-indigo-100 aria-pressed:border-indigo-500 aria-pressed:ring-2 aria-pressed:ring-indigo-100">
                    <span class="size-9 shrink-0 rounded-full hidden min-[480px]:grid place-items-center {{ $tone }}">@include('layouts.partials.icon', ['name' => $icon, 'class' => 'size-4'])</span>
                    <span class="min-w-0"><span class="block text-xl font-semibold leading-tight">{{ $value }}</span><span class="block text-xs text-slate-500">{{ $label }}</span></span>
                </button>
            @endforeach
        </div>
    @endif

    <div id="part-list" class="card divide-y divide-slate-100 overflow-hidden">
        @foreach ($parts as $part)
            @php
                $typeLabel = PartType::tryFrom((string) ($part['type'] ?? ''))?->label();
                $status = $part['available'] === 0 ? 'out' : (!empty($part['is_low_stock']) ? 'low' : 'ok');
            @endphp
            <div data-status="{{ $status }}" data-search="{{ mb_strtolower($part['name'].' '.($part['brand'] ?? '').' '.$typeLabel) }}" class="flex items-center gap-1 pr-1">
                {{-- Bấm vào dòng để xem lịch sử xuất nhập --}}
                <button type="button" data-history="{{ $part['id'] }}" data-url="{{ route('inventory.movements', $part['id']) }}" data-name="{{ $part['name'] }}" class="flex-1 min-w-0 flex items-center gap-3 pl-4 py-3 min-h-16 text-left hover:bg-slate-50">
                    <img src="{{ PartType::imageUrl($part) }}" alt="" loading="lazy" class="size-12 shrink-0 rounded-lg object-cover bg-slate-100">
                    <span class="flex-1 min-w-0">
                        <span class="block font-medium break-words">{{ $part['name'] }}</span>
                        <span class="block text-xs text-slate-500 break-words">{{ $part['brand'] ?? '' }}@if ($typeLabel) · {{ $typeLabel }}@endif · {{ number_format($part['price'] ?? 0, 0, ',', '.') }} ₫</span>
                        <span class="mt-1.5 block h-1.5 max-w-48 rounded-full bg-slate-100 overflow-hidden"><span class="block h-full rounded-full {{ $part['available'] === 0 ? 'bg-red-500' : (!empty($part['is_low_stock']) ? 'bg-amber-500' : 'bg-emerald-500') }}" style="width: {{ $part['available'] === 0 ? 0 : max(4, round($part['available'] / $maxStock * 100)) }}%"></span></span>
                    </span>
                    @if ($part['available'] === 0)
                        <span class="badge bg-red-100 text-red-800">Hết hàng</span>
                    @elseif (!empty($part['is_low_stock']))
                        <span class="badge bg-amber-100 text-amber-800">Sắp hết · còn {{ $part['available'] }}</span>
                    @else
                        <span class="badge bg-slate-100 text-slate-700">Còn {{ $part['available'] }}</span>
                    @endif
                </button>
                @can('inventory.manage')
                    <button type="button" data-part-id="{{ $part['id'] }}" data-edit='@json($part)' class="icon-btn" title="Sửa" aria-label="Sửa {{ $part['name'] }}">@include('layouts.partials.icon', ['name' => 'edit'])</button>
                    <form method="POST" action="{{ route('inventory.destroy', $part['id']) }}" data-confirm="Xoá {{ $part['name'] }} khỏi danh mục?" data-confirm-text="Các phiếu bảo hành đang dùng linh kiện này không bị ảnh hưởng." data-confirm-label="Xoá" data-danger>
                        @csrf
                        @method('DELETE')
                        <button class="icon-btn hover:text-red-600" title="Xoá" aria-label="Xoá {{ $part['name'] }}">@include('layouts.partials.icon', ['name' => 'trash'])</button>
                    </form>
                @endcan
            </div>
        @endforeach
        <p data-empty class="{{ count($parts) ? 'hidden' : '' }} px-4 py-10 text-center text-sm text-slate-500">{{ count($parts) ? 'Không có linh kiện khớp.' : 'Chưa có linh kiện nào.' }}</p>
    </div>

    <x-modal id="part-history" title="Lịch sử xuất nhập" :drawer="true">
        <div id="part-history-body" class="overflow-y-auto flex-1"></div>
    </x-modal>

    @can('inventory.manage')
        <x-modal id="stock-in" title="Nhập thêm linh kiện">
            <form method="POST" action="" id="stock-in-form" class="flex flex-col min-h-0 flex-1">
                @csrf
                <div class="p-4 space-y-4 overflow-y-auto">
                    <div class="rounded-lg bg-slate-50 border border-slate-200 px-3.5 py-2.5">
                        <p id="stock-in-name" class="font-medium break-words"></p>
                        <p class="text-xs text-slate-500">Hiện còn <b id="stock-in-current"></b></p>
                    </div>
                    <div>
                        <label for="stock-in-quantity" class="label">Số lượng nhập thêm</label>
                        <input id="stock-in-quantity" name="quantity" type="number" inputmode="numeric" min="1" max="{{ \App\Validators\PartValidator::MAX_STOCK }}" step="1" required class="input">
                        <p class="hint">Sau khi nhập: còn <b id="stock-in-after"></b></p>
                    </div>
                    <div>
                        <label for="stock-in-note" class="label">Ghi chú</label>
                        <input id="stock-in-note" name="note" maxlength="255" placeholder="Nhà cung cấp, số phiếu nhập (không bắt buộc)" class="input">
                    </div>
                </div>
                <div class="flex gap-2 justify-end p-4 border-t border-slate-100">
                    <button type="button" data-close class="btn">Đóng</button>
                    <button class="btn btn-primary">Nhập kho</button>
                </div>
            </form>
        </x-modal>

        <x-modal id="part-form" title="Thêm linh kiện">
            <form method="POST" action="{{ route('inventory.store') }}" enctype="multipart/form-data" class="flex flex-col min-h-0 flex-1">
                @csrf
                <input type="hidden" name="_method" value="POST" id="part-method">
                <input type="hidden" name="part_id" value="" id="part-id">
                <div class="p-4 space-y-4 overflow-y-auto">
                    <div>
                        <label for="name" class="label">Tên linh kiện</label>
                        <input id="name" name="name" required maxlength="255" class="input">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="brand" class="label">Hãng</label>
                            <input id="brand" name="brand" maxlength="255" class="input">
                        </div>
                        <div>
                            <label for="type" class="label">Loại</label>
                            <select id="type" name="type" required class="input">
                                <option value="">Chọn loại</option>
                                @foreach (PartType::cases() as $case)
                                    <option value="{{ $case->value }}">{{ $case->label() }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="price" class="label">Giá (₫)</label>
                            <div class="relative"><input id="price" name="price" type="number" inputmode="numeric" min="0" step="1" required class="input pr-10"><span class="suffix">₫</span></div>
                        </div>
                        <div data-create-only>
                            <label for="available" class="label">Số lượng ban đầu</label>
                            <input id="available" name="available" type="number" inputmode="numeric" min="0" step="1" value="0" class="input">
                        </div>
                        <div data-edit-only class="hidden">
                            <label for="stock_delta" class="label">Kiểm kê lệch (hiện còn <span id="part-available"></span>)</label>
                            <input id="stock_delta" name="stock_delta" type="number" inputmode="numeric" step="1" placeholder="Ví dụ -2 nếu thiếu 2 cái" class="input">
                        </div>
                    </div>
                    <div>
                        <label for="low_stock_threshold" class="label">Báo sắp hết khi tồn từ mức này trở xuống</label>
                        <input id="low_stock_threshold" name="low_stock_threshold" type="number" inputmode="numeric" min="0" step="1" value="5" class="input">
                    </div>
                    <div>
                        <label for="description" class="label">Mô tả</label>
                        <input id="description" name="description" maxlength="255" class="input">
                    </div>
                    <div>
                        <label for="image" class="label">Ảnh (jpg, png, webp, tối đa 2 MB)</label>
                        <div class="flex items-center gap-3">
                            <img id="image-preview" src="" alt="" class="size-16 shrink-0 rounded-lg object-cover bg-slate-100 border border-slate-200">
                            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="input">
                        </div>
                        <label data-edit-only id="reset-image-row" class="hidden mt-2 items-center gap-2 min-h-11 text-sm">
                            <input type="checkbox" name="reset_image" value="1" class="check">
                            Bỏ ảnh hiện tại, dùng ảnh mẫu
                        </label>
                    </div>
                </div>
                <div class="flex gap-2 justify-end p-4 border-t border-slate-100">
                    <button type="button" data-close class="btn">Đóng</button>
                    <button class="btn btn-primary" id="part-submit">Thêm linh kiện</button>
                </div>
            </form>
        </x-modal>
    @endcan
@endsection
@push('scripts')
<script>
    // Drawer lịch sử: tải HTML từ server khi mở, không giữ cache để số liệu luôn mới
    const historyBody = document.getElementById('part-history-body');
    window.openHistory = async (button) => {
        historyBody.innerHTML = '<p class="p-4 text-sm text-slate-500">Đang tải...</p>';
        openOverlay('part-history');
        try {
            const response = await fetch(button.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            historyBody.innerHTML = await response.text();
        } catch (e) {
            historyBody.innerHTML = '<p class="p-4 text-sm text-red-700">Không tải được lịch sử, thử lại sau.</p>';
        }
    };
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-history]');
        if (button) { openHistory(button); }
    });

    // Thẻ thống kê lọc theo trạng thái, kết hợp với ô tìm kiếm. Bấm lại thẻ đang chọn thì bỏ lọc.
    const partList = document.getElementById('part-list');
    const statusCards = document.querySelectorAll('[data-status-filter]');
    const setStatusFilter = (key) => {
        partList.dataset.status = key;
        statusCards.forEach((card) => card.setAttribute('aria-pressed', String(key !== '' && card.dataset.statusFilter === key)));
        applyListFilter(partList);
    };
    statusCards.forEach((card) => card.addEventListener('click', () => {
        setStatusFilter(card.dataset.statusFilter === partList.dataset.status ? '' : card.dataset.statusFilter);
    }));

    const openedPart = new URLSearchParams(location.search).get('part');
    if (openedPart) { document.querySelector('[data-history="' + CSS.escape(openedPart) + '"]')?.click(); }
</script>
@can('inventory.manage')
<script>
    const form = document.querySelector('#part-form form');
    const preview = document.getElementById('image-preview');
    const sampleImages = {!! json_encode($sampleImages) !!};
    // Chưa có ảnh riêng thì xem trước ảnh mẫu theo loại (chưa chọn loại thì ảnh chung)
    let hasOwnImage = false;
    const showSample = () => { preview.src = sampleImages[form.elements.type.value] || sampleImages['']; };

    // Mở form ở chế độ thêm (part = null) hoặc sửa, rồi phủ lại dữ liệu người dùng đã nhập nếu lần gửi trước bị trả về
    window.openPartForm = (part, restore) => {
        const editing = part !== null;
        form.reset();
        form.action = editing ? @json(url('/inventory')) + '/' + part.id : @json(route('inventory.store'));
        document.getElementById('part-method').value = editing ? 'PUT' : 'POST';
        document.getElementById('part-id').value = editing ? part.id : '';
        document.getElementById('part-form-title').textContent = editing ? 'Sửa linh kiện #' + part.id : 'Thêm linh kiện';
        document.getElementById('part-submit').textContent = editing ? 'Lưu thay đổi' : 'Thêm linh kiện';
        form.querySelectorAll('[data-edit-only]').forEach((el) => el.classList.toggle('hidden', !editing));
        form.querySelectorAll('[data-create-only]').forEach((el) => el.classList.toggle('hidden', editing));
        document.getElementById('reset-image-row').classList.toggle('hidden', !(editing && part.image));
        if (editing) {
            ['name', 'brand', 'type', 'price', 'low_stock_threshold', 'description'].forEach((key) => { form.elements[key].value = part[key] ?? ''; });
            document.getElementById('part-available').textContent = part.available;
        }
        Object.entries(restore || {}).forEach(([key, value]) => {
            const field = form.elements[key];
            if (field && field.type !== 'file' && field.type !== 'hidden') { field.type === 'checkbox' ? field.checked = !!value : field.value = value; }
        });
        syncSelects(form);
        hasOwnImage = editing && !!part.image;
        if (hasOwnImage) { preview.src = @json(url('/inventory')) + '/' + part.id + '/image?v=' + encodeURIComponent(part.image.split('/').pop()); } else { showSample(); }
        openOverlay('part-form');
    };
    document.getElementById('part-add').addEventListener('click', () => openPartForm(null));
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-edit]');
        if (button) { openPartForm(JSON.parse(button.dataset.edit)); }
    });
    // Nhập thêm: nút nằm trong drawer lịch sử (HTML tải bằng fetch) nên bắt sự kiện ở document
    const stockInForm = document.getElementById('stock-in-form');
    const stockInQuantity = document.getElementById('stock-in-quantity');
    const stockInAfter = document.getElementById('stock-in-after');
    let stockInCurrent = 0;
    const showStockAfter = () => { stockInAfter.textContent = stockInCurrent + (parseInt(stockInQuantity.value, 10) || 0); };
    document.addEventListener('click', (e) => {
        const button = e.target.closest('[data-stock-in]');
        if (!button) { return; }
        stockInForm.reset();
        stockInForm.action = @json(url('/inventory')) + '/' + button.dataset.id + '/stock-in';
        stockInCurrent = parseInt(button.dataset.available, 10) || 0;
        document.getElementById('stock-in-name').textContent = button.dataset.name;
        document.getElementById('stock-in-current').textContent = stockInCurrent;
        showStockAfter();
        openOverlay('stock-in');
    });
    stockInQuantity.addEventListener('input', showStockAfter);

    document.getElementById('image').addEventListener('change', (e) => {
        const file = e.target.files[0];
        hasOwnImage = !!file || hasOwnImage;
        if (file) { preview.src = URL.createObjectURL(file); }
    });
    form.elements.type.addEventListener('change', () => { if (!hasOwnImage) { showSample(); } });

    @if (old('name') !== null)
        const failedPartId = @json(old('part_id'));
        const failedPart = failedPartId ? JSON.parse(document.querySelector('[data-part-id="' + failedPartId + '"]')?.dataset.edit ?? 'null') : null;
        openPartForm(failedPart, {!! json_encode($restore) !!});
    @endif
</script>
@endcan
@endpush

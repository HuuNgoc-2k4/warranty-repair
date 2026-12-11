@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@php
    $editing = $part !== null;
    $preview = PartType::imageUrl(['id' => $part['id'] ?? 0, 'image' => $part['image'] ?? null, 'type' => old('type', $part['type'] ?? '')]);
@endphp
@section('title', $editing ? 'Sửa linh kiện' : 'Thêm linh kiện')
@section('content')
    <a class="back-link" href="{{ route('inventory.index') }}">&larr; Kho linh kiện</a>
    <div class="page-head mt-2">
        <div class="min-w-0">
            <h1 class="page-title">{{ $editing ? 'Sửa linh kiện' : 'Thêm linh kiện' }}</h1>
        </div>
        @if ($editing)<span class="badge badge-muted">#{{ $part['id'] }}</span>@endif
    </div>
    <form class="grid items-start gap-6 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]" method="POST" action="{{ $editing ? route('inventory.update', $part['id']) : route('inventory.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="grid gap-6">
            <section class="panel form-stack" aria-labelledby="part-info">
                <h2 class="panel-title" id="part-info">Thông tin linh kiện</h2>
                <div>
                    <label class="label" for="name">Tên linh kiện</label>
                    <input id="name" name="name" class="input" maxlength="255" required value="{{ old('name', $part['name'] ?? '') }}">
                </div>
                <div class="form-grid">
                    <div><label class="label" for="brand">Hãng</label>
                        <input id="brand" name="brand" class="input" maxlength="255" value="{{ old('brand', $part['brand'] ?? '') }}">
                    </div>
                    <div><label class="label" for="type">Loại linh kiện</label>
                        <select id="type" name="type" class="input" required>
                            <option value="" data-image="{{ asset('images/parts/'.PartType::PLACEHOLDER_IMAGE) }}">Chọn loại linh kiện</option>
                            @foreach (PartType::cases() as $case)
                                <option value="{{ $case->value }}" data-image="{{ asset('images/parts/'.$case->sampleImage()) }}" @selected(old('type', $part['type'] ?? '') === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div><label class="label" for="description">Mô tả</label>
                    <textarea id="description" name="description" class="input" maxlength="255" rows="3">{{ old('description', $part['description'] ?? '') }}</textarea>
                </div>
            </section>
            <section class="panel form-stack" aria-labelledby="part-stock">
                <h2 class="panel-title" id="part-stock">Giá và tồn kho</h2>
                <div class="form-grid">
                    <div><label class="label" for="price">Giá (₫)</label>
                        <input id="price" name="price" type="number" class="input" inputmode="numeric" min="0" step="1" required value="{{ old('price', $part['price'] ?? '') }}">
                    </div>
                    @if ($editing)
                        <div><label class="label" for="stock_delta">Điều chỉnh kho <small class="text-neutral-400">(hiện còn {{ $part['available'] }})</small></label>
                            <input id="stock_delta" name="stock_delta" type="number" class="input" step="1" placeholder="0" value="{{ old('stock_delta') }}" aria-describedby="stock-help">
                            <small class="hint" id="stock-help">Nhập số dương để nhập thêm, số âm để xuất bớt.</small>
                        </div>
                    @else
                        <div><label class="label" for="available">Số lượng ban đầu</label>
                            <input id="available" name="available" type="number" class="input" inputmode="numeric" min="0" step="1" required value="{{ old('available', 0) }}">
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <section class="panel form-stack" aria-labelledby="part-media-title">
            <h2 class="panel-title" id="part-media-title">Ảnh linh kiện</h2>
            <div class="rounded-lg border border-line bg-ink p-3"><img id="image-preview" class="mx-auto h-44 w-full max-w-full object-contain" src="{{ $preview }}" alt="Ảnh xem trước của linh kiện"></div>
            <div><label class="label" for="image">{{ $editing ? 'Đổi ảnh' : 'Chọn ảnh' }}</label>
                <input id="image" name="image" type="file" class="input file:mr-3 file:rounded file:border-0 file:bg-raised file:px-3 file:py-1 file:text-white" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
                <small class="hint" id="image-help">JPG, PNG hoặc WebP, tối đa 2 MB.</small>
            </div>
            @if (!empty($part['image']))
                <label class="flex min-h-[44px] cursor-pointer items-center gap-3 text-sm"><input type="checkbox" name="reset_image" value="1" class="h-5 w-5 accent-[#ff6a2b]" @checked(old('reset_image'))> Dùng ảnh mẫu theo loại</label>
            @endif
        </section>
        <div class="flex flex-wrap justify-end gap-3 border-t border-line pt-5 lg:col-span-2">
            <a class="btn" href="{{ route('inventory.index') }}">Hủy</a>
            <button class="btn btn-primary">{{ $editing ? 'Lưu thay đổi' : 'Thêm linh kiện' }}</button>
        </div>
    </form>
@endsection
@push('scripts')
<script>
    const upload = document.querySelector('#image');
    const preview = document.querySelector('#image-preview');
    const resetImage = document.querySelector('[name="reset_image"]');
    const partType = document.querySelector('#type');
    const original = preview.src;
    let objectUrl;
    function refreshImage() {
        if (objectUrl) URL.revokeObjectURL(objectUrl);
        objectUrl = upload.files[0] ? URL.createObjectURL(upload.files[0]) : null;
        const fallback = partType.selectedOptions[0]?.dataset.image;
        preview.src = objectUrl || (resetImage && !resetImage.checked ? original : fallback) || original;
    }
    upload.addEventListener('change', () => {
        if (resetImage && upload.files.length) resetImage.checked = false;
        refreshImage();
    });
    resetImage?.addEventListener('change', () => {
        if (resetImage.checked) upload.value = '';
        refreshImage();
    });
    partType.addEventListener('change', refreshImage);
    refreshImage();
</script>
@endpush

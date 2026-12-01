@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@php
    $editing = $part !== null;
    $preview = PartType::imageUrl(['id' => $part['id'] ?? 0, 'image' => $part['image'] ?? null, 'type' => old('type', $part['type'] ?? '')]);
@endphp
@section('title', $editing ? 'Sửa linh kiện' : 'Thêm linh kiện')
@section('content')
    <a class="part-back" href="{{ route('inventory.index') }}">← Kho linh kiện</a>
    <div class="part-heading"><h1>{{ $editing ? 'Sửa linh kiện' : 'Thêm linh kiện' }}</h1>
        @if ($editing)<span class="part-id">#{{ $part['id'] }}</span>@endif
    </div>
    <form class="part-editor" method="POST" action="{{ $editing ? route('inventory.update', $part['id']) : route('inventory.store') }}" enctype="multipart/form-data">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="part-fields">
            <section class="panel stack" aria-labelledby="part-info">
                <h2 id="part-info">Thông tin linh kiện</h2>
                <div>
                    <label for="name">Tên linh kiện</label>
                    <input id="name" name="name" maxlength="255" required value="{{ old('name', $part['name'] ?? '') }}">
                </div>
                <div class="field-grid">
                    <div><label for="brand">Hãng</label>
                        <input id="brand" name="brand" maxlength="255" value="{{ old('brand', $part['brand'] ?? '') }}">
                    </div>
                    <div><label for="type">Loại linh kiện</label>
                        <select id="type" name="type" required>
                            <option value="" data-image="{{ asset('images/parts/'.PartType::PLACEHOLDER_IMAGE) }}">Chọn loại linh kiện</option>
                            @foreach (PartType::cases() as $case)
                                <option value="{{ $case->value }}" data-image="{{ asset('images/parts/'.$case->sampleImage()) }}" @selected(old('type', $part['type'] ?? '') === $case->value)>{{ $case->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div><label for="description">Mô tả</label>
                    <textarea id="description" name="description" maxlength="255" rows="3">{{ old('description', $part['description'] ?? '') }}</textarea>
                </div>
            </section>
            <section class="panel stack" aria-labelledby="part-stock">
                <h2 id="part-stock">Giá và tồn kho</h2>
                <div class="field-grid">
                    <div><label for="price">Giá (₫)</label>
                        <input id="price" name="price" type="number" inputmode="numeric" min="0" step="1" required value="{{ old('price', $part['price'] ?? '') }}">
                    </div>
                    @if ($editing)
                        <div><label for="stock_delta">Điều chỉnh kho <small>(hiện còn {{ $part['available'] }})</small></label>
                            <input id="stock_delta" name="stock_delta" type="number" step="1" placeholder="0" value="{{ old('stock_delta') }}" aria-describedby="stock-help">
                            <small id="stock-help">Nhập số dương để nhập thêm, số âm để xuất bớt.</small>
                        </div>
                    @else
                        <div><label for="available">Số lượng ban đầu</label>
                            <input id="available" name="available" type="number" inputmode="numeric" min="0" step="1" required value="{{ old('available', 0) }}">
                        </div>
                    @endif
                </div>
            </section>
        </div>
        <section class="panel stack part-media" aria-labelledby="part-media-title">
            <h2 id="part-media-title">Ảnh linh kiện</h2>
            <div class="part-photo"><img id="image-preview" src="{{ $preview }}" alt="Ảnh xem trước của linh kiện"></div>
            <div><label for="image">{{ $editing ? 'Đổi ảnh' : 'Chọn ảnh' }}</label>
                <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" aria-describedby="image-help">
                <small id="image-help">JPG, PNG hoặc WebP, tối đa 2 MB.</small>
            </div>
            @if (!empty($part['image']))
                <label class="part-check"><input type="checkbox" name="reset_image" value="1" @checked(old('reset_image'))> Dùng ảnh mẫu theo loại</label>
            @endif
        </section>
        <div class="part-buttons">
            <a class="btn" href="{{ route('inventory.index') }}">Hủy</a>
            <button class="primary">{{ $editing ? 'Lưu thay đổi' : 'Thêm linh kiện' }}</button>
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

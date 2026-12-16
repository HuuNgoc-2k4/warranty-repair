@php use App\Enums\PartType; @endphp
@extends('layouts.app')
@php
    $editing = $part !== null;
    $input = 'w-full min-h-11 rounded border border-gray-300 px-3 py-2 bg-white';
    $label = 'block text-sm font-medium mb-1';
@endphp
@section('title', $editing ? 'Sửa linh kiện' : 'Thêm linh kiện')
@section('content')
    <h1 class="text-xl font-semibold mb-4">{{ $editing ? 'Sửa linh kiện #'.$part['id'] : 'Thêm linh kiện' }}</h1>
    <form method="POST" action="{{ $editing ? route('inventory.update', $part['id']) : route('inventory.store') }}" enctype="multipart/form-data" class="bg-white rounded-lg shadow p-4 w-full max-w-xl space-y-4">
        @csrf
        @if ($editing)
            @method('PUT')
        @endif
        <div>
            <label for="name" class="{{ $label }}">Tên linh kiện</label>
            <input id="name" name="name" required maxlength="255" value="{{ old('name', $part['name'] ?? '') }}" class="{{ $input }}">
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="brand" class="{{ $label }}">Hãng</label>
                <input id="brand" name="brand" maxlength="255" value="{{ old('brand', $part['brand'] ?? '') }}" class="{{ $input }}">
            </div>
            <div>
                <label for="type" class="{{ $label }}">Loại linh kiện</label>
                <select id="type" name="type" required class="{{ $input }}">
                    <option value="">-- Chọn loại --</option>
                    @foreach (PartType::cases() as $case)
                        <option value="{{ $case->value }}" @selected(old('type', $part['type'] ?? '') === $case->value)>{{ $case->label() }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label for="price" class="{{ $label }}">Giá (₫)</label>
                <input id="price" name="price" type="number" inputmode="numeric" min="0" step="1" required value="{{ old('price', $part['price'] ?? '') }}" class="{{ $input }}">
            </div>
            <div>
                @if ($editing)
                    <label for="stock_delta" class="{{ $label }}">Điều chỉnh kho (hiện còn {{ $part['available'] }})</label>
                    <input id="stock_delta" name="stock_delta" type="number" inputmode="numeric" step="1" placeholder="+5 nhập thêm, -2 xuất bớt" value="{{ old('stock_delta') }}" class="{{ $input }}">
                @else
                    <label for="available" class="{{ $label }}">Số lượng ban đầu</label>
                    <input id="available" name="available" type="number" inputmode="numeric" min="0" step="1" required value="{{ old('available', 0) }}" class="{{ $input }}">
                @endif
            </div>
        </div>
        <div>
            <label for="image" class="{{ $label }}">Ảnh linh kiện</label>
            <input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp" class="{{ $input }}">
            <p class="text-xs text-gray-500 mt-1">jpg, png hoặc webp, tối đa 2 MB. Không chọn ảnh thì dùng ảnh mẫu theo loại linh kiện.</p>
            <img id="image-preview" src="{{ PartType::imageUrl(['id' => $part['id'] ?? 0, 'image' => $part['image'] ?? null, 'type' => old('type', $part['type'] ?? null)]) }}" alt="" class="mt-2 w-28 max-w-full aspect-square object-cover rounded bg-gray-100">
            @if (!empty($part['image']))
                <label class="mt-2 flex items-center gap-2 min-h-11 text-sm">
                    <input type="checkbox" name="reset_image" value="1" @checked(old('reset_image')) class="size-5">
                    Bỏ ảnh hiện tại, dùng ảnh mẫu
                </label>
            @endif
        </div>
        <div>
            <label for="low_stock_threshold" class="{{ $label }}">Cảnh báo sắp hết khi tồn từ mức này trở xuống</label>
            <input id="low_stock_threshold" name="low_stock_threshold" type="number" inputmode="numeric" min="0" step="1" value="{{ old('low_stock_threshold', $part['low_stock_threshold'] ?? 5) }}" class="{{ $input }}">
        </div>
        <div>
            <label for="description" class="{{ $label }}">Mô tả</label>
            <input id="description" name="description" maxlength="255" value="{{ old('description', $part['description'] ?? '') }}" class="{{ $input }}">
        </div>
        <div class="flex flex-col-reverse sm:flex-row gap-2">
            <a href="{{ route('inventory.index') }}" class="inline-flex items-center justify-center min-h-11 px-4 rounded border border-gray-300 hover:bg-gray-100">Huỷ</a>
            <button class="min-h-11 px-4 rounded bg-indigo-600 text-white hover:bg-indigo-700">{{ $editing ? 'Lưu thay đổi' : 'Thêm linh kiện' }}</button>
        </div>
    </form>
@endsection
@push('scripts')
<script>
    // Xem trước ảnh vừa chọn ngay trên trình duyệt, chưa upload
    document.getElementById('image').addEventListener('change', function () {
        if (this.files[0]) {
            document.getElementById('image-preview').src = URL.createObjectURL(this.files[0]);
        }
    });
</script>
@endpush

@extends('layouts.app')
@section('title', 'Thiết bị')
@php
    $input = 'w-full min-h-11 rounded border border-gray-300 px-3 py-2 bg-white';
    $label = 'block text-sm font-medium mb-1';
@endphp
@section('content')
    <h1 class="text-xl font-semibold mb-4">Thiết bị đã đăng ký</h1>

    <div class="bg-white rounded-lg shadow overflow-x-auto mb-6">
        <table class="min-w-full text-sm">
            <thead class="bg-gray-50 text-left text-gray-600">
            <tr>
                <th class="px-3 py-2">Serial</th>
                <th class="px-3 py-2">Thiết bị</th>
                <th class="px-3 py-2">Ngày mua</th>
                <th class="px-3 py-2">Hết hạn</th>
                <th class="px-3 py-2">Đã sửa</th>
                <th class="px-3 py-2">Bảo hành</th>
            </tr>
            </thead>
            <tbody class="divide-y">
            @forelse ($devices as $device)
                <tr>
                    <td class="px-3 py-2 break-words">{{ $device['serial'] }}</td>
                    <td class="px-3 py-2 break-words">{{ $device['model'] }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $device['purchase_date'] }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $device['expires_at'] }}</td>
                    <td class="px-3 py-2 whitespace-nowrap">{{ $device['repair_count'] ?? 0 }}/{{ $device['max_free_repairs'] ?? 3 }}</td>
                    <td class="px-3 py-2">
                        @if ($device['valid'])
                            <span class="text-green-700">Còn bảo hành</span>
                        @elseif (($device['invalid_reason'] ?? null) === 'repair_limit_reached')
                            <span class="text-amber-700">Hết lượt sửa miễn phí</span>
                        @else
                            <span class="text-red-600">Hết hạn</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-3 py-6 text-center text-gray-500">Chưa có thiết bị nào.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    @can('devices.register')
        <form method="POST" action="{{ route('devices.store') }}" class="bg-white rounded-lg shadow p-4 w-full max-w-xl space-y-4">
            @csrf
            <h2 class="font-semibold">Đăng ký thiết bị mới</h2>
            <div>
                <label for="serial" class="{{ $label }}">Số serial</label>
                <input id="serial" name="serial" required maxlength="64" value="{{ old('serial') }}" class="{{ $input }}">
                @error('serial') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="model" class="{{ $label }}">Tên thiết bị</label>
                <input id="model" name="model" required maxlength="255" value="{{ old('model') }}" class="{{ $input }}">
                @error('model') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="purchase_date" class="{{ $label }}">Ngày mua</label>
                    <input id="purchase_date" name="purchase_date" type="date" required max="{{ now()->toDateString() }}" value="{{ old('purchase_date') }}" class="{{ $input }}">
                    @error('purchase_date') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="warranty_months" class="{{ $label }}">Bảo hành (tháng)</label>
                    <input id="warranty_months" name="warranty_months" type="number" inputmode="numeric" min="1" max="120" required value="{{ old('warranty_months', 12) }}" class="{{ $input }}">
                    @error('warranty_months') <p class="text-sm text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>
            <button class="w-full sm:w-auto px-4 min-h-11 rounded bg-indigo-600 text-white hover:bg-indigo-700">Đăng ký</button>
        </form>
    @endcan
@endsection

<?php

namespace App\Validators;

use App\Enums\PartType;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PartValidator
{
    public const MAX_STOCK = 100000;

    public const MAX_PRICE = 100000000;

    public const MAX_IMAGE_KB = 2048;

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function storeValidator(array $input)
    {
        return Validator::make($input, $this->infoRules() + [
            'available' => 'required|integer|min:0|max:'.self::MAX_STOCK
        ], $this->messages());
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function updateValidator(array $input)
    {
        return Validator::make($input, $this->infoRules() + [
            'stock_delta' => 'nullable|integer|between:-'.self::MAX_STOCK.','.self::MAX_STOCK
        ], $this->messages());
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function stockInValidator(array $input)
    {
        return Validator::make($input, [
            'quantity' => 'required|integer|min:1|max:'.self::MAX_STOCK,
            'note' => 'nullable|string|max:255'
        ], $this->messages());
    }

    /**
     * @return array<string, mixed>
     */
    protected function infoRules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'type' => ['required', Rule::in(array_column(PartType::cases(), 'value'))],
            'brand' => 'nullable|string|max:255',
            'price' => 'required|integer|min:0|max:'.self::MAX_PRICE,
            'low_stock_threshold' => 'nullable|integer|min:0|max:'.self::MAX_STOCK,
            // Không nhận SVG tải lên vì SVG có thể chứa script
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.self::MAX_IMAGE_KB,
            'reset_image' => 'nullable|boolean',
            'description' => 'nullable|string|max:255'
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'name.required' => 'Vui lòng nhập tên linh kiện.',
            'price.required' => 'Vui lòng nhập giá.',
            'price.integer' => 'Giá phải là số nguyên (VND).',
            'price.min' => 'Giá không được âm.',
            'price.max' => 'Giá quá lớn.',
            'type.required' => 'Vui lòng chọn loại linh kiện.',
            'type.in' => 'Loại linh kiện không hợp lệ.',
            'image.image' => 'File tải lên phải là ảnh.',
            'image.mimes' => 'Ảnh chỉ nhận định dạng jpg, png hoặc webp.',
            'image.max' => 'Ảnh tối đa 2 MB.',
            'image.uploaded' => 'Tải ảnh lên thất bại (có thể quá 2 MB).',
            'low_stock_threshold.integer' => 'Ngưỡng cảnh báo phải là số nguyên.',
            'low_stock_threshold.min' => 'Ngưỡng cảnh báo không được âm.',
            'low_stock_threshold.max' => 'Ngưỡng cảnh báo quá lớn.',
            'available.required' => 'Vui lòng nhập số lượng ban đầu.',
            'available.integer' => 'Số lượng phải là số nguyên.',
            'available.min' => 'Số lượng không được âm.',
            'available.max' => 'Số lượng quá lớn.',
            'quantity.required' => 'Vui lòng nhập số lượng nhập thêm.',
            'quantity.integer' => 'Số lượng nhập thêm phải là số nguyên.',
            'quantity.min' => 'Số lượng nhập thêm phải từ 1 trở lên.',
            'quantity.max' => 'Số lượng nhập thêm quá lớn.',
            'note.max' => 'Ghi chú tối đa 255 ký tự.',
            'stock_delta.integer' => 'Số lượng điều chỉnh phải là số nguyên.',
            'stock_delta.between' => 'Số lượng điều chỉnh quá lớn.'
        ];
    }
}

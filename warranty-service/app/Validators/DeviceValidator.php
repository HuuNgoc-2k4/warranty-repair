<?php

namespace App\Validators;

use Illuminate\Support\Facades\Validator;

class DeviceValidator
{
    public const MAX_WARRANTY_MONTHS = 120;

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function storeValidator(array $input)
    {
        return Validator::make($input, ['serial' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{3,64}$/']] + $this->infoRules(), $this->messages());
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function updateValidator(array $input)
    {
        return Validator::make($input, $this->infoRules(), $this->messages());
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function repairValidator(array $input)
    {
        return Validator::make($input, [
            'ref' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]{1,64}$/']
        ], [
            'ref.required' => 'Thiếu ref của lần sửa.',
            'ref.regex' => 'ref không hợp lệ.'
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function infoRules(): array
    {
        return [
            'model' => 'required|string|max:255',
            'purchase_date' => 'required|date_format:Y-m-d|before_or_equal:today',
            'warranty_months' => 'required|integer|min:1|max:'.self::MAX_WARRANTY_MONTHS
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function messages(): array
    {
        return [
            'serial.required' => 'Vui lòng nhập số serial.',
            'serial.regex' => 'Serial gồm 3-64 ký tự chữ, số, dấu chấm, gạch ngang hoặc gạch dưới.',
            'model.required' => 'Vui lòng nhập tên thiết bị.',
            'purchase_date.required' => 'Vui lòng nhập ngày mua.',
            'purchase_date.date_format' => 'Ngày mua phải có dạng năm-tháng-ngày (YYYY-MM-DD).',
            'purchase_date.before_or_equal' => 'Ngày mua không được ở tương lai.',
            'warranty_months.required' => 'Vui lòng nhập thời hạn bảo hành (tháng).',
            'warranty_months.integer' => 'Thời hạn bảo hành phải là số nguyên (tháng).',
            'warranty_months.min' => 'Thời hạn bảo hành tối thiểu 1 tháng.',
            'warranty_months.max' => 'Thời hạn bảo hành quá dài.'
        ];
    }
}

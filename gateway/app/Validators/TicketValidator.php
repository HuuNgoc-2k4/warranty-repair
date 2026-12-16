<?php

namespace App\Validators;

use App\Enums\TicketStatus;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TicketValidator
{
    public const MAX_LABOR_FEE = 10000000;

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function storeValidator(array $input)
    {
        return Validator::make($input, [
            'idempotency_key' => 'required|string|max:64',
            'serial' => 'required|string|max:64',
            'customer' => 'required|string|max:255',
            'phone' => ['required', 'string', 'regex:/^[0-9+\-\s]{8,20}$/'],
            'issue' => 'required|string|max:2000',
            'part_id' => 'required|integer|min:1',
            'qty' => 'required|integer|min:1|max:100',
            'technician_id' => 'required|integer|min:1'
        ], [
            'technician_id.required' => 'Vui lòng chọn kỹ thuật viên phụ trách.',
            'technician_id.integer' => 'Kỹ thuật viên không hợp lệ.',
            'serial.required' => 'Vui lòng chọn thiết bị.',
            'customer.required' => 'Vui lòng nhập tên khách hàng.',
            'phone.required' => 'Vui lòng nhập số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'issue.required' => 'Vui lòng mô tả lỗi.',
            'part_id.required' => 'Vui lòng chọn linh kiện cần thay.',
            'qty.min' => 'Số lượng phải lớn hơn 0.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function statusValidator(array $input)
    {
        return Validator::make($input, [
            'status' => ['required', Rule::in(array_column(TicketStatus::cases(), 'value'))],
            // Phí công gửi kèm khi bắt đầu sửa, không có thì giữ phí hiện tại
            'labor_fee' => 'nullable|integer|min:0|max:'.self::MAX_LABOR_FEE
        ], [
            'status.required' => 'Thiếu trạng thái mới.',
            'status.in' => 'Trạng thái không hợp lệ.',
            'labor_fee.integer' => 'Phí công phải là số nguyên (VND).',
            'labor_fee.min' => 'Phí công không được âm.',
            'labor_fee.max' => 'Phí công quá lớn.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function filterValidator(array $input)
    {
        return Validator::make($input, [
            'status' => ['nullable', Rule::in(array_column(TicketStatus::cases(), 'value'))]
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function trackValidator(array $input)
    {
        return Validator::make($input, [
            'id' => 'nullable|required_without:phone|integer|min:1',
            'phone' => ['nullable', 'required_without:id', 'string', 'regex:/^[0-9+\-\s]{8,20}$/']
        ], [
            'id.required_without' => 'Vui lòng nhập mã phiếu hoặc số điện thoại.',
            'phone.required_without' => 'Vui lòng nhập mã phiếu hoặc số điện thoại.',
            'id.integer' => 'Mã phiếu bảo hành phải là số.',
            'phone.regex' => 'Số điện thoại không hợp lệ.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function assignValidator(array $input)
    {
        return Validator::make($input, [
            'technician_id' => 'required|integer|min:1'
        ], [
            'technician_id.required' => 'Vui lòng chọn kỹ thuật viên.',
            'technician_id.integer' => 'Kỹ thuật viên không hợp lệ.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function quoteValidator(array $input)
    {
        return Validator::make($input, [
            'labor_fee' => 'required|integer|min:0|max:'.self::MAX_LABOR_FEE
        ], [
            'labor_fee.required' => 'Vui lòng nhập phí công.',
            'labor_fee.integer' => 'Phí công phải là số nguyên (VND).',
            'labor_fee.min' => 'Phí công không được âm.',
            'labor_fee.max' => 'Phí công quá lớn.'
        ]);
    }
}

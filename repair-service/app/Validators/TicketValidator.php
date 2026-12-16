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
            // Phân công ngay lúc tạo (không bắt buộc ở Repair, gateway mới là nơi bắt buộc chọn kỹ thuật viên)
            'technician_id' => 'nullable|required_with:technician_name|integer|min:1',
            'technician_name' => 'nullable|required_with:technician_id|string|max:120'
        ], [
            'idempotency_key.required' => 'Thiếu header Idempotency-Key.',
            'technician_id.required_with' => 'Thiếu kỹ thuật viên.',
            'technician_name.required_with' => 'Thiếu tên kỹ thuật viên.',
            'serial.required' => 'Thiếu số serial.',
            'customer.required' => 'Thiếu tên khách hàng.',
            'phone.required' => 'Thiếu số điện thoại.',
            'phone.regex' => 'Số điện thoại không hợp lệ.',
            'issue.required' => 'Thiếu mô tả lỗi.',
            'part_id.required' => 'Thiếu linh kiện cần thay.',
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
            'status' => ['required', Rule::in(array_column(TicketStatus::cases(), 'value'))]
        ], [
            'status.required' => 'Thiếu trạng thái mới.',
            'status.in' => 'Trạng thái không hợp lệ.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function reconcileValidator(array $input)
    {
        return Validator::make($input, [
            'older_than' => 'nullable|integer|min:0|max:86400'
        ], [
            'older_than.integer' => 'older_than phải là số giây.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function indexValidator(array $input)
    {
        return Validator::make($input, [
            'status' => ['nullable', Rule::in(array_column(TicketStatus::cases(), 'value'))],
            'technician_id' => 'nullable|integer|min:1'
        ], [
            'status.in' => 'Trạng thái không hợp lệ.',
            'technician_id.integer' => 'technician_id phải là số.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function assignValidator(array $input)
    {
        return Validator::make($input, [
            'technician_id' => 'required|integer|min:1',
            'technician_name' => 'required|string|max:120'
        ], [
            'technician_id.required' => 'Thiếu kỹ thuật viên.',
            'technician_name.required' => 'Thiếu tên kỹ thuật viên.'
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
            'labor_fee.required' => 'Thiếu phí công.',
            'labor_fee.integer' => 'Phí công phải là số nguyên (VND).',
            'labor_fee.min' => 'Phí công không được âm.',
            'labor_fee.max' => 'Phí công quá lớn.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function lookupValidator(array $input)
    {
        return Validator::make($input, [
            'id' => 'nullable|required_without:phone|integer|min:1',
            'phone' => ['nullable', 'required_without:id', 'string', 'regex:/^[0-9+\-\s]{8,20}$/']
        ], [
            'id.required_without' => 'Vui lòng nhập mã phiếu hoặc số điện thoại.',
            'phone.required_without' => 'Vui lòng nhập mã phiếu hoặc số điện thoại.',
            'id.integer' => 'Mã phiếu không hợp lệ.',
            'phone.regex' => 'Số điện thoại không hợp lệ.'
        ]);
    }
}

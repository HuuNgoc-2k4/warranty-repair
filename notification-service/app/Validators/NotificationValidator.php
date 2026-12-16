<?php

namespace App\Validators;

use App\Enums\NotificationType;
use App\Enums\TicketStatus;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NotificationValidator
{
    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function storeValidator(array $input)
    {
        $statuses = array_column(TicketStatus::cases(), 'value');

        return Validator::make($input, [
            'event_id' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/'],
            'type' => ['required', Rule::in(array_column(NotificationType::cases(), 'value'))],
            'ticket_id' => 'required|integer|min:1',
            'serial' => 'required|string|max:255',
            'customer' => 'required|string|max:255',
            'to_status' => ['required', Rule::in($statuses)]
        ], [
            'event_id.required' => 'Thiếu event_id.',
            'event_id.regex' => 'event_id chỉ gồm chữ, số, dấu chấm, gạch ngang, gạch dưới.',
            'type.in' => 'Loại thông báo không hợp lệ.',
            'ticket_id.required' => 'Thiếu mã phiếu.',
            'to_status.in' => 'Trạng thái không hợp lệ.'
        ]);
    }

    /**
     * @param array $input
     * @return \Illuminate\Validation\Validator
     */
    public function indexValidator(array $input)
    {
        return Validator::make($input, ['ticket_id' => 'nullable|integer|min:1'], ['ticket_id.integer' => 'Mã phiếu phải là số.']);
    }
}

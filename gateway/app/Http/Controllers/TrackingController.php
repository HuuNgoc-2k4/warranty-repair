<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Exceptions\ServiceException;
use App\Validators\TicketValidator;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TrackingController extends Controller
{
    /**
     * @param ServiceGateway $services
     * @param TicketValidator $ticketValidator
     */
    public function __construct(
        protected ServiceGateway $services,
        protected TicketValidator $ticketValidator
    ) {
    }

    /**
     * @return View
     */
    public function form(): View
    {
        return view('track', ['ticket' => null]);
    }

    /**
     * @param Request $request
     * @return View
     */
    public function lookup(Request $request): View
    {
        // 1. Validate dữ liệu
        $input = $request->only(['id', 'phone']);
        $validator = $this->ticketValidator->trackValidator($input);
        if ($validator->fails()) {
            return view('track', ['ticket' => null])->withErrors($validator);
        }

        // 2. Gọi Repair tra cứu; sai mã hay sai số điện thoại đều chỉ báo "không tìm thấy"
        try {
            $ticket = $this->services->lookupTicket((int) $input['id'], $input['phone']);
        } catch (ServiceException $e) {
            session()->now('error', $e->getMessage());

            return view('track', ['ticket' => null]);
        }

        // 3. Phản hồi
        return view('track', ['ticket' => $ticket]);
    }
}

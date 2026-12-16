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
        return view('track', ['tickets' => []]);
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
            return view('track', ['tickets' => []])->withErrors($validator);
        }

        // 2. Gọi Repair tra cứu (nhập một trong hai hoặc cả hai). Không có kết quả luôn chỉ báo "không tìm thấy"
        try {
            $id = ($input['id'] ?? null) !== null ? (int) $input['id'] : null;
            $tickets = $this->services->lookupTicket($id, $input['phone'] ?? null);
        } catch (ServiceException $e) {
            session()->now('error', $e->getMessage());

            return view('track', ['tickets' => []]);
        }

        // 3. Phản hồi
        return view('track', ['tickets' => $tickets]);
    }
}

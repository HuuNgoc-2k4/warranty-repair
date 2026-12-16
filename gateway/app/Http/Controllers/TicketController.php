<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Enums\UserRole;
use App\Exceptions\ServiceException;
use App\Repositories\UserRepository;
use App\Validators\TicketValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class TicketController extends Controller
{
    /**
     * @param ServiceGateway $services
     * @param TicketValidator $ticketValidator
     * @param UserRepository $users
     */
    public function __construct(
        protected ServiceGateway $services,
        protected TicketValidator $ticketValidator,
        protected UserRepository $users
    ) {
    }

    /**
     * Danh sách phiếu kèm danh mục thiết bị và linh kiện cho popup tạo phiếu.
     *
     * @param Request $request
     * @return View
     */
    public function index(Request $request): View
    {
        // 1. Chỉ nhận bộ lọc hợp lệ
        $status = $request->query('status');
        if ($this->ticketValidator->filterValidator(['status' => $status])->fails()) {
            $status = null;
        }

        // 2. Lấy danh sách (mine=1: chỉ phiếu được giao cho người đang đăng nhập), dịch vụ lỗi thì vẫn hiện trang kèm thông báo
        $mine = $request->boolean('mine');
        try {
            $tickets = $this->services->tickets($status, $mine ? (int) auth()->id() : null);
        } catch (ServiceException $e) {
            $tickets = [];
            session()->now('error', $e->getMessage());
        }

        // 3. Số phiếu theo trạng thái cho thanh tổng quan. Chỉ hỏi khi danh sách vừa lấy được, tránh gọi thêm vào Repair đang lỗi
        $byStatus = null;
        if (!session()->has('error')) {
            try {
                $byStatus = $this->services->stats()['by_status'] ?? null;
            } catch (ServiceException) {
                $byStatus = null;
            }
        }

        // 4. Danh mục cho popup tạo phiếu chỉ cần với người có quyền tạo, lỗi ở đây không được che danh sách phiếu
        $devices = $parts = [];
        if (auth()->user()->can(UserRole::ABILITY_CREATE_TICKET)) {
            try {
                $devices = $this->services->devices();
                $parts = $this->services->parts();
            } catch (ServiceException $e) {
                $devices = $parts = [];
                if (!session()->has('error')) {
                    session()->now('error', $e->getMessage());
                }
            }
        }

        return view('tickets.index', [
            'tickets' => $tickets,
            'status' => $status,
            'mine' => $mine,
            'counts' => is_array($byStatus) ? $byStatus : null,
            'devices' => $devices,
            'parts' => $parts,
            'idempotencyKey' => old('idempotency_key', (string) Str::uuid())
        ]);
    }

    /**
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['idempotency_key', 'serial', 'customer', 'phone', 'issue', 'part_id', 'qty']);
        $validator = $this->ticketValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Repair tạo phiếu
        try {
            $result = $this->services->createTicket(
                [
                    'serial' => $input['serial'],
                    'customer' => $input['customer'],
                    'phone' => $input['phone'],
                    'issue' => $input['issue'],
                    'part_id' => (int) $input['part_id'],
                    'qty' => (int) $input['qty']
                ],
                $input['idempotency_key']
            );
        } catch (ServiceException $e) {
            // Chỉ giữ key khi không biết Repair đã nhận chưa (mất kết nối), còn lỗi rõ ràng thì lần gửi sau dùng key mới
            $keepKey = $e->getErrorCode() === ServiceException::UNAVAILABLE;

            return back()->withInput($keepKey ? $input : array_diff_key($input, ['idempotency_key' => 1]))->with('error', $e->getMessage());
        }

        // 3. Phản hồi: 202 nghĩa là chưa rõ kết quả giữ linh kiện, đang chờ đối soát
        $redirect = redirect()->route('tickets.show', $result['data']['id']);
        if ($result['status'] === 202) {
            return $redirect->with('warning', (string) $result['message']);
        }

        return $redirect->with('success', 'Đã tạo phiếu bảo hành #'.$result['data']['id'].'.');
    }

    /**
     * Chi tiết phiếu kèm tên linh kiện và thông báo đã gửi.
     *
     * @param int $id
     * @return View|RedirectResponse
     */
    public function show(int $id): View|RedirectResponse
    {
        try {
            $ticket = $this->services->ticket($id);
        } catch (ServiceException $e) {
            return redirect()->route('tickets.index')->with('error', $e->getMessage());
        }

        // Thông báo là thông tin phụ: dịch vụ thông báo lỗi thì chỉ ẩn mục này, không làm hỏng trang phiếu
        try {
            $notifications = $this->services->notifications($id);
        } catch (ServiceException) {
            $notifications = null;
        }

        // Tên linh kiện chỉ để hiển thị: Inventory lỗi thì dùng mã linh kiện thay thế
        try {
            $partName = $this->services->part((int) $ticket['part_id'])['name'] ?? null;
        } catch (ServiceException) {
            $partName = null;
        }

        return view('tickets.show', [
            'ticket' => $ticket,
            'partName' => $partName,
            'notifications' => $notifications,
            'technicians' => auth()->user()->can(UserRole::ABILITY_ASSIGN_TECHNICIAN) ? $this->users->technicians() : collect()
        ]);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function changeStatus(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['status']);
        $validator = $this->ticketValidator->statusValidator($input);
        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        // 2. Gọi Repair đổi trạng thái và phản hồi
        try {
            $this->services->changeStatus($id, $input['status']);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã cập nhật trạng thái.');
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function assign(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu và xác nhận người được chọn đúng là kỹ thuật viên (tên lấy từ DB gateway, không tin dữ liệu form)
        $input = $request->only(['technician_id']);
        $validator = $this->ticketValidator->assignValidator($input);
        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }
        $technician = $this->users->findTechnician((int) $input['technician_id']);
        if (!$technician) {
            return back()->with('error', 'Kỹ thuật viên không tồn tại.');
        }

        // 2. Gọi Repair phân công và phản hồi
        try {
            $this->services->assignTicket($id, $technician->id, $technician->name);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Đã phân công cho {$technician->name}.");
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function quote(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['labor_fee']);
        $validator = $this->ticketValidator->quoteValidator($input);
        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }

        // 2. Gọi Repair cập nhật phí công và phản hồi
        try {
            $this->services->quoteTicket($id, (int) $input['labor_fee']);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã cập nhật phí công.');
    }

    /**
     * @param int $id
     * @return RedirectResponse
     */
    public function cancel(int $id): RedirectResponse
    {
        // 1. Gọi Repair hủy phiếu và phản hồi
        try {
            $this->services->cancel($id);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Đã hủy phiếu bảo hành và trả linh kiện về kho.');
    }

    /**
     * @return RedirectResponse
     */
    public function reconcile(): RedirectResponse
    {
        try {
            $summary = $this->services->reconcile();
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', sprintf(
            'Đã đối soát %d phiếu bảo hành: %d tiếp nhận, %d thất bại, %d vẫn chờ.',
            $summary['checked'],
            $summary['received'],
            $summary['failed'],
            $summary['pending']
        ));
    }
}

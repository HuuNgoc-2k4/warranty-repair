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

        // 2. Lấy danh sách (mine=1: chỉ phiếu được giao cho người đang đăng nhập, kỹ thuật viên luôn chỉ thấy phiếu của mình), dịch vụ lỗi thì vẫn hiện trang kèm thông báo
        $restricted = $this->seesOnlyAssigned();
        $mine = $restricted || $request->boolean('mine');
        try {
            $tickets = $this->services->tickets($status, $mine ? (int) auth()->id() : null);
        } catch (ServiceException $e) {
            $tickets = [];
            session()->now('error', $e->getMessage());
        }

        // 3. Số phiếu theo trạng thái cho thanh tổng quan. Chỉ hỏi khi danh sách vừa lấy được, tránh gọi thêm vào Repair đang lỗi.
        // Kỹ thuật viên không xem số liệu toàn hệ thống vì danh sách của họ chỉ có phiếu được giao
        $byStatus = null;
        if (!$restricted && !session()->has('error')) {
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
            'restricted' => $restricted,
            'technicians' => auth()->user()->can(UserRole::ABILITY_CREATE_TICKET) ? $this->users->technicians() : collect(),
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
        $input = $request->only(['idempotency_key', 'serial', 'customer', 'phone', 'issue', 'part_id', 'qty', 'technician_id']);
        $validator = $this->ticketValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // Phiếu phải có người phụ trách ngay từ lúc tạo, tên lấy từ DB gateway chứ không tin dữ liệu form
        $technician = $this->users->findTechnician((int) $input['technician_id']);
        if (!$technician) {
            return back()->withInput()->with('error', 'Kỹ thuật viên không tồn tại.');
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
                    'qty' => (int) $input['qty'],
                    'technician_id' => $technician->id,
                    'technician_name' => $technician->name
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
        $this->authorizeAssigned($ticket);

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
            'notifications' => $notifications
        ]);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function changeStatus(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu (labor_fee là phí công nhập ở hộp xác nhận "Bắt đầu sửa", cần quyền báo giá)
        $input = $request->only(['status', 'labor_fee']);
        $validator = $this->ticketValidator->statusValidator($input);
        if ($validator->fails()) {
            return back()->with('error', $validator->errors()->first());
        }
        if ($blocked = $this->guardAssigned($id)) {
            return $blocked;
        }
        $laborFee = ($input['labor_fee'] ?? null) !== null ? (int) $input['labor_fee'] : null;
        if ($laborFee !== null && !$request->user()->can(UserRole::ABILITY_QUOTE)) {
            return back()->with('error', 'Bạn không có quyền cập nhật phí công.');
        }

        // 2. Chốt phí công trước rồi mới đổi trạng thái, đổi trạng thái lỗi thì phí công vẫn được giữ
        try {
            if ($laborFee !== null) {
                $this->services->quoteTicket($id, $laborFee);
            }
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
        if ($blocked = $this->guardAssigned($id)) {
            return $blocked;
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

    /**
     * Kỹ thuật viên chỉ được thấy và thao tác phiếu được giao cho mình, vai trò khác thấy tất cả.
     *
     * @return bool
     */
    protected function seesOnlyAssigned(): bool
    {
        return auth()->user()->role === UserRole::TECHNICIAN->value;
    }

    /**
     * Chặn kỹ thuật viên xem phiếu của người khác (403).
     *
     * @param array $ticket
     * @return void
     */
    protected function authorizeAssigned(array $ticket): void
    {
        abort_if($this->seesOnlyAssigned() && (int) ($ticket['technician_id'] ?? 0) !== (int) auth()->id(), 403);
    }

    /**
     * Với kỹ thuật viên, kiểm tra phiếu có được giao cho mình trước khi thao tác (đổi trạng thái, báo phí công).
     * Vai trò khác không tốn thêm lời gọi. Trả về redirect lỗi nếu không lấy được phiếu.
     *
     * @param int $id
     * @return RedirectResponse|null
     */
    protected function guardAssigned(int $id): ?RedirectResponse
    {
        if (!$this->seesOnlyAssigned()) {
            return null;
        }
        try {
            $this->authorizeAssigned($this->services->ticket($id));
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return null;
    }
}

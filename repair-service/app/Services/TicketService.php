<?php

namespace App\Services;

use App\Clients\InventoryClient;
use App\Clients\WarrantyClient;
use App\Enums\TicketStatus;
use App\Exceptions\BusinessException;
use App\Exceptions\RemoteUnavailableException;
use App\Models\Ticket;
use App\Repositories\TicketRepository;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class TicketService
{
    public const RECONCILE_AFTER_SECONDS = 60;

    public const LIST_LIMIT = 100;

    /**
     * Số phiếu tối đa trả về khi khách tra cứu chỉ bằng số điện thoại.
     */
    public const LOOKUP_LIMIT = 10;

    protected const REF_PREFIX = 'T';

    protected const TOP_PARTS_LIMIT = 5;

    /**
     * Phiếu còn được phân công kỹ thuật viên khi đang ở các trạng thái này.
     */
    protected const ASSIGNABLE_STATUSES = ['RECEIVED', 'REPAIRING'];

    /**
     * Phí công còn chỉnh được tới lúc sửa xong, trả khách rồi thì chốt.
     */
    protected const QUOTABLE_STATUSES = ['RECEIVED', 'REPAIRING', 'DONE'];

    protected const FAILURE_INVENTORY_UNAVAILABLE = 'inventory_unavailable';

    /**
     * Các bước đi tiếp hợp lệ của vòng đời phiếu (hủy xử lý riêng ở cancel()).
     */
    protected const NEXT_STATUS = [
        'RECEIVED' => 'REPAIRING',
        'REPAIRING' => 'DONE',
        'DONE' => 'RETURNED'
    ];

    /**
     * @param TicketRepository $tickets
     * @param WarrantyClient $warranty
     * @param InventoryClient $inventory
     * @param OutboxService $outbox
     */
    public function __construct(
        protected TicketRepository $tickets,
        protected WarrantyClient $warranty,
        protected InventoryClient $inventory,
        protected OutboxService $outbox
    ) {
    }

    /**
     * @param string|null $status
     * @param int|null $technicianId
     * @return Collection
     */
    public function list(?string $status, ?int $technicianId = null): Collection
    {
        return $this->tickets->list($status, self::LIST_LIMIT, $technicianId);
    }

    /**
     * Tra cứu công khai cho khách bằng mã phiếu, số điện thoại hoặc cả hai (cả hai thì phải cùng khớp).
     * Chỉ có số điện thoại thì trả các phiếu gần nhất của số đó. Không có kết quả luôn cùng một lỗi 404,
     * dù sai mã hay sai số điện thoại. Chỉ trả thông tin tối thiểu, không có ghi chú nội bộ
     * (phân công, phí công) và không có thông tin khách.
     *
     * @param int|null $id
     * @param string|null $phone
     * @return array<int, array{id: int, status: string, in_warranty: bool, total_fee: int, timeline: array}>
     * @throws BusinessException
     */
    public function lookup(?int $id, ?string $phone): array
    {
        $digits = $phone !== null ? $this->digitsOf($phone) : null;
        if ($id !== null) {
            $ticket = $this->tickets->findById($id);
            $found = $ticket && ($digits === null || hash_equals($this->digitsOf($ticket->phone), $digits)) ? [$ticket] : [];
        } else {
            $found = $this->tickets->latestByPhoneDigits((string) $digits, self::LOOKUP_LIMIT)->all();
        }
        if (!$found) {
            throw new BusinessException('Không tìm thấy phiếu bảo hành phù hợp.', 'ticket_not_found', 404);
        }

        return array_map(fn (Ticket $ticket) => $this->publicView($ticket), $found);
    }

    /**
     * Dạng công khai của một phiếu. Timeline chỉ gồm các lần đổi trạng thái, dòng cùng trạng thái là ghi chú nội bộ.
     *
     * @param Ticket $ticket
     * @return array{id: int, status: string, in_warranty: bool, total_fee: int, timeline: array}
     */
    protected function publicView(Ticket $ticket): array
    {
        $timeline = $ticket->events()->orderBy('id')->get()
            ->filter(fn ($event) => $event->from_status !== $event->to_status)
            ->map(fn ($event) => ['status' => $event->to_status, 'at' => $event->created_at->toIso8601String()])
            ->values()->all();

        return [
            'id' => $ticket->id,
            'status' => $ticket->status,
            'in_warranty' => (bool) $ticket->in_warranty,
            'total_fee' => $ticket->total_fee,
            'timeline' => $timeline
        ];
    }

    /**
     * Chỉ giữ chữ số để "0901 234 567" và "0901-234-567" coi là cùng một số.
     *
     * @param string $phone
     * @return string
     */
    protected function digitsOf(string $phone): string
    {
        return preg_replace('/\D+/', '', $phone);
    }

    /**
     * Phân công (hoặc đổi) kỹ thuật viên, tên được lưu kèm để hiển thị mà không phải gọi gateway.
     *
     * @param int $id
     * @param int $technicianId
     * @param string $technicianName
     * @return Ticket
     * @throws BusinessException
     */
    public function assign(int $id, int $technicianId, string $technicianName): Ticket
    {
        return DB::transaction(function () use ($id, $technicianId, $technicianName) {
            $ticket = $this->lockTicket($id);
            $this->assertStatusIn($ticket, self::ASSIGNABLE_STATUSES, 'Chỉ phân công được khi phiếu đang tiếp nhận hoặc đang sửa.');

            $ticket->update(['technician_id' => $technicianId, 'technician_name' => $technicianName]);
            $this->tickets->addEvent($ticket, $ticket->status, $ticket->status, "Phân công cho {$technicianName}");

            return $ticket->refresh();
        });
    }

    /**
     * Đặt phí công. Giá linh kiện đã chốt từ lúc giữ hàng nên không đổi theo bảng giá hiện tại của kho.
     *
     * @param int $id
     * @param int $laborFee
     * @return Ticket
     * @throws BusinessException
     */
    public function quote(int $id, int $laborFee): Ticket
    {
        return DB::transaction(function () use ($id, $laborFee) {
            $ticket = $this->lockTicket($id);
            $this->assertStatusIn($ticket, self::QUOTABLE_STATUSES, 'Phiếu đã trả khách hoặc đã đóng, không thể đổi phí.');

            $ticket->update(['labor_fee' => $laborFee]);
            $this->tickets->addEvent($ticket, $ticket->status, $ticket->status, 'Cập nhật phí công: '.number_format($laborFee, 0, ',', '.').' ₫');

            return $ticket->refresh();
        });
    }

    /**
     * Số liệu tổng quan cho dashboard: phiếu theo trạng thái, trong/ngoài bảo hành, phiếu hôm nay, linh kiện dùng nhiều nhất.
     *
     * @return array
     */
    public function stats(): array
    {
        $byStatus = array_replace(
            array_fill_keys(array_column(TicketStatus::cases(), 'value'), 0),
            $this->tickets->countByStatus()
        );
        // Chỉ phiếu đã giữ được linh kiện mới tính là "đã dùng", PENDING/FAILED/CANCELLED thì kho đã trả hoặc chưa trừ
        $usedStatuses = [
            TicketStatus::RECEIVED->value,
            TicketStatus::REPAIRING->value,
            TicketStatus::DONE->value,
            TicketStatus::RETURNED->value
        ];

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'in_warranty' => $this->tickets->countByWarranty(true),
            'out_of_warranty' => $this->tickets->countByWarranty(false),
            'created_today' => $this->tickets->countCreatedSince(now()->startOfDay()),
            'top_parts' => $this->tickets->topParts($usedStatuses, self::TOP_PARTS_LIMIT)
        ];
    }

    /**
     * @param int $id
     * @return Ticket
     * @throws BusinessException
     */
    public function get(int $id): Ticket
    {
        $ticket = $this->tickets->findById($id);
        if (!$ticket) {
            throw new BusinessException('Không tìm thấy phiếu.', 'ticket_not_found', 404);
        }

        return $ticket->load('events');
    }

    /**
     * Tạo phiếu tiếp nhận: kiểm tra bảo hành → lưu PENDING → giữ linh kiện → RECEIVED.
     * Idempotent theo Idempotency-Key: gửi lại trả phiếu cũ, không tạo phiếu hay giữ kho lần nữa.
     *
     * @param array $data serial, customer, phone, issue, part_id, qty
     * @param string $key Idempotency-Key
     * @param string|null $simulate X-Simulate chuyển tiếp sang Inventory
     * @return array{ticket: Ticket, created: bool}
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    public function create(array $data, string $key, ?string $simulate): array
    {
        $hash = $this->hashRequest($data);
        $existing = $this->tickets->findByKey($key);
        if ($existing) {
            return $this->replay($existing, $hash);
        }

        // Bước chỉ đọc nên chưa lưu gì: Warranty lỗi thì client gửi lại bình thường
        try {
            $warranty = $this->warranty->check($data['serial']);
        } catch (BusinessException $e) {
            if ($e->getErrorCode() === 'device_not_found') {
                throw new BusinessException('Serial chưa được đăng ký bảo hành.', 'device_not_found', 422);
            }
            throw $e;
        }

        try {
            $ticket = $this->tickets->create($data + [
                'in_warranty' => (bool) $warranty['valid'],
                'status' => TicketStatus::PENDING->value,
                'idempotency_key' => $key,
                'request_hash' => $hash
            ]);
        } catch (UniqueConstraintViolationException) {
            // Cùng key gửi song song: bản kia đã tạo phiếu
            return $this->replay($this->tickets->findByKey($key), $hash);
        }
        $this->tickets->addEvent($ticket, null, TicketStatus::PENDING->value, 'Tạo phiếu');
        if ($ticket->technician_id) {
            $this->tickets->addEvent($ticket, TicketStatus::PENDING->value, TicketStatus::PENDING->value, "Phân công cho {$ticket->technician_name}");
        }

        return ['ticket' => $this->reserveParts($ticket, $simulate), 'created' => true];
    }

    /**
     * Đổi trạng thái theo vòng đời, sang REPAIRING thì xác nhận dùng linh kiện ở Inventory.
     *
     * @param int $id
     * @param string $to
     * @param string|null $simulate
     * @return Ticket
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    public function changeStatus(int $id, string $to, ?string $simulate): Ticket
    {
        return DB::transaction(function () use ($id, $to, $simulate) {
            $ticket = $this->lockTicket($id);
            if ($ticket->status === $to) {
                return $ticket;
            }
            if ((self::NEXT_STATUS[$ticket->status] ?? null) !== $to) {
                throw new BusinessException("Không thể chuyển phiếu từ {$ticket->status} sang {$to}.", 'invalid_transition', 422);
            }

            // Lỗi chắc chắn làm rollback, phiếu giữ nguyên, consume idempotent nên client gửi lại an toàn
            if ($to === TicketStatus::REPAIRING->value) {
                $this->consumeParts($ticket, $simulate);
            }

            // Sửa xong trong bảo hành thì tính một lần vào hạn mức sửa miễn phí của thiết bị.
            // Idempotent theo ref, Warranty không trả lời thì rollback để client gửi lại, không đếm thiếu
            if ($to === TicketStatus::DONE->value && $ticket->in_warranty) {
                $this->warranty->recordRepair($ticket->serial, $this->refOf($ticket));
            }

            return $this->move($ticket, $to);
        });
    }

    /**
     * Hủy phiếu: trả linh kiện về kho rồi chuyển CANCELLED. Chỉ hủy được khi mới tiếp nhận.
     *
     * @param int $id
     * @param string|null $simulate
     * @return Ticket
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    public function cancel(int $id, ?string $simulate): Ticket
    {
        return DB::transaction(function () use ($id, $simulate) {
            $ticket = $this->lockTicket($id);
            if ($ticket->status === TicketStatus::CANCELLED->value) {
                return $ticket;
            }
            if ($ticket->status === TicketStatus::PENDING->value) {
                throw new BusinessException('Phiếu đang chờ xử lý, chưa thể hủy.', 'ticket_pending', 409);
            }
            if ($ticket->status !== TicketStatus::RECEIVED->value) {
                throw new BusinessException('Phiếu đã vào quy trình sửa chữa hoặc đã đóng, không thể hủy.', 'cancel_not_allowed', 409);
            }

            $this->releaseParts($ticket, $simulate);

            return $this->move($ticket, TicketStatus::CANCELLED->value, 'Hủy phiếu, đã trả linh kiện');
        });
    }

    /**
     * Đối soát các phiếu PENDING quá hạn bằng cách tra lại Inventory.
     *
     * @param int $olderThanSeconds
     * @return array{checked: int, received: int, failed: int, pending: int}
     */
    public function reconcile(int $olderThanSeconds): array
    {
        $summary = ['checked' => 0, 'received' => 0, 'failed' => 0, 'pending' => 0];
        foreach ($this->tickets->pendingOlderThan($olderThanSeconds) as $candidate) {
            $status = DB::transaction(function () use ($candidate) {
                $ticket = $this->tickets->findByIdForUpdate($candidate->id);
                if ($ticket->status !== TicketStatus::PENDING->value) {
                    return $ticket->status;
                }

                return $this->resolveReservation($ticket, null)->status;
            });

            $summary['checked']++;
            match ($status) {
                TicketStatus::RECEIVED->value => $summary['received']++,
                TicketStatus::FAILED->value => $summary['failed']++,
                default => $summary['pending']++
            };
        }

        return $summary;
    }

    /**
     * Giữ linh kiện cho phiếu mới. Từ chối rõ ràng → FAILED ngay, chưa rõ kết quả → tra lại rồi mới quyết định.
     *
     * @param Ticket $ticket
     * @param string|null $simulate
     * @return Ticket
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    protected function reserveParts(Ticket $ticket, ?string $simulate): Ticket
    {
        try {
            $reservation = $this->inventory->reserve($this->refOf($ticket), $ticket->part_id, $ticket->qty, $simulate);

            return $this->received($ticket, (int) ($reservation['unit_price'] ?? 0));
        } catch (BusinessException $e) {
            $this->failed($ticket, $e->getErrorCode(), $e->getMessage());
            throw $e;
        } catch (RemoteUnavailableException) {
            $ticket = $this->resolveReservation($ticket, $simulate);
            if ($ticket->status === TicketStatus::FAILED->value) {
                throw $this->failureException($ticket);
            }

            return $ticket;
        }
    }

    /**
     * Xử lý trạng thái chưa rõ của lệnh giữ linh kiện: tra lượt giữ, chưa có thì gửi lại cùng ref (idempotent),
     * vẫn lỗi thì tra lần nữa. Chỉ FAILED khi chắc chắn kho không có lượt giữ, không tra được thì để PENDING cho đối soát.
     *
     * @param Ticket $ticket
     * @param string|null $simulate
     * @return Ticket
     */
    protected function resolveReservation(Ticket $ticket, ?string $simulate): Ticket
    {
        $ref = $this->refOf($ticket);

        try {
            $reservation = $this->findReservation($ref);
            if (!$reservation) {
                try {
                    $reservation = $this->inventory->reserve($ref, $ticket->part_id, $ticket->qty, $simulate);
                } catch (RemoteUnavailableException) {
                    $reservation = $this->findReservation($ref);
                    if (!$reservation) {
                        return $this->failed($ticket, self::FAILURE_INVENTORY_UNAVAILABLE, 'Kho không phản hồi, chưa giữ được linh kiện.');
                    }
                }
            }
        } catch (BusinessException $e) {
            return $this->failed($ticket, $e->getErrorCode(), $e->getMessage());
        } catch (RemoteUnavailableException) {
            return $ticket->refresh();
        }

        if (($reservation['status'] ?? null) === 'RESERVED') {
            return $this->received($ticket, (int) ($reservation['unit_price'] ?? 0));
        }

        return $this->failed($ticket, 'reservation_'.strtolower((string) ($reservation['status'] ?? 'invalid')), 'Lượt giữ linh kiện không còn hiệu lực.');
    }

    /**
     * Trả linh kiện, timeout thì tra lượt giữ: nếu thực ra đã được trả thì coi như thành công.
     *
     * @param Ticket $ticket
     * @param string|null $simulate
     * @return void
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    protected function releaseParts(Ticket $ticket, ?string $simulate): void
    {
        $ref = $this->refOf($ticket);
        try {
            $this->inventory->release($ref, $simulate);
        } catch (RemoteUnavailableException $e) {
            $reservation = $this->findReservation($ref);
            if (($reservation['status'] ?? null) !== 'RELEASED') {
                throw $e;
            }
        }
    }

    /**
     * Xác nhận dùng linh kiện, timeout thì tra lượt giữ: nếu thực ra đã CONSUMED thì coi như thành công,
     * nếu không thì để phiếu giữ nguyên (không đi tiếp khi chưa chắc kho đã ghi nhận).
     *
     * @param Ticket $ticket
     * @param string|null $simulate
     * @return void
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    protected function consumeParts(Ticket $ticket, ?string $simulate): void
    {
        $ref = $this->refOf($ticket);
        try {
            $this->inventory->consume($ref, $simulate);
        } catch (RemoteUnavailableException $e) {
            $reservation = $this->findReservation($ref);
            if (($reservation['status'] ?? null) !== 'CONSUMED') {
                throw $e;
            }
        }
    }

    /**
     * Tra lượt giữ linh kiện, null nghĩa là Inventory xác nhận chưa có.
     *
     * @param string $ref
     * @return array|null
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    protected function findReservation(string $ref): ?array
    {
        try {
            return $this->inventory->find($ref);
        } catch (BusinessException $e) {
            if ($e->getErrorCode() === 'reservation_not_found') {
                return null;
            }
            throw $e;
        }
    }

    /**
     * @param Ticket $ticket
     * @param string $hash
     * @return array{ticket: Ticket, created: bool}
     * @throws BusinessException
     */
    protected function replay(Ticket $ticket, string $hash): array
    {
        if ($ticket->request_hash !== $hash) {
            throw new BusinessException('Idempotency-Key đã được dùng cho một yêu cầu khác.', 'idempotency_key_conflict', 409);
        }

        return ['ticket' => $ticket, 'created' => false];
    }

    /**
     * @param Ticket $ticket
     * @param array<int, string> $allowed
     * @param string $message
     * @return void
     * @throws BusinessException
     */
    protected function assertStatusIn(Ticket $ticket, array $allowed, string $message): void
    {
        if (!in_array($ticket->status, $allowed, true)) {
            throw new BusinessException($message, 'ticket_not_open', 409);
        }
    }

    /**
     * @param int $id
     * @return Ticket
     * @throws BusinessException
     */
    protected function lockTicket(int $id): Ticket
    {
        $ticket = $this->tickets->findByIdForUpdate($id);
        if (!$ticket) {
            throw new BusinessException('Không tìm thấy phiếu.', 'ticket_not_found', 404);
        }

        return $ticket;
    }

    /**
     * @param Ticket $ticket
     * @param string $to
     * @param string|null $note
     * @return Ticket
     */
    protected function move(Ticket $ticket, string $to, ?string $note = null): Ticket
    {
        $this->applyTransition($ticket, $ticket->status, $to, $note);

        return $ticket->refresh();
    }

    /**
     * Đổi trạng thái có điều kiện, ghi lịch sử và đưa sự kiện vào outbox trong một giao dịch,
     * nếu luồng khác đã đổi trước (transition trả false) thì không ghi gì để khỏi trùng lịch sử/thông báo.
     *
     * @param Ticket $ticket
     * @param string $from
     * @param string $to
     * @param string|null $note
     * @param string|null $failureReason
     * @param array $extra
     * @return void
     */
    protected function applyTransition(Ticket $ticket, string $from, string $to, ?string $note, ?string $failureReason = null, array $extra = []): void
    {
        DB::transaction(function () use ($ticket, $from, $to, $note, $failureReason, $extra) {
            if ($this->tickets->transition($ticket, $from, $to, $failureReason, $extra)) {
                $this->tickets->addEvent($ticket, $from, $to, $note);
                $this->outbox->enqueueStatusChange($ticket, $to);
            }
        });
    }

    /**
     * @param Ticket $ticket
     * @param int $unitPrice Giá linh kiện Inventory đã chốt vào lượt giữ
     * @return Ticket
     */
    protected function received(Ticket $ticket, int $unitPrice): Ticket
    {
        $this->applyTransition($ticket, TicketStatus::PENDING->value, TicketStatus::RECEIVED->value, 'Đã giữ linh kiện', null, ['unit_price' => $unitPrice]);

        return $ticket->refresh();
    }

    /**
     * @param Ticket $ticket
     * @param string $reason
     * @param string $note
     * @return Ticket
     */
    protected function failed(Ticket $ticket, string $reason, string $note): Ticket
    {
        $this->applyTransition($ticket, TicketStatus::PENDING->value, TicketStatus::FAILED->value, $note, $reason);

        return $ticket->refresh();
    }

    /**
     * @param Ticket $ticket
     * @return BusinessException|RemoteUnavailableException
     */
    protected function failureException(Ticket $ticket): BusinessException|RemoteUnavailableException
    {
        if ($ticket->failure_reason === self::FAILURE_INVENTORY_UNAVAILABLE) {
            return new RemoteUnavailableException('inventory');
        }

        return new BusinessException("Phiếu #{$ticket->id} không giữ được linh kiện.", (string) $ticket->failure_reason, 409);
    }

    /**
     * @param Ticket $ticket
     * @return string
     */
    protected function refOf(Ticket $ticket): string
    {
        return self::REF_PREFIX.$ticket->id;
    }

    /**
     * Băm nội dung yêu cầu để phát hiện cùng Idempotency-Key nhưng khác dữ liệu.
     *
     * @param array $data
     * @return string
     */
    protected function hashRequest(array $data): string
    {
        ksort($data);

        return hash('sha256', json_encode($data, JSON_UNESCAPED_UNICODE));
    }
}

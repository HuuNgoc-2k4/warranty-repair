<?php

namespace App\Repositories;

use App\Enums\TicketStatus;
use App\Models\Ticket;
use Illuminate\Database\Eloquent\Collection;

class TicketRepository
{
    /**
     * @param int $id
     * @return Ticket|null
     */
    public function findById(int $id): ?Ticket
    {
        return Ticket::query()->find($id);
    }

    /**
     * Khóa dòng để các thao tác đổi trạng thái/hủy chạy song song phải xếp hàng.
     *
     * @param int $id
     * @return Ticket|null
     */
    public function findByIdForUpdate(int $id): ?Ticket
    {
        return Ticket::query()->where('id', $id)->lockForUpdate()->first();
    }

    /**
     * Các phiếu mới nhất của một số điện thoại, so theo chữ số (bỏ dấu cách, gạch, cộng đã lưu kèm).
     * Quét không dùng index, đủ cho quy mô đồ án (shortcut: chuẩn hóa số khi lưu và đánh index khi bảng lớn).
     *
     * @param string $digits
     * @param int $limit
     * @return Collection
     */
    public function latestByPhoneDigits(string $digits, int $limit): Collection
    {
        return Ticket::query()
            ->whereRaw("REPLACE(REPLACE(REPLACE(phone, ' ', ''), '-', ''), '+', '') = ?", [$digits])
            ->orderByDesc('id')->limit($limit)->get();
    }

    /**
     * @param string $key
     * @return Ticket|null
     */
    public function findByKey(string $key): ?Ticket
    {
        return Ticket::query()->where('idempotency_key', $key)->first();
    }

    /**
     * @param array $data
     * @return Ticket
     */
    public function create(array $data): Ticket
    {
        return Ticket::query()->create($data);
    }

    /**
     * @param string|null $status
     * @param int $limit
     * @param int|null $technicianId
     * @return Collection
     */
    public function list(?string $status, int $limit, ?int $technicianId = null): Collection
    {
        return Ticket::query()
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($technicianId, fn ($query) => $query->where('technician_id', $technicianId))
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    /**
     * Số phiếu theo từng trạng thái (chỉ có khóa của trạng thái đang có phiếu).
     *
     * @return array<string, int>
     */
    public function countByStatus(): array
    {
        return Ticket::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total)->all();
    }

    /**
     * @param bool $inWarranty
     * @return int
     */
    public function countByWarranty(bool $inWarranty): int
    {
        return Ticket::query()->where('in_warranty', $inWarranty)->count();
    }

    /**
     * @param \DateTimeInterface $since
     * @return int
     */
    public function countCreatedSince(\DateTimeInterface $since): int
    {
        return Ticket::query()->where('created_at', '>=', $since)->count();
    }

    /**
     * Linh kiện được dùng nhiều nhất, chỉ tính phiếu ở các trạng thái đã thật sự giữ linh kiện.
     *
     * @param array<int, string> $statuses
     * @param int $limit
     * @return array<int, array{part_id: int, qty: int}>
     */
    public function topParts(array $statuses, int $limit): array
    {
        return Ticket::query()
            ->selectRaw('part_id, sum(qty) as qty')
            ->whereIn('status', $statuses)
            ->groupBy('part_id')
            ->orderByDesc('qty')
            ->orderBy('part_id')
            ->limit($limit)
            ->get()
            ->map(fn ($row) => ['part_id' => (int) $row->part_id, 'qty' => (int) $row->qty])
            ->all();
    }

    /**
     * Phiếu PENDING đã quá lâu: kết quả giữ linh kiện của chúng cần được đối soát.
     *
     * @param int $olderThanSeconds
     * @return Collection
     */
    public function pendingOlderThan(int $olderThanSeconds): Collection
    {
        return Ticket::query()
            ->where('status', TicketStatus::PENDING->value)
            ->where('updated_at', '<=', now()->subSeconds($olderThanSeconds))
            ->orderBy('id')
            ->get();
    }

    /**
     * Đổi trạng thái có điều kiện (chỉ khi còn ở trạng thái cũ) để không ghi đè kết quả của luồng khác.
     *
     * @param Ticket $ticket
     * @param string $from
     * @param string $to
     * @param string|null $failureReason
     * @param array $extra Cột khác ghi cùng lúc (vd unit_price chốt khi giữ được linh kiện)
     * @return bool true nếu đã đổi
     */
    public function transition(Ticket $ticket, string $from, string $to, ?string $failureReason = null, array $extra = []): bool
    {
        $changed = Ticket::query()
            ->where('id', $ticket->id)
            ->where('status', $from)
            ->update(['status' => $to, 'failure_reason' => $failureReason, 'updated_at' => now()] + $extra);

        return $changed === 1;
    }

    /**
     * @param Ticket $ticket
     * @param string|null $from
     * @param string $to
     * @param string|null $note
     * @return void
     */
    public function addEvent(Ticket $ticket, ?string $from, string $to, ?string $note = null): void
    {
        $ticket->events()->create(['from_status' => $from, 'to_status' => $to, 'note' => $note]);
    }
}

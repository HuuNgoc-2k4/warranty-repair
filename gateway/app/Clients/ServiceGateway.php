<?php

namespace App\Clients;

use App\Exceptions\ServiceException;
use App\Support\CircuitBreaker;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ServiceGateway
{
    /**
     * Phải lớn hơn thời gian Repair tối đa mất khi xử lý chưa rõ kết quả (vài lần timeout 3 giây).
     */
    protected const TIMEOUT_SECONDS = 30;

    protected const CONNECT_TIMEOUT_SECONDS = 3;

    /**
     * @return array
     */
    public function devices(): array
    {
        return $this->call('warranty', 'GET', '/devices')['data'];
    }

    /**
     * @param array $data serial, model, purchase_date, warranty_months
     * @param UploadedFile|null $image
     * @return array
     */
    public function registerDevice(array $data, ?UploadedFile $image = null): array
    {
        return $this->call('warranty', 'POST', '/devices', $data, [], $image ? ['image' => $image] : [])['data'];
    }

    /**
     * Multipart không gửi được bằng PUT (PHP không parse), nên khi có ảnh dùng POST kèm _method=PUT.
     *
     * @param string $serial
     * @param array $data model, purchase_date, warranty_months, max_free_repairs, reset_image
     * @param UploadedFile|null $image
     * @return array
     */
    public function updateDevice(string $serial, array $data, ?UploadedFile $image = null): array
    {
        $path = '/devices/'.rawurlencode($serial);
        if ($image) {
            return $this->call('warranty', 'POST', $path, $data + ['_method' => 'PUT'], [], ['image' => $image])['data'];
        }

        return $this->call('warranty', 'PUT', $path, $data)['data'];
    }

    /**
     * @param string $serial
     * @return array
     */
    public function deleteDevice(string $serial): array
    {
        return $this->call('warranty', 'DELETE', '/devices/'.rawurlencode($serial))['data'];
    }

    /**
     * Lấy byte ảnh thiết bị từ Warranty để gateway phục vụ lại cho trình duyệt.
     *
     * @param string $serial
     * @return array{body: string, type: string}
     */
    public function deviceImage(string $serial): array
    {
        $response = $this->send('warranty', 'GET', '/devices/'.rawurlencode($serial).'/image');

        return ['body' => $response->body(), 'type' => (string) $response->header('Content-Type')];
    }

    /**
     * @return array
     */
    public function parts(): array
    {
        return $this->call('inventory', 'GET', '/parts')['data'];
    }

    /**
     * @param int $id
     * @return array
     */
    public function part(int $id): array
    {
        return $this->call('inventory', 'GET', "/parts/{$id}")['data'];
    }

    /**
     * @param int $id
     * @return array
     */
    public function partMovements(int $id): array
    {
        return $this->call('inventory', 'GET', "/parts/{$id}/movements")['data'];
    }

    /**
     * @param array $data
     * @param UploadedFile|null $image
     * @return array
     */
    public function createPart(array $data, ?UploadedFile $image = null): array
    {
        return $this->call('inventory', 'POST', '/parts', $data, [], $image ? ['image' => $image] : [])['data'];
    }

    /**
     * Multipart không gửi được bằng PUT (PHP không parse), nên khi có ảnh dùng POST kèm _method=PUT.
     *
     * @param int $id
     * @param array $data
     * @param UploadedFile|null $image
     * @return array
     */
    public function updatePart(int $id, array $data, ?UploadedFile $image = null): array
    {
        if ($image) {
            return $this->call('inventory', 'POST', "/parts/{$id}", $data + ['_method' => 'PUT'], [], ['image' => $image])['data'];
        }

        return $this->call('inventory', 'PUT', "/parts/{$id}", $data)['data'];
    }

    /**
     * Lấy byte ảnh linh kiện từ Inventory để gateway phục vụ lại cho trình duyệt.
     *
     * @param int $id
     * @return array{body: string, type: string}
     */
    public function partImage(int $id): array
    {
        $response = $this->send('inventory', 'GET', "/parts/{$id}/image");

        return ['body' => $response->body(), 'type' => (string) $response->header('Content-Type')];
    }

    /**
     * Nhập thêm hàng vào kho của một linh kiện.
     *
     * @param int $id
     * @param int $quantity
     * @param string|null $note
     * @return array
     */
    public function stockIn(int $id, int $quantity, ?string $note = null): array
    {
        return $this->call('inventory', 'POST', "/parts/{$id}/stock-in", ['quantity' => $quantity, 'note' => $note])['data'];
    }

    /**
     * @param int $id
     * @return array
     */
    public function deletePart(int $id): array
    {
        return $this->call('inventory', 'DELETE', "/parts/{$id}")['data'];
    }

    /**
     * Thông báo đã gửi cho một phiếu (mới nhất trước).
     *
     * @param int $ticketId
     * @return array
     */
    public function notifications(int $ticketId): array
    {
        return $this->call('notification', 'GET', '/notifications', ['ticket_id' => $ticketId])['data'];
    }

    /**
     * @return array
     */
    public function stats(): array
    {
        return $this->call('repair', 'GET', '/stats')['data'];
    }

    /**
     * @param string|null $status
     * @param int|null $technicianId Chỉ lấy phiếu giao cho kỹ thuật viên này
     * @return array
     */
    public function tickets(?string $status, ?int $technicianId = null): array
    {
        return $this->call('repair', 'GET', '/tickets', array_filter(['status' => $status, 'technician_id' => $technicianId]))['data'];
    }

    /**
     * @param int $id
     * @param string $phone
     * @return array
     */
    public function lookupTicket(int $id, string $phone): array
    {
        return $this->call('repair', 'POST', '/tickets/lookup', ['id' => $id, 'phone' => $phone])['data'];
    }

    /**
     * @param int $id
     * @param int $technicianId
     * @param string $technicianName
     * @return array
     */
    public function assignTicket(int $id, int $technicianId, string $technicianName): array
    {
        return $this->call('repair', 'POST', "/tickets/{$id}/assign", ['technician_id' => $technicianId, 'technician_name' => $technicianName])['data'];
    }

    /**
     * @param int $id
     * @param int $laborFee
     * @return array
     */
    public function quoteTicket(int $id, int $laborFee): array
    {
        return $this->call('repair', 'POST', "/tickets/{$id}/quote", ['labor_fee' => $laborFee])['data'];
    }

    /**
     * @param int $id
     * @return array
     */
    public function ticket(int $id): array
    {
        return $this->call('repair', 'GET', "/tickets/{$id}")['data'];
    }

    /**
     * @param array $data
     * @param string $key Idempotency-Key
     * @param string|null $simulate
     * @return array{status: int, message: string|null, data: array}
     */
    public function createTicket(array $data, string $key, ?string $simulate): array
    {
        return $this->call('repair', 'POST', '/tickets', $data, ['Idempotency-Key' => $key] + $this->simulateHeader($simulate));
    }

    /**
     * @param int $id
     * @param string $status
     * @param string|null $simulate
     * @return array
     */
    public function changeStatus(int $id, string $status, ?string $simulate): array
    {
        return $this->call('repair', 'POST', "/tickets/{$id}/status", ['status' => $status], $this->simulateHeader($simulate))['data'];
    }

    /**
     * @param int $id
     * @param string|null $simulate
     * @return array
     */
    public function cancel(int $id, ?string $simulate): array
    {
        return $this->call('repair', 'POST', "/tickets/{$id}/cancel", [], $this->simulateHeader($simulate))['data'];
    }

    /**
     * Đối soát ngay các phiếu PENDING (older_than=0) thay vì đợi quá hạn.
     *
     * @return array
     */
    public function reconcile(): array
    {
        return $this->call('repair', 'POST', '/tickets/reconcile', ['older_than' => 0])['data'];
    }

    /**
     * @param string|null $simulate
     * @return array<string, string>
     */
    protected function simulateHeader(?string $simulate): array
    {
        return $simulate ? ['X-Simulate' => $simulate] : [];
    }

    /**
     * Gọi một dịch vụ kèm X-Service-Key và đọc kết quả JSON.
     *
     * @param string $service warranty | repair | inventory
     * @param string $method
     * @param string $path
     * @param array $data
     * @param array $headers
     * @param array<string, UploadedFile> $files Có file thì gửi multipart (null trong $data thành chuỗi rỗng)
     * @return array{status: int, message: string|null, data: array}
     * @throws ServiceException
     */
    protected function call(string $service, string $method, string $path, array $data = [], array $headers = [], array $files = []): array
    {
        $response = $this->send($service, $method, $path, $data, $headers, $files);

        return [
            'status' => $response->status(),
            'message' => $response->json('message'),
            'data' => (array) $response->json('data', [])
        ];
    }

    /**
     * Gửi request tới một dịch vụ; mất kết nối hoặc phản hồi lỗi thì ném ServiceException.
     * Mạch của dịch vụ đang mở (lỗi liên tiếp) thì báo lỗi ngay, không chờ timeout.
     *
     * @param string $service
     * @param string $method
     * @param string $path
     * @param array $data
     * @param array $headers
     * @param array<string, UploadedFile> $files
     * @return Response
     * @throws ServiceException
     */
    protected function send(string $service, string $method, string $path, array $data = [], array $headers = [], array $files = []): Response
    {
        $breaker = app(CircuitBreaker::class);
        if ($breaker->isOpen($service)) {
            throw new ServiceException("Dịch vụ {$service} đang tạm ngưng sau nhiều lỗi liên tiếp, vui lòng thử lại sau ít giây.", ServiceException::UNAVAILABLE, 503);
        }

        try {
            $request = Http::baseUrl((string) config("services.{$service}_url"))
                ->withHeaders(['X-Service-Key' => (string) config('services.service_key')] + array_filter(['X-Request-Id' => Context::get('request_id'), 'X-User' => auth()->user()?->email]) + $headers)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS);
            foreach ($files as $name => $file) {
                $request->attach($name, (string) file_get_contents($file->getRealPath()), $file->getClientOriginalName());
            }
            $options = match (true) {
                $method === 'GET' => ['query' => $data],
                (bool) $files => ['multipart' => array_map(fn ($name, $value) => ['name' => $name, 'contents' => (string) $value], array_keys($data), $data)],
                default => ['json' => $data]
            };
            $response = $request->send($method, $path, $options);
        } catch (ConnectionException $e) {
            $breaker->recordFailure($service);
            Log::warning("{$service} {$method} {$path} không kết nối được: {$e->getMessage()}");
            throw new ServiceException("Không kết nối được dịch vụ {$service}.", ServiceException::UNAVAILABLE, 503);
        }

        // Chỉ lỗi phía dịch vụ (5xx) mới tính vào mạch; 4xx là dịch vụ vẫn sống và từ chối có chủ đích
        if ($response->serverError()) {
            $breaker->recordFailure($service);
        } else {
            $breaker->recordSuccess($service);
        }

        if (!$response->successful()) {
            throw new ServiceException(
                (string) $response->json('message', "Dịch vụ {$service} gặp lỗi."),
                (string) $response->json('error_code', 'service_error'),
                $response->status()
            );
        }

        return $response;
    }
}

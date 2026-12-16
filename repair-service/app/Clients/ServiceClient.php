<?php

namespace App\Clients;

use App\Exceptions\BusinessException;
use App\Exceptions\RemoteUnavailableException;
use App\Support\CircuitBreaker;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

abstract class ServiceClient
{
    protected const TIMEOUT_SECONDS = 3;

    protected const CONNECT_TIMEOUT_SECONDS = 2;

    /**
     * @return string
     */
    abstract protected function baseUrl(): string;

    /**
     * @return string
     */
    abstract protected function serviceName(): string;

    /**
     * Gọi dịch vụ khác. 4xx nghiệp vụ → BusinessException (kết quả rõ: từ chối);
     * timeout/mất kết nối/5xx/401 → RemoteUnavailableException (kết quả chưa rõ).
     * Mạch đang mở thì từ chối ngay mà không gọi: với caller đó cũng là "chưa rõ kết quả", nên saga xử lý như timeout.
     *
     * @param string $method
     * @param string $path
     * @param array $data
     * @param array $headers
     * @return array
     * @throws BusinessException
     * @throws RemoteUnavailableException
     */
    protected function send(string $method, string $path, array $data = [], array $headers = []): array
    {
        $breaker = app(CircuitBreaker::class);
        if ($breaker->isOpen($this->serviceName())) {
            Log::warning("{$this->serviceName()} {$method} {$path} bị chặn: mạch đang mở");
            throw new RemoteUnavailableException($this->serviceName());
        }

        try {
            $response = Http::baseUrl($this->baseUrl())
                ->withHeaders(['X-Service-Key' => (string) config('services.service_key')] + $this->traceHeaders() + $headers)
                ->acceptJson()
                ->timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->send($method, $path, $method === 'GET' ? ['query' => $data] : ['json' => $data]);
        } catch (ConnectionException $e) {
            $breaker->recordFailure($this->serviceName());
            Log::warning("{$this->serviceName()} {$method} {$path} không phản hồi: {$e->getMessage()}");
            throw new RemoteUnavailableException($this->serviceName());
        }

        // Chỉ lỗi phía dịch vụ (5xx) mới tính vào mạch; 4xx là dịch vụ vẫn sống và từ chối có chủ đích
        if ($response->serverError()) {
            $breaker->recordFailure($this->serviceName());
        } else {
            $breaker->recordSuccess($this->serviceName());
        }

        if ($response->successful()) {
            return (array) $response->json('data', []);
        }

        $status = $response->status();
        $isClientError = $status >= 400 && $status < 500 && !in_array($status, [401, 403, 429], true);
        if (!$isClientError) {
            Log::warning("{$this->serviceName()} {$method} {$path} trả {$status}");
            throw new RemoteUnavailableException($this->serviceName());
        }

        throw new BusinessException(
            (string) $response->json('message', 'Dịch vụ từ chối yêu cầu.'),
            (string) $response->json('error_code', 'business_error'),
            $status
        );
    }

    /**
     * Mã truy vết và người thao tác của request đang xử lý, chuyển tiếp để dịch vụ sau ghi log/sổ kho cùng một mã và người.
     *
     * @return array<string, string>
     */
    protected function traceHeaders(): array
    {
        return array_filter(['X-Request-Id' => Context::get('request_id'), 'X-User' => Context::get('actor')]);
    }
}

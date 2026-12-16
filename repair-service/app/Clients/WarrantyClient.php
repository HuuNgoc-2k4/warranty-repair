<?php

namespace App\Clients;

class WarrantyClient extends ServiceClient
{
    /**
     * @return string
     */
    protected function baseUrl(): string
    {
        return (string) config('services.warranty_url');
    }

    /**
     * @return string
     */
    protected function serviceName(): string
    {
        return 'warranty';
    }

    /**
     * Tra cứu bảo hành theo serial (chỉ đọc nên có thể gọi lại an toàn).
     *
     * @param string $serial
     * @return array
     */
    public function check(string $serial): array
    {
        return $this->send('GET', '/warranty/'.rawurlencode($serial));
    }

    /**
     * Ghi nhận một lần sửa bảo hành đã xong, idempotent theo ref nên timeout rồi gửi lại không đếm hai lần.
     *
     * @param string $serial
     * @param string $ref
     * @return array
     */
    public function recordRepair(string $serial, string $ref): array
    {
        return $this->send('POST', '/warranty/'.rawurlencode($serial).'/repairs', ['ref' => $ref]);
    }
}

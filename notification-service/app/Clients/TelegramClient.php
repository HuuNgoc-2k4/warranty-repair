<?php

namespace App\Clients;

use App\Exceptions\DeliveryFailedException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class TelegramClient
{
    protected const TIMEOUT_SECONDS = 5;

    protected const CONNECT_TIMEOUT_SECONDS = 3;

    /**
     * Chỉ gửi thật khi đã có cả token lẫn chat_id.
     *
     * @return bool
     */
    public function isConfigured(): bool
    {
        return (string) config('services.telegram.bot_token') !== '' && (string) config('services.telegram.chat_id') !== '';
    }

    /**
     * Gửi một tin văn bản (không dùng parse_mode nên nội dung khách nhập không bị hiểu thành định dạng).
     * Không bao giờ ghi URL vào log vì URL chứa token của bot.
     *
     * @param string $text
     * @return void
     * @throws DeliveryFailedException
     */
    public function send(string $text): void
    {
        $url = rtrim((string) config('services.telegram.api_url'), '/').'/bot'.config('services.telegram.bot_token').'/sendMessage';

        try {
            $response = Http::timeout(self::TIMEOUT_SECONDS)
                ->connectTimeout(self::CONNECT_TIMEOUT_SECONDS)
                ->post($url, ['chat_id' => config('services.telegram.chat_id'), 'text' => $text]);
        } catch (ConnectionException) {
            Log::warning('Telegram không kết nối được');
            throw new DeliveryFailedException('Không kết nối được Telegram.');
        }

        if (!$response->successful()) {
            Log::warning('Telegram từ chối tin nhắn', ['status' => $response->status(), 'description' => $response->json('description')]);
            throw new DeliveryFailedException('Telegram từ chối tin nhắn.');
        }
    }
}

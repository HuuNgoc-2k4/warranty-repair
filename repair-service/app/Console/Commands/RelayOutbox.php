<?php

namespace App\Console\Commands;

use App\Services\OutboxService;
use Illuminate\Console\Command;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Log;

class RelayOutbox extends Command
{
    protected const DEFAULT_SLEEP_SECONDS = 2;

    protected $signature = 'outbox:relay {--once : Chạy một lượt rồi thoát} {--sleep=2 : Số giây nghỉ giữa các lượt}';

    protected $description = 'Gửi các sự kiện trong outbox sang notification-service (chạy nền liên tục, hoặc --once)';

    /**
     * @param OutboxService $outboxService
     * @return int
     */
    public function handle(OutboxService $outboxService): int
    {
        $sleep = max(1, (int) ($this->option('sleep') ?: self::DEFAULT_SLEEP_SECONDS));

        do {
            try {
                $summary = $outboxService->relayPending();
                if ($summary['sent'] + $summary['failed'] > 0) {
                    $this->info("Outbox: gửi {$summary['sent']}, lỗi {$summary['failed']}.");
                }
            } catch (QueryException $e) {
                // Container relay có thể khởi động trước khi migrate xong: ghi log rồi thử lại lượt sau
                Log::warning('Outbox chưa sẵn sàng: '.$e->getMessage());
            }
            if ($this->option('once')) {
                break;
            }
            sleep($sleep);
        } while (true);

        return self::SUCCESS;
    }
}

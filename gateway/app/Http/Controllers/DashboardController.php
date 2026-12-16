<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Exceptions\ServiceException;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * @param ServiceGateway $services
     */
    public function __construct(protected ServiceGateway $services)
    {
    }

    /**
     * Tổng hợp số liệu từ cả ba dịch vụ. Mỗi nguồn lỗi độc lập nên dịch vụ nào chết thì chỉ ô đó hiện "không lấy được".
     *
     * @return View
     */
    public function index(): View
    {
        // 1. Lấy từng nguồn, nguồn lỗi để null
        $stats = $this->fetch(fn () => $this->services->stats());
        $devices = $this->fetch(fn () => $this->services->devices());
        $parts = $this->fetch(fn () => $this->services->parts());

        // 2. Ghép dữ liệu: tên linh kiện dùng nhiều lấy từ Inventory vì Repair chỉ biết part_id
        $names = $parts === null ? [] : array_column($parts, 'name', 'id');

        return view('dashboard', [
            'stats' => $stats,
            'warranty' => $devices === null ? null : [
                'total' => count($devices),
                'valid' => count(array_filter($devices, fn (array $device) => $device['valid']))
            ],
            'lowStock' => $parts === null ? null : array_values(array_filter($parts, fn (array $part) => $part['is_low_stock'] ?? false)),
            'topParts' => $stats === null ? null : array_map(
                fn (array $row) => $row + ['name' => $names[$row['part_id']] ?? '#'.$row['part_id']],
                $stats['top_parts']
            )
        ]);
    }

    /**
     * @param callable $loader
     * @return array|null null khi dịch vụ không trả lời
     */
    protected function fetch(callable $loader): ?array
    {
        try {
            return $loader();
        } catch (ServiceException) {
            return null;
        }
    }
}

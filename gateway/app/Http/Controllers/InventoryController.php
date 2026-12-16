<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Exceptions\ServiceException;
use App\Validators\PartValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Http\Response;
use Illuminate\View\View;

class InventoryController extends Controller
{
    /**
     * URL ảnh có ?v=tên-file nên đổi ảnh là đổi URL, cache được lâu.
     */
    protected const IMAGE_CACHE_SECONDS = 86400;

    /**
     * @param ServiceGateway $services
     * @param PartValidator $partValidator
     */
    public function __construct(
        protected ServiceGateway $services,
        protected PartValidator $partValidator
    ) {
    }

    /**
     * @return View
     */
    public function index(): View
    {
        try {
            $parts = $this->services->parts();
        } catch (ServiceException $e) {
            $parts = [];
            session()->now('error', $e->getMessage());
        }

        return view('inventory.index', ['parts' => $parts]);
    }

    /**
     * Nội dung drawer lịch sử xuất nhập kho của một linh kiện (trang kho tải bằng fetch).
     *
     * @param int $id
     * @return View
     */
    public function movements(int $id): View
    {
        try {
            $part = $this->services->part($id);
            $movements = $this->services->partMovements($id);
        } catch (ServiceException $e) {
            return view('inventory.partials.movements', ['error' => $e->getMessage()]);
        }

        return view('inventory.partials.movements', ['part' => $part, 'movements' => $movements]);
    }

    /**
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['name', 'type', 'brand', 'price', 'low_stock_threshold', 'image', 'description', 'available']);
        $validator = $this->partValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Inventory tạo linh kiện (ảnh do Inventory lưu, không có ảnh thì để trống, giao diện dùng ảnh mẫu theo loại)
        try {
            $part = $this->services->createPart(Arr::except($input, ['image']), $request->file('image'));
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('inventory.index')->with('success', "Đã thêm linh kiện {$part['name']}.");
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['name', 'type', 'brand', 'price', 'low_stock_threshold', 'image', 'reset_image', 'description', 'stock_delta']);
        $validator = $this->partValidator->updateValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Inventory cập nhật: ảnh mới thay ảnh cũ, reset_image bỏ ảnh về ảnh mẫu, không chọn gì thì giữ nguyên
        try {
            $part = $this->services->updatePart($id, Arr::except($input, ['image']), $request->file('image'));
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('inventory.index')->with('success', "Đã cập nhật linh kiện {$part['name']}.");
    }

    /**
     * Nhập thêm hàng vào kho, xong quay lại trang kho và mở lại drawer lịch sử của linh kiện đó.
     *
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function stockIn(Request $request, int $id): RedirectResponse
    {
        $back = redirect()->route('inventory.index', ['part' => $id]);

        // 1. Validate dữ liệu
        $input = $request->only(['quantity', 'note']);
        $validator = $this->partValidator->stockInValidator($input);
        if ($validator->fails()) {
            return $back->withErrors($validator);
        }

        // 2. Gọi Inventory cộng kho
        try {
            $part = $this->services->stockIn($id, (int) $input['quantity'], $input['note'] ?? null);
        } catch (ServiceException $e) {
            return $back->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return $back->with('success', "Đã nhập thêm {$input['quantity']} {$part['name']}, còn {$part['available']}.");
    }

    /**
     * @param int $id
     * @return RedirectResponse
     */
    public function destroy(int $id): RedirectResponse
    {
        try {
            $part = $this->services->deletePart($id);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('inventory.index')->with('success', "Đã xoá linh kiện {$part['name']} khỏi danh mục.");
    }

    /**
     * Phục vụ ảnh linh kiện lấy từ Inventory (cần đăng nhập), chưa có ảnh thì 404 và giao diện dùng ảnh mẫu.
     *
     * @param int $id
     * @return Response
     */
    public function image(int $id): Response
    {
        try {
            $image = $this->services->partImage($id);
        } catch (ServiceException) {
            abort(404);
        }

        return response($image['body'], 200, ['Content-Type' => $image['type'], 'Cache-Control' => 'private, max-age='.self::IMAGE_CACHE_SECONDS]);
    }
}

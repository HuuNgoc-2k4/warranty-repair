<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Enums\PartType;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Str;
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
    public function index(Request $request): View
    {
        try {
            $parts = $this->services->parts();
        } catch (ServiceException $e) {
            $parts = [];
            session()->now('error', $e->getMessage());
        }

        $category = $request->string('category')->toString();
        $types = array_column(PartType::QUICK_FILTERS[$category] ?? [], 'value');
        $stock = $request->string('stock')->toString();
        $query = $request->string('q')->trim()->toString();
        $needle = strtolower(Str::ascii($query, 'vi'));
        $matches = array_values(array_filter($parts, static function ($part) use ($types, $stock, $needle) {
            if ($types && !in_array($part['type'] ?? '', $types, true)) {
                return false;
            }
            if (($stock === 'available' && $part['available'] <= 0) || ($stock === 'empty' && $part['available'] > 0)) {
                return false;
            }
            $text = '#'.$part['id'].' '.$part['name'].' '.($part['brand'] ?? '').' '.($part['description'] ?? '');
            return $needle === '' || str_contains(strtolower(Str::ascii($text, 'vi')), $needle);
        }));
        $perPage = 25;
        $page = max(1, min($request->integer('page', 1), (int) ceil(count($matches) / $perPage)));
        $products = new LengthAwarePaginator(array_slice($matches, ($page - 1) * $perPage, $perPage), count($matches), $perPage, $page, [
            'path' => route('inventory.index'),
            'query' => $request->only(['q', 'category', 'stock']),
        ]);

        return view('inventory.index', compact('products', 'query', 'stock', 'category'));
    }

    /**
     * @return View
     */
    public function create(): View
    {
        return view('inventory.form', ['part' => null]);
    }

    /**
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['name', 'type', 'brand', 'price', 'image', 'description', 'available']);
        $validator = $this->partValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Inventory tạo linh kiện (ảnh do Inventory lưu; không có ảnh thì để trống, giao diện dùng ảnh mẫu theo loại)
        try {
            $part = $this->services->createPart(Arr::except($input, ['image']), $request->file('image'));
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('inventory.index')->with('success', "Đã thêm linh kiện {$part['name']}.");
    }

    /**
     * @param int $id
     * @return View|RedirectResponse
     */
    public function edit(int $id): View|RedirectResponse
    {
        try {
            $part = $this->services->part($id);
        } catch (ServiceException $e) {
            return redirect()->route('inventory.index')->with('error', $e->getMessage());
        }

        return view('inventory.form', ['part' => $part]);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return RedirectResponse
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['name', 'type', 'brand', 'price', 'image', 'reset_image', 'description', 'stock_delta']);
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
     * Phục vụ ảnh linh kiện lấy từ Inventory (cần đăng nhập); chưa có ảnh thì 404 và giao diện dùng ảnh mẫu.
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

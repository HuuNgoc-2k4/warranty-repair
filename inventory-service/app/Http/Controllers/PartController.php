<?php

namespace App\Http\Controllers;

use App\Services\InventoryService;
use App\Validators\PartValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PartController extends Controller
{
    /**
     * Các field thông tin danh mục mà client được gửi lên.
     */
    protected const INFO_FIELDS = ['name', 'type', 'brand', 'price', 'description', 'low_stock_threshold'];

    /**
     * @param InventoryService $inventoryService
     * @param PartValidator $partValidator
     */
    public function __construct(
        protected InventoryService $inventoryService,
        protected PartValidator $partValidator
    ) {
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->inventoryService->listParts($request->boolean('low_stock'))]);
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function movements(int $id): JsonResponse
    {
        return response()->json(['data' => $this->inventoryService->listMovements($id)]);
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function show(int $id): JsonResponse
    {
        return response()->json(['data' => $this->inventoryService->findPart($id)]);
    }

    /**
     * @param int $id
     * @return StreamedResponse
     */
    public function image(int $id): StreamedResponse
    {
        return $this->inventoryService->imageResponse($id);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Chỉ lấy field cần (ảnh là file nên tách riêng khỏi $data)
        $input = $request->only([...self::INFO_FIELDS, 'available', 'image']);

        // 2. Validate dữ liệu
        $validator = $this->partValidator->storeValidator($input);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service xử lý và phản hồi
        $part = $this->inventoryService->createPart(Arr::except($input, ['image']), $request->file('image'));

        return response()->json(['data' => $part], 201);
    }

    /**
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(Request $request, int $id): JsonResponse
    {
        // 1. Chỉ lấy field cần (ảnh là file nên tách riêng khỏi $data)
        $input = $request->only([...self::INFO_FIELDS, 'stock_delta', 'image', 'reset_image']);

        // 2. Validate dữ liệu
        $validator = $this->partValidator->updateValidator($input);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service xử lý và phản hồi
        $part = $this->inventoryService->updatePart(
            $id,
            Arr::except($input, ['image', 'reset_image']),
            $request->file('image'),
            $request->boolean('reset_image')
        );

        return response()->json(['data' => $part]);
    }

    /**
     * Nhập thêm hàng vào kho của một linh kiện.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function stockIn(Request $request, int $id): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $input = $request->only(['quantity', 'note']);

        // 2. Validate dữ liệu
        $validator = $this->partValidator->stockInValidator($input);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service xử lý và phản hồi
        $part = $this->inventoryService->receiveStock($id, (int) $input['quantity'], $input['note'] ?? null);

        return response()->json(['data' => $part]);
    }

    /**
     * @param int $id
     * @return JsonResponse
     */
    public function destroy(int $id): JsonResponse
    {
        return response()->json(['data' => $this->inventoryService->deactivatePart($id)]);
    }

    /**
     * @param string $message
     * @return JsonResponse
     */
    protected function validationError(string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'error_code' => 'validation_failed'], 422);
    }
}

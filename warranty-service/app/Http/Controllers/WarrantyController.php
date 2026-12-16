<?php

namespace App\Http\Controllers;

use App\Services\WarrantyService;
use App\Validators\DeviceValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Symfony\Component\HttpFoundation\StreamedResponse;

class WarrantyController extends Controller
{
    /**
     * @param WarrantyService $warrantyService
     * @param DeviceValidator $deviceValidator
     */
    public function __construct(
        protected WarrantyService $warrantyService,
        protected DeviceValidator $deviceValidator
    ) {
    }

    /**
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        return response()->json(['data' => $this->warrantyService->listDevices()]);
    }

    /**
     * @param string $serial
     * @return JsonResponse
     */
    public function show(string $serial): JsonResponse
    {
        return response()->json(['data' => $this->warrantyService->check($serial)]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $data = $request->only(['serial', 'model', 'purchase_date', 'warranty_months', 'max_free_repairs', 'image']);

        // 2. Validate dữ liệu
        $validator = $this->deviceValidator->storeValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service đăng ký và phản hồi
        return response()->json(['data' => $this->warrantyService->register(Arr::except($data, ['image']), $request->file('image'))], 201);
    }

    /**
     * Ảnh thiết bị, chưa có ảnh thì 404.
     *
     * @param string $serial
     * @return StreamedResponse
     */
    public function image(string $serial): StreamedResponse
    {
        return $this->warrantyService->imageResponse($serial);
    }

    /**
     * @param Request $request
     * @param string $serial
     * @return JsonResponse
     */
    public function update(Request $request, string $serial): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $data = $request->only(['model', 'purchase_date', 'warranty_months', 'max_free_repairs', 'image', 'reset_image']);

        // 2. Validate dữ liệu
        $validator = $this->deviceValidator->updateValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service cập nhật và phản hồi
        return response()->json(['data' => $this->warrantyService->update($serial, Arr::except($data, ['image', 'reset_image']), $request->file('image'), $request->boolean('reset_image'))]);
    }

    /**
     * Xoá (ẩn) thiết bị khỏi danh sách.
     *
     * @param string $serial
     * @return JsonResponse
     */
    public function destroy(string $serial): JsonResponse
    {
        return response()->json(['data' => $this->warrantyService->deactivate($serial)]);
    }

    /**
     * @param Request $request
     * @param string $serial
     * @return JsonResponse
     */
    public function recordRepair(Request $request, string $serial): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $data = $request->only(['ref']);

        // 2. Validate dữ liệu
        $validator = $this->deviceValidator->repairValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service và phản hồi: 201 ghi nhận lần đầu, 200 gửi lại cùng ref
        $result = $this->warrantyService->recordRepair($serial, $data['ref']);

        return response()->json(['data' => $result['device']], $result['created'] ? 201 : 200);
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

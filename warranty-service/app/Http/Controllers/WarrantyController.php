<?php

namespace App\Http\Controllers;

use App\Services\WarrantyService;
use App\Validators\DeviceValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
        $data = $request->only(['serial', 'model', 'purchase_date', 'warranty_months']);

        // 2. Validate dữ liệu
        $validator = $this->deviceValidator->storeValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service đăng ký và phản hồi
        return response()->json(['data' => $this->warrantyService->register($data)], 201);
    }

    /**
     * @param Request $request
     * @param string $serial
     * @return JsonResponse
     */
    public function update(Request $request, string $serial): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $data = $request->only(['model', 'purchase_date', 'warranty_months']);

        // 2. Validate dữ liệu
        $validator = $this->deviceValidator->updateValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service cập nhật và phản hồi
        return response()->json(['data' => $this->warrantyService->update($serial, $data)]);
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

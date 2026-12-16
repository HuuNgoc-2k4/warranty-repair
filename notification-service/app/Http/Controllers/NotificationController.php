<?php

namespace App\Http\Controllers;

use App\Services\NotificationService;
use App\Validators\NotificationValidator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    /**
     * @param NotificationService $notificationService
     * @param NotificationValidator $notificationValidator
     */
    public function __construct(
        protected NotificationService $notificationService,
        protected NotificationValidator $notificationValidator
    ) {
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        // 1. Validate bộ lọc
        $data = $request->only(['ticket_id']);
        $validator = $this->notificationValidator->indexValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 2. Gọi Service và phản hồi
        return response()->json(['data' => $this->notificationService->list(isset($data['ticket_id']) ? (int) $data['ticket_id'] : null)]);
    }

    /**
     * @param Request $request
     * @return JsonResponse
     */
    public function store(Request $request): JsonResponse
    {
        // 1. Chỉ lấy field cần
        $data = $request->only(['event_id', 'type', 'ticket_id', 'serial', 'customer', 'to_status']);

        // 2. Validate dữ liệu
        $validator = $this->notificationValidator->storeValidator($data);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->first());
        }

        // 3. Gọi Service gửi tin và phản hồi: 201 xử lý lần đầu, 200 nhận lại cùng event_id
        $result = $this->notificationService->deliver($data);

        return response()->json(['data' => $result['notification']], $result['created'] ? 201 : 200);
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

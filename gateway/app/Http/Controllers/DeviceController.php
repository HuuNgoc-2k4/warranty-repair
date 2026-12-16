<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Exceptions\ServiceException;
use App\Validators\DeviceValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Arr;
use Illuminate\View\View;

class DeviceController extends Controller
{
    protected const IMAGE_CACHE_SECONDS = 86400;

    /**
     * @param ServiceGateway $services
     * @param DeviceValidator $deviceValidator
     */
    public function __construct(
        protected ServiceGateway $services,
        protected DeviceValidator $deviceValidator
    ) {
    }

    /**
     * @return View
     */
    public function index(): View
    {
        // Warranty lỗi thì vẫn hiện trang kèm thông báo
        try {
            $devices = $this->services->devices();
        } catch (ServiceException $e) {
            $devices = [];
            session()->now('error', $e->getMessage());
        }

        return view('devices.index', ['devices' => $devices]);
    }

    /**
     * @param Request $request
     * @return RedirectResponse
     */
    public function store(Request $request): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['serial', 'model', 'purchase_date', 'warranty_months', 'max_free_repairs', 'image']);
        $validator = $this->deviceValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Warranty đăng ký thiết bị
        try {
            $device = $this->services->registerDevice(Arr::except($input, ['image']), $request->file('image'));
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('devices.index')->with('success', "Đã đăng ký thiết bị {$device['serial']}.");
    }

    /**
     * @param Request $request
     * @param string $serial
     * @return RedirectResponse
     */
    public function update(Request $request, string $serial): RedirectResponse
    {
        // 1. Validate dữ liệu
        $input = $request->only(['model', 'purchase_date', 'warranty_months', 'max_free_repairs', 'image', 'reset_image']);
        $validator = $this->deviceValidator->updateValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Warranty cập nhật: ảnh mới thay ảnh cũ, reset_image bỏ ảnh, không chọn gì thì giữ nguyên
        try {
            $this->services->updateDevice($serial, Arr::except($input, ['image']), $request->file('image'));
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('devices.index')->with('success', "Đã cập nhật thiết bị {$serial}.");
    }

    /**
     * @param string $serial
     * @return RedirectResponse
     */
    public function destroy(string $serial): RedirectResponse
    {
        try {
            $this->services->deleteDevice($serial);
        } catch (ServiceException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('devices.index')->with('success', "Đã xóa thiết bị {$serial}.");
    }

    /**
     * Phục vụ ảnh thiết bị lấy từ Warranty (cần đăng nhập), chưa có ảnh thì 404.
     *
     * @param string $serial
     * @return Response
     */
    public function image(string $serial): Response
    {
        try {
            $image = $this->services->deviceImage($serial);
        } catch (ServiceException) {
            abort(404);
        }

        return response($image['body'], 200, ['Content-Type' => $image['type'], 'Cache-Control' => 'private, max-age='.self::IMAGE_CACHE_SECONDS]);
    }
}

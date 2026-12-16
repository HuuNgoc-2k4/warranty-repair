<?php

namespace App\Http\Controllers;

use App\Clients\ServiceGateway;
use App\Exceptions\ServiceException;
use App\Validators\DeviceValidator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DeviceController extends Controller
{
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
        $input = $request->only(['serial', 'model', 'purchase_date', 'warranty_months']);
        $validator = $this->deviceValidator->storeValidator($input);
        if ($validator->fails()) {
            return back()->withInput()->withErrors($validator);
        }

        // 2. Gọi Warranty đăng ký thiết bị
        try {
            $device = $this->services->registerDevice($input);
        } catch (ServiceException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        // 3. Phản hồi
        return redirect()->route('devices.index')->with('success', "Đã đăng ký thiết bị {$device['serial']}.");
    }
}

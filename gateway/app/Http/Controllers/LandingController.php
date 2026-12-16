<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class LandingController extends Controller
{
    /**
     * Hiển thị trang landing công khai (dữ liệu mẫu cứng nằm trong view).
     *
     * @return View
     */
    public function index(): View
    {
        // 1. Không cần validate hay gọi dịch vụ nào
        // 2. Trả view, dữ liệu demo do view tự khai báo
        return view('landing');
    }
}

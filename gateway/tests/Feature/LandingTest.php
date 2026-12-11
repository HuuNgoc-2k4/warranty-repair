<?php

namespace Tests\Feature;

use Tests\TestCase;

class LandingTest extends TestCase
{
    /**
     * Landing công khai: khách chưa đăng nhập vẫn xem được và thấy đủ các section.
     */
    public function test_landing_is_public_and_has_main_sections(): void
    {
        $response = $this->get('/landing');

        $response->assertOk();
        foreach (['hero', 'services', 'tracking', 'technicians', 'plans', 'footer'] as $id) {
            $response->assertSee('id="'.$id.'"', false);
        }
        $response->assertSee('Tạo phiếu tiếp nhận');
        $response->assertSee('Khuyên dùng');
    }

    /**
     * Mọi trang công khai và trang đăng nhập dùng chung một layout (header + footer giống nhau).
     */
    public function test_public_pages_share_one_layout(): void
    {
        foreach (['/', '/landing', '/dich-vu', '/quy-trinh', '/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('id="footer"', false)->assertSee('Điều hướng chính');
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Part;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PartCrudTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, mixed>
     */
    protected function payload(array $override = []): array
    {
        return $override + ['name' => 'RAM 16GB', 'type' => 'STORAGE', 'brand' => 'Kingston', 'price' => 1500000, 'description' => 'DDR4', 'available' => 7];
    }

    /**
     * Thêm linh kiện trả 201 kèm tồn kho ban đầu; thiếu key bị từ chối.
     */
    public function test_creates_part(): void
    {
        $this->postJson('/parts', $this->payload())->assertStatus(401);

        $this->postJson('/parts', $this->payload(), $this->serviceHeaders())
            ->assertCreated()
            ->assertJsonPath('data.name', 'RAM 16GB')
            ->assertJsonPath('data.available', 7);
        $this->assertSame(1, Part::query()->count());
    }

    /**
     * @return array<string, string>
     */
    protected function multipartHeaders(): array
    {
        return $this->serviceHeaders() + ['Accept' => 'application/json'];
    }

    /**
     * Ảnh tải lên được lưu trên disk dưới tên ngẫu nhiên và phục vụ lại qua GET /parts/{id}/image.
     */
    public function test_stores_and_serves_uploaded_image(): void
    {
        Storage::fake('local');

        $id = $this->post('/parts', $this->payload(['image' => UploadedFile::fake()->image('anh-cua-toi.jpg')]), $this->multipartHeaders())
            ->assertCreated()->json('data.id');

        $path = Part::query()->findOrFail($id)->image;
        $this->assertStringStartsWith('parts/', $path);
        $this->assertStringNotContainsString('anh-cua-toi', $path);
        Storage::disk('local')->assertExists($path);
        $this->get("/parts/{$id}/image", $this->serviceHeaders())->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $this->get("/parts/{$id}/image")->assertStatus(401);
    }

    /**
     * Linh kiện không có ảnh trả 404 image_not_found để gateway dùng ảnh mẫu.
     */
    public function test_part_without_image_returns_404(): void
    {
        $id = $this->post('/parts', $this->payload(), $this->multipartHeaders())->assertCreated()->assertJsonPath('data.image', null)->json('data.id');

        $this->getJson("/parts/{$id}/image", $this->serviceHeaders())->assertStatus(404)->assertJsonPath('error_code', 'image_not_found');
    }

    /**
     * Ảnh mới thay ảnh cũ (xoá byte cũ); không gửi ảnh thì giữ nguyên; reset_image bỏ ảnh.
     */
    public function test_update_replaces_keeps_or_resets_image(): void
    {
        Storage::fake('local');
        $id = $this->post('/parts', $this->payload(['image' => UploadedFile::fake()->image('a.png')]), $this->multipartHeaders())->json('data.id');
        $first = Part::query()->findOrFail($id)->image;

        $this->post("/parts/{$id}", $this->payload(['_method' => 'PUT', 'image' => UploadedFile::fake()->image('b.webp')]), $this->multipartHeaders())->assertOk();
        $second = Part::query()->findOrFail($id)->image;
        $this->assertNotSame($first, $second);
        Storage::disk('local')->assertMissing($first);
        Storage::disk('local')->assertExists($second);

        $this->putJson("/parts/{$id}", $this->payload(['price' => 5]), $this->serviceHeaders())->assertOk();
        $this->assertSame($second, Part::query()->findOrFail($id)->image);

        $this->putJson("/parts/{$id}", $this->payload(['reset_image' => true]), $this->serviceHeaders())->assertOk()->assertJsonPath('data.image', null);
        Storage::disk('local')->assertMissing($second);
    }

    /**
     * Thêm bị từ chối (trùng tên) thì không để lại file ảnh mồ côi.
     */
    public function test_rejected_create_leaves_no_orphan_image(): void
    {
        Storage::fake('local');
        $this->post('/parts', $this->payload(), $this->multipartHeaders())->assertCreated();

        $this->post('/parts', $this->payload(['image' => UploadedFile::fake()->image('a.jpg')]), $this->multipartHeaders())->assertStatus(409);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    /**
     * Gửi lại cùng tên không tạo bản thứ hai.
     */
    public function test_duplicate_name_is_rejected(): void
    {
        $this->postJson('/parts', $this->payload(), $this->serviceHeaders())->assertCreated();

        $this->postJson('/parts', $this->payload(), $this->serviceHeaders())
            ->assertStatus(409)->assertJsonPath('error_code', 'part_exists');
        $this->assertSame(1, Part::query()->count());
    }

    /**
     * Dữ liệu sai bị chặn 422.
     */
    public function test_validates_input(): void
    {
        $this->postJson('/parts', $this->payload(['price' => -1]), $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/parts', $this->payload(['type' => 'Bộ nhớ']), $this->serviceHeaders())->assertStatus(422);
        $this->postJson('/parts', $this->payload(['type' => null]), $this->serviceHeaders())->assertStatus(422);
        $this->post('/parts', $this->payload(['image' => UploadedFile::fake()->create('x.svg', 5, 'image/svg+xml')]), $this->serviceHeaders() + ['Accept' => 'application/json'])
            ->assertStatus(422);
        $this->postJson('/parts', ['available' => 1], $this->serviceHeaders())->assertStatus(422)->assertJsonPath('error_code', 'validation_failed');
    }

    /**
     * Sửa thông tin và cộng/trừ kho bằng stock_delta.
     */
    public function test_updates_info_and_adjusts_stock(): void
    {
        $part = $this->makePart(5);

        $this->putJson("/parts/{$part->id}", $this->payload(['name' => 'Tên mới', 'stock_delta' => 3]), $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.name', 'Tên mới')->assertJsonPath('data.available', 8);
        $this->putJson("/parts/{$part->id}", $this->payload(['name' => 'Tên mới', 'stock_delta' => -8]), $this->serviceHeaders())
            ->assertOk()->assertJsonPath('data.available', 0);
    }

    /**
     * Không cho giảm kho âm; thông tin cũng không bị đổi vì cùng một giao dịch.
     */
    public function test_cannot_adjust_stock_below_zero(): void
    {
        $part = $this->makePart(2);

        $this->putJson("/parts/{$part->id}", $this->payload(['name' => 'Đổi tên', 'stock_delta' => -3]), $this->serviceHeaders())
            ->assertStatus(409)->assertJsonPath('error_code', 'out_of_stock');
        $part->refresh();
        $this->assertSame(2, $part->available);
        $this->assertNotSame('Đổi tên', $part->name);
    }

    /**
     * Đổi tên trùng linh kiện khác bị từ chối.
     */
    public function test_rename_to_existing_name_is_rejected(): void
    {
        $a = $this->makePart();
        $b = $this->makePart();

        $this->putJson("/parts/{$b->id}", $this->payload(['name' => $a->name]), $this->serviceHeaders())
            ->assertStatus(409)->assertJsonPath('error_code', 'part_exists');
    }

    /**
     * Xoá là ẩn: biến khỏi danh sách, không nhận lượt giữ mới, dòng vẫn còn, xoá lại vẫn ổn.
     */
    public function test_delete_hides_part_without_removing_row(): void
    {
        $part = $this->makePart(5);

        $this->deleteJson("/parts/{$part->id}", [], $this->serviceHeaders())->assertOk();
        $this->deleteJson("/parts/{$part->id}", [], $this->serviceHeaders())->assertStatus(404);
        $this->getJson('/parts', $this->serviceHeaders())->assertJsonCount(0, 'data');
        $this->getJson("/parts/{$part->id}", $this->serviceHeaders())->assertStatus(404);
        $this->postJson('/reservations', ['ref' => 'T9', 'part_id' => $part->id, 'qty' => 1], $this->serviceHeaders())
            ->assertStatus(404)->assertJsonPath('error_code', 'part_not_found');
        $this->assertSame(1, Part::query()->count());
    }

    /**
     * Lượt giữ tạo trước khi ẩn linh kiện vẫn trả lại kho được.
     */
    public function test_existing_reservation_can_still_be_released_after_delete(): void
    {
        $part = $this->makePart(5);
        $this->postJson('/reservations', ['ref' => 'T1', 'part_id' => $part->id, 'qty' => 2], $this->serviceHeaders())->assertCreated();
        $this->deleteJson("/parts/{$part->id}", [], $this->serviceHeaders())->assertOk();

        $this->postJson('/reservations/T1/release', [], $this->serviceHeaders())->assertOk();
        $this->assertSame(5, $part->refresh()->available);
    }
}

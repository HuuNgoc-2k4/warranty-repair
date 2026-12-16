<?php

namespace Database\Seeders;

use App\Enums\PartType;
use App\Models\Part;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use PharData;
use RuntimeException;

class KccCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $folder = database_path('catalog');
        $catalog = json_decode(file_get_contents("$folder/kccshop.json"), true, flags: JSON_THROW_ON_ERROR);
        if (!$catalog) {
            throw new RuntimeException('Danh mục KCCShop trống.');
        }
        $archive = new PharData("$folder/kccshop-images.tar");
        $disk = Storage::disk(config('filesystems.part_images'));
        $imported = Part::whereNotNull('kcc_id')->pluck('kcc_id')->flip();
        $new = [];
        foreach ($catalog as $item) {
            if ($imported->has($item['id'])) {
                continue;
            }
            $file = $item['id'].'.webp';
            $path = 'parts/kcc/'.$file;
            if (!$disk->put($path, $archive[$file]->getContent())) {
                throw new RuntimeException("Không ghi được ảnh $file");
            }
            $new[] = [
                'kcc_id' => $item['id'],
                'name' => $item['name'],
                'type' => PartType::from($item['type'])->value,
                'price' => $item['price'],
                'source_url' => $item['url'],
                'description' => $item['description'] ?: null,
                'image' => $path,
                'available' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        $fixtures = json_decode(file_get_contents("$folder/legacy-fixtures.json"), true, flags: JSON_THROW_ON_ERROR);
        DB::transaction(function () use ($new, $fixtures) {
            foreach (array_chunk($new, 80) as $batch) {
                Part::insert($batch);
            }
            // Giữ nguyên ID để các lượt giữ kho và phiếu cũ vẫn tham chiếu được.
            $legacy = Part::whereNull('kcc_id')->whereNull('image')->where('is_active', true);
            (clone $legacy)->where('name', 'like', '% · AT-%')
                ->where('description', 'Sản phẩm mẫu dùng cho danh mục kho.')
                ->update(['is_active' => false]);
            foreach ($fixtures as $fixture) {
                (clone $legacy)->where($fixture)->update(['is_active' => false]);
            }
        });
        $this->command?->info(count($new).' sản phẩm KCCShop mới.');
    }
}

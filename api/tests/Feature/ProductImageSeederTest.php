<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\ProductImageSeeder;
use Database\Seeders\ShopCatalogSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductImageSeederTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->seed(ShopCatalogSeeder::class);
    }

    public function test_legacy_reordering_partial_sync_and_rollback(): void
    {
        $id = DB::table('san_pham')->where('duong_dan_tinh', 'giant-contend-3')->value('ma_san_pham');
        $prefix = '/catalog/giant-contend-3/giant-contend-3_img';
        $images = DB::table('hinh_anh_san_pham');
        $old = $images->insertGetId(['ma_san_pham' => $id, 'duong_dan_anh' => $prefix.'5.avif', 'thu_tu_hien_thi' => 5]);
        $images->insert(['ma_san_pham' => $id, 'duong_dan_anh' => $prefix.'3.jpg', 'thu_tu_hien_thi' => 3]);
        $last = DB::table('san_pham')->where('duong_dan_tinh', 'trek-marlin-5-gen-3');
        $name = $last->value('ten_san_pham');
        $last->update(['ten_san_pham' => 'Conflict']);
        try {
            $this->seed(ProductImageSeeder::class);
            $this->fail('Expected conflict');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('trek-marlin', $e->getMessage());
            $this->assertDatabaseCount('hinh_anh_san_pham', 2);
        }
        $last->update(['ten_san_pham' => $name]);
        $this->seed(ProductImageSeeder::class);
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $old, 'duong_dan_anh' => $prefix.'2.jpg', 'thu_tu_hien_thi' => 2]);
        $this->assertDatabaseCount('hinh_anh_san_pham', 179);
    }

    public function test_catalog_matches_files_by_slug_and_preserves_products_and_variants(): void
    {
        $products = DB::table('san_pham')->orderBy('ma_san_pham');
        $variants = DB::table('bien_the_san_pham')->orderBy('ma_bien_the');
        $before = [$products->get(), $variants->get()];
        $this->seed(ProductImageSeeder::class);
        $images = DB::table('hinh_anh_san_pham')->orderBy('ma_hinh_anh');
        $first = $images->get();
        $files = glob(public_path('catalog/*/*'));
        $this->assertNotEmpty($files);
        $this->assertCount(count($files), $first);
        foreach ($files as $file) {
            $slug = basename(dirname($file));
            $order = (int) explode('_img', basename($file))[1];
            $this->assertDatabaseHas('hinh_anh_san_pham', [
                'ma_san_pham' => $before[0]->firstWhere('duong_dan_tinh', $slug)->ma_san_pham,
                'ma_bien_the' => null,
                'duong_dan_anh' => "/catalog/$slug/".basename($file),
                'thu_tu_hien_thi' => $order,
                'la_anh_chinh' => $order === 1,
            ]);
        }

        $this->seed(ProductImageSeeder::class);
        $this->assertEquals($first, $images->get());
        $this->assertEquals($before, [$products->get(), $variants->get()]);
    }

    public function test_existing_cover_and_variant_assignment_survive_reseeding(): void
    {
        $product = Product::where('duong_dan_tinh', 'giant-contend-3')->firstOrFail();
        $upload = '/storage/products/'.$product->getKey().'/admin.jpg';
        DB::table('hinh_anh_san_pham')->insert([
            'ma_san_pham' => $product->getKey(), 'duong_dan_anh' => $upload, 'la_anh_chinh' => true,
        ]);
        $this->seed(ProductImageSeeder::class);
        $this->assertSame(url($upload), $product->cover->duong_dan_anh);
        $this->assertSame(1, $product->images()->where('la_anh_chinh', true)->count());
        $photo = $product->images()->where('thu_tu_hien_thi', 2)->firstOrFail();
        $photo->ma_bien_the = $product->variants()->firstOrFail()->getKey();
        $photo->save();
        $this->seed(ProductImageSeeder::class);
        $this->assertSame(5, $product->images()->count());
        $this->assertSame($photo->ma_bien_the, $photo->fresh()->ma_bien_the);
        $this->assertSame('/images/old.jpg', (new ProductImage)->forceFill(['duong_dan_anh' => '/images/old.jpg'])->duong_dan_anh);
        $this->assertNull((new ProductImage)->forceFill(['duong_dan_anh' => '/catalog/../.env'])->duong_dan_anh);
    }

    public function test_gallery_and_admin_share_urls_and_deletion_keeps_public_file(): void
    {
        $this->seed(ProductImageSeeder::class);
        $data = $this->getJson('/api/v1/products/giant-contend-3')->assertOk()->json('data');
        $gallery = $data['hinh_anh'];
        $this->assertSame(range(1, 5), array_column($gallery, 'thu_tu_hien_thi'));
        $this->assertTrue($gallery[0]['la_anh_chinh']);
        $path = '/catalog/giant-contend-3/giant-contend-3_img1.jpg';
        $this->assertSame(url($path), $gallery[0]['duong_dan_anh']);

        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin'])->refresh());
        $url = '/api/v1/admin/products/'.$data['ma_san_pham'].'/images';
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.duong_dan_anh', url($path));
        $this->deleteJson($url.'/'.$gallery[0]['ma_hinh_anh'])->assertNoContent();
        $this->assertDatabaseMissing('hinh_anh_san_pham', ['duong_dan_anh' => $path]);
        $this->assertFileExists(public_path($path));
    }
}

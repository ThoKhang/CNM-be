<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminTaxonomyTest extends TestCase
{
    use DatabaseTransactions;

    private const CATEGORIES = '/api/v1/admin/categories';

    private const BRANDS = '/api/v1/admin/brands';

    public function test_only_active_admin_can_use_the_admin_routes(): void
    {
        $this->getJson(self::CATEGORIES)->assertUnauthorized();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'user', 'trang_thai_hoat_dong' => true]));
        $this->getJson(self::CATEGORIES)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => false]));
        $this->getJson(self::BRANDS)->assertForbidden();
    }

    public function test_category_crud_blocks_cycles_and_hides_the_branch(): void
    {
        $this->admin();
        $root = $this->postJson(self::CATEGORIES, ['ten_danh_muc' => 'Gốc mẫu', 'duong_dan_tinh' => 'goc-mau'])
            ->assertCreated()->json('data.ma_danh_muc');
        $child = $this->postJson(self::CATEGORIES, ['ten_danh_muc' => 'Con mẫu', 'duong_dan_tinh' => 'con-mau', 'ma_danh_muc_cha' => $root])
            ->assertCreated()->json('data.ma_danh_muc');
        $this->postJson(self::CATEGORIES, ['ten_danh_muc' => 'Gốc mẫu', 'duong_dan_tinh' => 'goc-trung'])
            ->assertUnprocessable()->assertJsonValidationErrors('ten_danh_muc');
        $this->postJson(self::CATEGORIES, ['ten_danh_muc' => 'Con mẫu', 'duong_dan_tinh' => 'con-trung', 'ma_danh_muc_cha' => $root])
            ->assertUnprocessable()->assertJsonValidationErrors('ten_danh_muc');
        $this->patchJson(self::CATEGORIES.'/'.$root, ['ma_danh_muc_cha' => $child])
            ->assertUnprocessable()->assertJsonValidationErrors('ma_danh_muc_cha');
        $this->getJson(self::CATEGORIES.'?q=Con')->assertOk()->assertJsonPath('data.0.ma_danh_muc_cha', $root);
        $this->deleteJson(self::CATEGORIES.'/'.$root)->assertConflict();
        $this->patchJson(self::CATEGORIES.'/'.$root, ['trang_thai_hien_thi' => false])->assertOk();
        $this->getJson('/api/v1/categories')->assertOk()->assertJsonMissing(['duong_dan_tinh' => 'con-mau']);
        $this->getJson(self::CATEGORIES.'/'.$child)->assertOk()->assertJsonPath('data.trang_thai_hien_thi', true);
        $this->deleteJson(self::CATEGORIES.'/'.$child)->assertNoContent();
        $this->deleteJson(self::CATEGORIES.'/'.$root)->assertNoContent();
    }

    public function test_brand_logo_and_delete_conflict(): void
    {
        $this->admin();
        $this->seed(ProductDemoSeeder::class);
        $occupied = $this->getJson(self::BRANDS.'?q=VELO7')->assertOk()->json('data.0.ma_thuong_hieu');
        $this->deleteJson(self::BRANDS.'/'.$occupied)->assertConflict();
        $brand = $this->postJson(self::BRANDS, ['ten_thuong_hieu' => 'Hãng mẫu', 'duong_dan_tinh' => 'hang-mau'])
            ->assertCreated()->json('data.ma_thuong_hieu');
        Storage::fake('public');
        $url = self::BRANDS.'/'.$brand.'/logo';
        $this->post($url, ['logo' => UploadedFile::fake()->create('logo.txt', 1, 'text/plain')], ['Accept' => 'application/json'])->assertUnprocessable();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+X2msAAAAASUVORK5CYII=');
        $logo = $this->post($url, ['logo' => UploadedFile::fake()->createWithContent('logo.png', $png)], ['Accept' => 'application/json'])
            ->assertOk()->json('data.logo_url');
        $this->get($logo)->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        Storage::disk('public')->assertExists('brand-logos/'.basename($logo));
        $this->deleteJson(self::BRANDS.'/'.$brand)->assertNoContent();
        Storage::disk('public')->assertMissing('brand-logos/'.basename($logo));
    }

    private function admin(): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => true]));
    }
}

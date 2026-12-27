<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdminProductImageDeleteTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products/11/images/';

    private const K06 = '/api/v1/products/xe-mau-di-hoc-01';

    private string $common;

    private string $sku;

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        Storage::fake('public');
        $this->seed(ProductDemoSeeder::class);
        $this->common = Product::findOrFail(11)->images()->sole()->getKey();
        $this->sku = ProductImage::where('ma_bien_the', 101)->sole()->getKey();
    }

    private function login(string $role = 'admin', bool $active = true): void
    {
        Sanctum::actingAs(User::factory()->create([
            'vai_tro' => $role, 'trang_thai_hoat_dong' => $active,
        ])->refresh());
    }

    private function add(string $path, ?int $sku = null): string
    {
        return DB::table('hinh_anh_san_pham')->insertGetId([
            'ma_san_pham' => 11, 'ma_bien_the' => $sku, 'duong_dan_anh' => $path,
        ]);
    }

    private function managed(): array
    {
        $file = 'products/11/'.Str::uuid().'.jpg';
        Storage::disk('public')->put($file, 'test');

        return [$this->add('/storage/'.$file), $file];
    }

    public function test_access_and_product_scope(): void
    {
        $url = self::URL.$this->common;
        $this->deleteJson($url)->assertUnauthorized();
        $this->login('user');
        $this->deleteJson($url)->assertForbidden();
        $this->login('admin', false);
        $this->deleteJson($url)->assertForbidden();
        $this->login();
        $other = Product::where('duong_dan_tinh', 'city-s1')->firstOrFail()->images()->firstOrFail();
        foreach ([self::URL.$other->getKey(), self::URL.'999999999', '/api/v1/admin/products/999999999/images/'.$this->common] as $target) {
            $this->deleteJson($target)->assertNotFound()->assertJsonPath('code', 'KHONG_TIM_THAY')
                ->assertJsonStructure(['message', 'errors', 'request_id']);
        }
        $this->assertModelExists($other);
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $this->common]);
    }

    public function test_client_cannot_supply_path(): void
    {
        $this->login();
        [$id, $file] = $this->managed();
        $this->deleteJson(self::URL.$id, ['duong_dan_anh' => $file])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->deleteJson(self::URL.$id.'?path=other')->assertUnprocessable();
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
        Storage::disk('public')->assertExists($file);
    }

    public function test_uploaded_secondary_file_is_removed_once_and_siblings_survive(): void
    {
        $this->login();
        $rows = $this->post(rtrim(self::URL, '/'), [
            'hinh_anh' => [UploadedFile::fake()->image('one.png'), UploadedFile::fake()->image('two.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated()->json('data');
        $file = fn ($row) => Str::after($row['duong_dan_anh'], '/storage/');
        $url = self::URL.$rows[0]['ma_hinh_anh'];
        $this->deleteJson($url)->assertNoContent();
        $this->deleteJson($url)->assertNotFound();
        $this->getJson($url)->assertNotFound();
        Storage::disk('public')->assertMissing($file($rows[0]))->assertExists($file($rows[1]));
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $this->common, 'la_anh_chinh' => true]);
    }

    public function test_uploaded_image_moves_to_sku_and_leaves_catalog_and_storage_on_delete(): void
    {
        $this->login();
        $image = $this->post(rtrim(self::URL, '/'), [
            'hinh_anh' => [UploadedFile::fake()->image('bike.png')],
        ], ['Accept' => 'application/json'])->assertCreated()->json('data.0');

        $url = self::URL.$image['ma_hinh_anh'];
        $file = Str::after($image['duong_dan_anh'], '/storage/');
        $this->assertNull($image['ma_bien_the']);
        $this->patchJson($url, ['ma_bien_the' => '102', 'la_anh_chinh' => true, 'thu_tu_hien_thi' => 3])
            ->assertOk()->assertJsonPath('data.duong_dan_anh', $image['duong_dan_anh']);
        $this->getJson($url)->assertOk()->assertJsonPath('data.ma_bien_the', '102')
            ->assertJsonPath('data.la_anh_chinh', true)->assertJsonPath('data.thu_tu_hien_thi', 3);

        $this->getJson(self::K06)->assertOk()->assertJsonCount(1, 'data.hinh_anh')
            ->assertJsonPath('data.hinh_anh.0.ma_hinh_anh', $this->common)
            ->assertJsonPath('data.bien_the.1.ma_bien_the', '102')
            ->assertJsonPath('data.bien_the.1.hinh_anh.0.duong_dan_anh', $image['duong_dan_anh']);
        Storage::disk('public')->assertExists($file);

        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
        Storage::disk('public')->assertMissing($file);
        $this->getJson(self::K06)->assertOk()->assertJsonPath('data.bien_the.1.hinh_anh', [])
            ->assertJsonPath('data.bien_the.0.hinh_anh.0.ma_hinh_anh', $this->sku)
            ->assertJsonPath('data.hinh_anh.0.ma_hinh_anh', $this->common);
    }

    public function test_delete_seed_and_last_images_keeps_k06_available(): void
    {
        $this->login();
        $disk = Storage::disk('public');
        $disk->put('images/urban.jpg', 'seed');
        $disk->put('images/xe3.jpg', 'seed');
        $this->deleteJson(self::URL.$this->common)->assertNoContent();
        $this->getJson(self::K06)->assertOk()->assertJsonPath('data.hinh_anh', [])
            ->assertJsonPath('data.bien_the.0.hinh_anh.0.la_anh_chinh', true);
        $this->deleteJson(self::URL.$this->sku)->assertNoContent();
        $this->getJson(self::K06)->assertOk()->assertJsonPath('data.bien_the.0.hinh_anh', []);
        $disk->assertExists(['images/urban.jpg', 'images/xe3.jpg']);
    }

    public function test_deleting_sku_cover_does_not_promote_or_change_other_scopes(): void
    {
        $this->login();
        $a = $this->add('/images/a.jpg', 101);
        $b = $this->add('/images/b.jpg', 101);
        $other = $this->add('/images/other.jpg', 102);
        $this->patchJson(self::URL.$other, ['la_anh_chinh' => true])->assertOk();
        $this->deleteJson(self::URL.$this->sku)->assertNoContent();
        $data = $this->getJson(self::K06)->assertOk()->json('data');
        $this->assertSame([$a, $b], array_column($data['bien_the'][0]['hinh_anh'], 'ma_hinh_anh'));
        $this->assertSame([false, false], array_column($data['bien_the'][0]['hinh_anh'], 'la_anh_chinh'));
        foreach ([$this->common, $other] as $id) {
            $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $id, 'la_anh_chinh' => true]);
        }
    }

    public function test_only_last_reference_removes_file(): void
    {
        $this->login();
        [$id, $file] = $this->managed();
        $second = $this->add('/storage/'.$file, 101);
        $this->deleteJson(self::URL.$id)->assertNoContent();
        Storage::disk('public')->assertExists($file);
        $this->deleteJson(self::URL.$second)->assertNoContent();
        Storage::disk('public')->assertMissing($file);
    }

    public function test_missing_file_does_not_block_deletion(): void
    {
        $this->login();
        $id = $this->add('/storage/products/11/'.Str::uuid().'.webp');
        $this->deleteJson(self::URL.$id)->assertNoContent();
        $this->assertDatabaseMissing('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
    }

    public function test_unmanaged_paths_never_reach_storage(): void
    {
        $this->login();
        $name = Str::uuid().'.jpg';
        Storage::shouldReceive('disk')->never();
        foreach (["/storage/products/12/$name", "/storage/products/11/../$name", '/storage/products/11/manual.jpg',
            "/storage/private/$name", "https://example.org/storage/products/11/$name", '/etc/passwd', "products/11/$name"] as $path) {
            $this->deleteJson(self::URL.$this->add($path))->assertNoContent();
        }
    }

    public function test_exception_after_sql_delete_restores_metadata_and_file(): void
    {
        $this->login();
        [$id, $file] = $this->managed();
        ProductImage::deleted(function () {
            throw new RuntimeException('Lỗi sau khi xóa bản ghi.');
        });

        $this->deleteJson(self::URL.$id)->assertStatus(500)->assertJsonPath('code', 'LOI_YEU_CAU')
            ->assertDontSee('RuntimeException')->assertDontSee($file);
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
        Storage::disk('public')->assertExists($file);
    }

    public function test_outer_rollback_cancels_cleanup(): void
    {
        $this->login();
        [$id, $file] = $this->managed();
        DB::beginTransaction();
        try {
            $this->deleteJson(self::URL.$id)->assertNoContent();
            $this->assertDatabaseMissing('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
            Storage::disk('public')->assertExists($file);
        } finally {
            DB::rollBack();
        }
        $this->assertDatabaseHas('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
        Storage::disk('public')->assertExists($file);
    }

    public static function storageFailures(): iterable
    {
        yield 'false' => [false];
        yield 'exception' => [true];
    }

    #[DataProvider('storageFailures')]
    public function test_storage_failure_is_logged_and_metadata_stays_deleted(bool $throws): void
    {
        $this->login();
        [$id, $file] = $this->managed();
        $disk = Storage::disk('public');
        $mock = Mockery::mock($disk)->makePartial();
        $delete = $mock->shouldReceive('delete')->once()->with($file);
        if ($throws) {
            $delete->andThrow(new RuntimeException('/private/test'));
        } else {
            $delete->andReturnFalse();
        }
        Storage::set('public', $mock);
        Log::spy();
        $this->deleteJson(self::URL.$id)->assertNoContent();
        $this->assertDatabaseMissing('hinh_anh_san_pham', ['ma_hinh_anh' => $id]);
        $disk->assertExists($file);
        Log::shouldHaveReceived('warning')->once()->withArgs(fn ($message, $context) => $context['file'] === $file
            && $context['ma_hinh_anh'] === $id);
    }
}

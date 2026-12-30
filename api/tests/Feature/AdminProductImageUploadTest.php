<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use Database\Seeders\ProductDemoSeeder;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Mockery;
use PHPUnit\Framework\Attributes\DataProvider;
use RuntimeException;
use Tests\TestCase;

class AdminProductImageUploadTest extends TestCase
{
    use DatabaseTransactions;

    private const URL = '/api/v1/admin/products/11/images';

    protected function setUp(): void
    {
        parent::setUp();
        $this->assertTrue(app()->environment('testing'));
        $this->assertSame('mysql', DB::connection()->getDriverName());
        $this->assertSame('shop_xe_dap_test', DB::scalar('SELECT DATABASE()'));
        $this->assertStringStartsWith('shop_test@', DB::scalar('SELECT CURRENT_USER()'));
        Storage::fake('public');
        $this->seed(ProductDemoSeeder::class);
        $this->withHeader('Accept', 'application/json');
    }

    private function login(string $role = 'admin'): void
    {
        Sanctum::actingAs(User::factory()->create(['vai_tro' => $role])->refresh());
    }

    private function photo(string $suffix = 'png'): UploadedFile
    {
        $image = imagecreatetruecolor(8, 8);
        ob_start();
        match ($suffix) {
            'webp' => imagewebp($image),
            'png' => imagepng($image),
            default => imagejpeg($image),
        };

        return UploadedFile::fake()->createWithContent('bike.'.$suffix, ob_get_clean());
    }

    public function test_common_image_is_public_and_does_not_replace_cover_by_default(): void
    {
        $this->login();
        $file = $this->photo('jpeg');
        $row = $this->post(self::URL, ['hinh_anh' => [$file]])->assertCreated()
            ->assertJsonCount(1, 'data')->json('data.0');
        $this->assertIsString($row['ma_hinh_anh']);
        $this->assertMatchesRegularExpression('~^https?://[^/]+/storage/products/11/[a-f0-9-]+\.jpg$~', $row['duong_dan_anh']);
        $path = parse_url($row['duong_dan_anh'], PHP_URL_PATH);
        $this->assertSame($file->get(), Storage::disk('public')->get(substr($path, 9)));
        $this->assertDatabaseHas('hinh_anh_san_pham', [
            'ma_hinh_anh' => $row['ma_hinh_anh'], 'ma_bien_the' => null, 'duong_dan_anh' => $path,
        ]);
        $this->getJson(self::URL.'/'.$row['ma_hinh_anh'])->assertExactJson(['data' => [
            'ma_hinh_anh' => $row['ma_hinh_anh'], 'ma_san_pham' => '11', 'ma_bien_the' => null,
            'duong_dan_anh' => $row['duong_dan_anh'], 'la_anh_chinh' => false, 'thu_tu_hien_thi' => 2,
        ]]);
        $this->getJson('/api/v1/products/xe-mau-di-hoc-01')->assertOk()
            ->assertJsonPath('data.hinh_anh.0.duong_dan_anh', '/images/urban.jpg')
            ->assertJsonPath('data.hinh_anh.1.duong_dan_anh', $row['duong_dan_anh']);
    }

    public function test_batch_preserves_order_and_replaces_only_target_cover(): void
    {
        $this->login();
        $rows = $this->post(self::URL, [
            'hinh_anh' => [$this->photo(), $this->photo(), $this->photo('webp')],
            'ma_bien_the' => '101', 'thu_tu_hien_thi' => '0', 'la_anh_chinh' => 'true',
        ])->assertCreated()->assertJsonCount(3, 'data')->json('data');
        $this->assertSame([0, 1, 2], array_column($rows, 'thu_tu_hien_thi'));
        $this->assertSame([true, false, false], array_column($rows, 'la_anh_chinh'));
        $this->assertSame(['101', '101', '101'], array_column($rows, 'ma_bien_the'));
        $this->assertCount(3, Storage::disk('public')->allFiles());
        $this->assertNotSame($rows[0]['duong_dan_anh'], $rows[1]['duong_dan_anh']);
        $this->post(self::URL, ['hinh_anh' => [$this->photo()], 'la_anh_chinh' => '1'])->assertCreated();
        $this->post(self::URL, ['hinh_anh' => [$this->photo()], 'ma_bien_the' => '102', 'la_anh_chinh' => 'false'])
            ->assertCreated()->assertJsonPath('data.0.la_anh_chinh', false)->assertJsonPath('data.0.thu_tu_hien_thi', 0);
        $this->assertSame(2, ProductImage::where('ma_san_pham', 11)->where('la_anh_chinh', true)->count());
        $this->getJson('/api/v1/products/xe-mau-di-hoc-01')->assertOk()
            ->assertJsonPath('data.bien_the.0.hinh_anh.0.duong_dan_anh', $rows[0]['duong_dan_anh']);
    }

    public function test_access_and_missing_product(): void
    {
        $body = ['hinh_anh' => [$this->photo()]];
        $this->post(self::URL, $body)->assertUnauthorized();
        $this->login('user');
        $this->post(self::URL, $body)->assertForbidden();
        Sanctum::actingAs(User::factory()->create(['vai_tro' => 'admin', 'trang_thai_hoat_dong' => false])->refresh());
        $this->post(self::URL, $body)->assertForbidden();
        $this->login();
        $this->post('/api/v1/admin/products/999999/images', $body)->assertNotFound();
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_invalid_fields_and_batch_order_overflow(): void
    {
        $this->login();
        $sku = Product::where('duong_dan_tinh', 'city-s1')->firstOrFail()->variants()->firstOrFail();
        $images = DB::table('hinh_anh_san_pham')->orderBy('ma_hinh_anh');
        $before = $images->get();
        foreach ([
            ['ma_bien_the', $sku->getKey()], ['ma_bien_the', 99999999], ['ma_san_pham', 11],
            ['duong_dan_anh', '/images/x.png'], ['thu_tu_hien_thi', -1], ['thu_tu_hien_thi', '1.5'],
            ['thu_tu_hien_thi', 2147483647], ['la_anh_chinh', 'on'],
        ] as [$field, $value]) {
            $this->post(self::URL, ['hinh_anh' => [$this->photo(), $this->photo()], $field => $value])
                ->assertUnprocessable()->assertJsonValidationErrors($field);
            $this->assertEquals($before, $images->get());
            $this->assertEmpty(Storage::disk('public')->allFiles());
        }
    }

    public function test_required_count_and_request_limit(): void
    {
        $this->login();
        foreach ([[], ['hinh_anh' => []], ['hinh_anh' => array_fill(0, 11, $this->photo())]] as $body) {
            $this->post(self::URL, $body)->assertUnprocessable()->assertJsonValidationErrors('hinh_anh');
        }
        $this->withServerVariables(['CONTENT_LENGTH' => 52 * 1024 * 1024 + 1])
            ->post(self::URL, [])->assertStatus(413)->assertJsonPath('code', 'YEU_CAU_QUA_LON');
        $this->assertEmpty(Storage::disk('public')->allFiles());
    }

    public function test_invalid_file_in_batch_never_writes(): void
    {
        $this->login();
        $png = $this->photo()->get();
        foreach ([
            ['file.php', $png], ['fake.png', '<?php echo 1;'], ['bike.svg', '<svg/>'], ['bike.jpg', $png],
            ['bike.png', ''], ['bike.png', substr($png, 0, -10)], ['bike.png', $png.'<?php'],
            ['bike.png', str_repeat('x', 5242881)], ['bike.png', substr_replace($png, pack('NN', 4000, 4000), 16, 8)],
        ] as [$name, $bytes]) {
            $bad = UploadedFile::fake()->createWithContent($name, $bytes);
            $this->post(self::URL, ['hinh_anh' => [$this->photo(), $bad]])
                ->assertUnprocessable()->assertJsonValidationErrors('hinh_anh.1');
        }
        $this->assertEmpty(Storage::disk('public')->allFiles());
        $this->assertSame(2, ProductImage::where('ma_san_pham', 11)->count());
    }

    public static function failures(): iterable
    {
        yield ['false'];
        yield ['exception'];
        yield ['database'];
    }

    #[DataProvider('failures')]
    public function test_failure_cleans_partial_batch_and_preserves_previous_cover(string $mode): void
    {
        $this->login();
        $disk = Storage::disk('public');
        $this->post(self::URL, ['hinh_anh' => [$this->photo()], 'la_anh_chinh' => 'true'])->assertCreated();
        $before = $disk->allFiles();
        $rows = ProductImage::where('ma_san_pham', 11)->orderBy('ma_hinh_anh')->get()->toArray();
        $calls = 0;
        if ($mode === 'database') {
            ProductImage::creating(function (ProductImage $image) use (&$calls) {
                if (++$calls === 2) {
                    $image->ma_san_pham = 999999999; // Ép MySQL từ chối khóa ngoại.
                }
            });
        } else {
            $mock = Mockery::mock($disk)->makePartial();
            $mock->shouldReceive('putFileAs')->twice()->andReturnUsing(function (...$args) use ($disk, $mode, &$calls) {
                $path = $disk->putFileAs(...$args);
                if (++$calls === 1) {
                    return $path;
                }
                if ($mode === 'exception') {
                    throw new RuntimeException('/private/secret');
                }

                return false;
            });
            Storage::set('public', $mock);
        }

        $this->post(self::URL, ['hinh_anh' => [$this->photo(), $this->photo()], 'la_anh_chinh' => 'true'])
            ->assertStatus(500)->assertJsonPath('code', 'LOI_YEU_CAU')
            ->assertDontSee('SQLSTATE')->assertDontSee('private')->assertDontSee('trace');
        $this->assertSame(2, $calls);
        $this->assertSame($before, $disk->allFiles());
        $this->assertSame($rows, ProductImage::where('ma_san_pham', 11)->orderBy('ma_hinh_anh')->get()->toArray());
    }
}

<?php

namespace Tests\Feature;

use App\Http\Resources;
use App\Mail\VerifyEmail;
use App\Models;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Tests\Support\DungDuLieuThanhToan;
use Tests\TestCase;

class SecurityResourcePayloadAuditTest extends TestCase
{
    use DatabaseTransactions, DungDuLieuThanhToan;

    private const SECRET_KEYS = [
        'mat_khau', 'password', 'remember_token', 'provider_id', 'ma_bam', 'token', 'secret',
        'khoa_yeu_cau_dat_hang', 'ma_nguoi_dung_nha_cung_cap', 'ma_token_bam',
        'access_token', 'refresh_token', 'provider_token', 'refreshToken',
    ];

    private function assertSafePayload(array $payload, string $path, array $secrets = []): void
    {
        $this->assertSame([], array_intersect(array_keys($payload), self::SECRET_KEYS), $path);
        foreach ($payload as $key => $value) {
            if (is_array($value)) {
                $this->assertSafePayload($value, "$path.$key", $secrets);
            } elseif (is_string($value)) {
                foreach ($secrets as $secret) {
                    $this->assertFalse(str_contains($value, $secret), "Lộ dữ liệu bí mật tại $path.$key");
                }
            }
        }
    }

    private function linkProviders(User $user): void
    {
        foreach (['google', 'facebook'] as $provider) {
            $user->socialAccounts()->create([
                'nha_cung_cap' => $provider,
                'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid(),
            ]);
        }
        $user->load('socialAccounts');
    }

    private function assertProfile(array $data, User $user, bool $withLinks = true): void
    {
        $this->assertSame((string) $user->getKey(), $data['ma_nguoi_dung']);
        $this->assertSame($user->mat_khau !== null, $data['co_mat_khau']);
        if (! $withLinks) {
            $this->assertArrayNotHasKey('nha_cung_cap_da_lien_ket', $data);
            $this->assertArrayNotHasKey('socialAccounts', $data);

            return;
        }

        $links = $user->socialAccounts->keyBy('nha_cung_cap');
        $this->assertIsList($data['nha_cung_cap_da_lien_ket']);
        $this->assertIsList($data['socialAccounts']);
        $this->assertEqualsCanonicalizing($links->keys()->all(), $data['nha_cung_cap_da_lien_ket']);
        $this->assertEqualsCanonicalizing($links->keys()->all(), array_column($data['socialAccounts'], 'nha_cung_cap'));
        $this->assertCount($links->count(), $data['socialAccounts']);
        foreach ($data['socialAccounts'] as $account) {
            $this->assertEqualsCanonicalizing(['ma_tai_khoan_mxh', 'nha_cung_cap', 'ngay_lien_ket'], array_keys($account));
            $link = $links[$account['nha_cung_cap']];
            $this->assertSame((string) $link->getKey(), $account['ma_tai_khoan_mxh']);
            $this->assertSame($link->ngay_lien_ket->toIso8601String(), $account['ngay_lien_ket']);
        }
    }

    public function test_registration_and_login_return_only_the_base_profile(): void
    {
        Mail::fake();
        $password = Str::random(32);
        $email = Str::uuid().'@example.test';
        $register = $this->postJson('/api/v1/auth/register', [
            'ho_ten' => 'Người thử', 'ten_dang_nhap' => 'audit_'.Str::random(16),
            'email' => $email, 'mat_khau' => $password,
        ])->assertCreated();
        $user = User::where('email', $email)->sole();
        $this->linkProviders($user);
        $login = $this->postJson('/api/v1/auth/login', [
            'dinh_danh' => $email, 'mat_khau' => $password,
        ])->assertOk();

        $secrets = [
            $password, $user->mat_khau, Mail::sent(VerifyEmail::class)->sole()->token,
            $user->verificationTokens()->sole()->ma_token_bam,
            ...$user->socialAccounts->pluck('ma_nguoi_dung_nha_cung_cap'),
        ];
        foreach (['register' => $register, 'login' => $login] as $label => $response) {
            $this->assertSafePayload($response->json(), $label, $secrets);
            $this->assertProfile($response->json('data'), $user, withLinks: false);
        }
    }

    public function test_me_and_unlink_return_only_current_public_links_without_a_local_password(): void
    {
        $user = User::factory()->create(['mat_khau' => null]);
        $this->linkProviders($user);
        $token = $user->createToken('audit')->plainTextToken;
        $this->withToken($token);
        $secrets = [$token, ...$user->socialAccounts->pluck('ma_nguoi_dung_nha_cung_cap')];

        $me = $this->getJson('/api/v1/me')->assertOk()->json();
        $this->assertSafePayload($me, 'me', $secrets);
        $this->assertProfile($me['data'], $user);

        $unlink = $this->deleteJson('/api/v1/me/social/google')->assertOk()
            ->assertJsonPath('data.nha_cung_cap_da_lien_ket', ['facebook'])->json();
        $this->assertSafePayload($unlink, 'unlink', $secrets);
        $this->assertProfile($unlink['data'], $user->load('socialAccounts'));
    }

    public function test_admin_user_list_and_detail_hide_credentials_and_order_keys(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin']);
        $this->withToken($admin->createToken('audit')->plainTextToken);
        $user = User::factory()->create(['ho_ten' => 'AuditProfile']);
        $other = User::factory()->create(['ho_ten' => 'AuditProfile']);
        $this->linkProviders($user);
        $order = $this->taoDon($user);
        $secrets = [
            $user->mat_khau, $other->mat_khau, $order->khoa_yeu_cau_dat_hang,
            ...$user->socialAccounts->pluck('ma_nguoi_dung_nha_cung_cap'),
        ];

        $list = $this->getJson('/api/v1/admin/users?q=AuditProfile')->assertOk()->assertJsonCount(2, 'data')->json();
        $this->assertSafePayload($list, 'admin.users', $secrets);
        $profiles = collect($list['data'])->keyBy('ma_nguoi_dung');
        foreach ([$user, $other] as $owner) {
            $this->assertProfile($profiles[$owner->getKey()], $owner);
        }

        $detail = $this->getJson('/api/v1/admin/users/'.$user->getKey())->assertOk()
            ->assertJsonPath('data.don_hang_gan_day.0.ma_don_hang', (string) $order->getKey())->json();
        $this->assertSafePayload($detail, 'admin.users.show', $secrets);
        $this->assertProfile($detail['data'], $user);
    }

    public function test_every_json_resource_excludes_sensitive_attributes(): void
    {
        $user = User::factory()->create();
        $this->linkProviders($user);
        $image = (new Models\ProductImage)->setRawAttributes(['duong_dan_anh' => '/images/test.jpg'], true);
        $product = (new Models\Product)->forceFill(['ngay_tao' => now(), 'ngay_cap_nhat' => now()])
            ->setRelation('category', new Models\Category)->setRelation('brand', new Models\Brand)
            ->setRelation('cover', $image)->setRelation('images', collect([$image]));
        $variant = (new Models\ProductVariant(['gia_ban' => 100000, 'so_luong_ton' => 2]))
            ->setRelation('product', $product)->setRelation('cover', $image)->setRelation('images', collect([$image]));
        $product->setRelation('variants', collect([$variant]));
        $item = (new Models\CartItem)->forceFill(['so_luong' => 1])->setRelation('variant', $variant);
        $movement = (new Models\InventoryMovement)->forceFill(['ngay_tao' => now()])
            ->setRelation('variant', $variant)->setRelation('actor', $user)->setRelation('order', $this->taoDon($user));

        $models = [
            Resources\UserResource::class => $user,
            Resources\DiaChiNguoiDungResource::class => new Models\DiaChiNguoiDung,
            Resources\AdminInventoryMovementResource::class => $movement,
            Resources\AdminInventoryResource::class => $variant,
            Resources\AdminProductResource::class => $product,
            Resources\AdminProductImageResource::class => $image,
            Resources\AdminProductVariantResource::class => $variant,
            Resources\ProductResource::class => $product,
            Resources\CartItemResource::class => $item,
            Resources\CartResource::class => (new Models\Cart)->setRelation('items', collect([$item])),
            Resources\Chat\ChatMessageResource::class => (new Models\TinNhanChat)->forceFill(['thoi_gian_gui' => now()]),
            Resources\Chat\ChatSessionResource::class => (new Models\PhienChat)->forceFill(['ngay_tao' => now(), 'ngay_cap_nhat' => now()]),
        ];

        // Chỉ gắn dữ liệu giả trong bộ nhớ, kể cả các cột không có trong DB.
        $marker = Str::random(32);
        foreach ([...array_values($models), ...$user->socialAccounts] as $model) {
            $model->setRawAttributes($model->getAttributes() + array_fill_keys(self::SECRET_KEYS, $marker));
        }

        foreach (File::allFiles(app_path('Http/Resources')) as $file) {
            $class = 'App\\Http\\Resources\\'.str_replace('/', '\\', Str::beforeLast($file->getRelativePathname(), '.php'));
            if (is_subclass_of($class, JsonResource::class)) {
                $this->assertArrayHasKey($class, $models, "Thiếu dữ liệu kiểm thử cho $class");
            }
        }
        foreach ($models as $class => $model) {
            $payload = (new $class($model))->response()->getData(true);
            $this->assertSafePayload($payload, $class, [$marker, $user->mat_khau]);
            if ($class === Resources\UserResource::class) {
                $this->assertProfile($payload['data'], $user);
            }
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\VerificationTokenService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class SecurityModelCredentialAuditTest extends TestCase
{
    use DatabaseTransactions;

    private const PROVIDER_TOKENS = ['token', 'provider_token', 'access_token', 'refresh_token', 'refreshToken'];

    private function storedPassword(User $user): string
    {
        return DB::table('nguoi_dung')->where('ma_nguoi_dung', $user->getKey())->value('mat_khau');
    }

    public function test_password_is_hashed_on_create_and_update(): void
    {
        $original = Str::random(32);
        $replacement = Str::random(32);
        $user = User::factory()->create(['mat_khau' => $original]);

        $first = $this->storedPassword($user);
        $this->assertNotSame($original, $first);
        $this->assertTrue(Hash::check($original, $first));
        $this->assertFalse(Hash::check($replacement, $first));

        $user->update(['mat_khau' => $replacement]);
        $second = $this->storedPassword($user);
        $this->assertNotSame($replacement, $second);
        $this->assertTrue(Hash::check($replacement, $second));
        $this->assertFalse(Hash::check($original, $second));
    }

    public function test_prehashed_password_is_preserved_on_create_and_reassignment(): void
    {
        $password = Str::random(32);
        $hash = Hash::make($password);
        $user = User::factory()->create(['mat_khau' => $hash]);
        $this->assertSame($hash, $this->storedPassword($user));

        // Đổi mật khẩu trước để lần gán lại buộc phải ghi xuống DB.
        $user->update(['mat_khau' => Str::random(32)]);
        $this->assertNotSame($hash, $this->storedPassword($user));
        $user->update(['mat_khau' => $hash]);
        $stored = $this->storedPassword($user);
        $this->assertSame($hash, $stored);
        $this->assertTrue(Hash::check($password, $stored));
    }

    public function test_account_credentials_are_hidden_on_models_and_loaded_relations(): void
    {
        $password = Str::random(32);
        $user = User::factory()->unverified()->create(['mat_khau' => $password]);
        foreach (['google', 'facebook'] as $provider) {
            $user->socialAccounts()->create([
                'nha_cung_cap' => $provider,
                'ma_nguoi_dung_nha_cung_cap' => (string) Str::uuid(),
            ]);
        }
        foreach ([VerificationTokenService::EMAIL => 60, VerificationTokenService::PASSWORD => 15] as $purpose => $minutes) {
            $user->verificationTokens()->create([
                'loai_xac_thuc' => $purpose,
                'ma_token_bam' => hash('sha256', random_bytes(32)),
                'thoi_gian_het_han' => now()->addMinutes($minutes),
            ]);
        }

        $user->refresh()->load('socialAccounts', 'verificationTokens');
        $remember = Str::random(32);
        $user->fill(['remember_token' => $remember]);
        $user->setRememberToken($remember);
        $this->assertNull($user->getRememberToken());
        $this->assertArrayNotHasKey('remember_token', $user->getAttributes());
        $secrets = [$password, $this->storedPassword($user), $remember];
        foreach ($user->socialAccounts as $account) {
            // OAuth chỉ lưu định danh. Token trả về từ nhà cung cấp không được nhận qua fill().
            $tokens = [];
            foreach (self::PROVIDER_TOKENS as $field) {
                $tokens[$field] = Str::random(32);
            }
            $account->fill($tokens);
            $this->assertSame([], array_intersect_key($account->getAttributes(), $tokens));
            $values = [$account->ma_nguoi_dung_nha_cung_cap, ...array_values($tokens)];
            $this->assertSafeSerialization($account, $values);
            array_push($secrets, ...$values);
        }
        foreach ($user->verificationTokens as $token) {
            $this->assertSafeSerialization($token, [$token->ma_token_bam]);
            $secrets[] = $token->ma_token_bam;
        }

        $data = $this->assertSafeSerialization($user, $secrets);
        $this->assertCount(2, $data['social_accounts']);
        $this->assertCount(2, $data['verification_tokens']);
    }

    private function assertSafeSerialization(Model $model, array $secrets): array
    {
        $data = $model->toArray();
        $this->assertSame($data, json_decode($model->toJson(), true, flags: JSON_THROW_ON_ERROR));
        $this->assertSame($model->getKey(), $data[$model->getKeyName()]);

        $serialized = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        foreach (['mat_khau', 'remember_token', 'ma_nguoi_dung_nha_cung_cap', 'ma_token_bam', ...self::PROVIDER_TOKENS] as $field) {
            $this->assertStringNotContainsString('"'.$field.'":', $serialized);
        }
        foreach ($secrets as $secret) {
            $this->assertStringNotContainsString($secret, $serialized);
        }

        return $data;
    }
}

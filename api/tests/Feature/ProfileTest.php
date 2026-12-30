<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_and_inactive_user_cannot_update_profile_or_avatar(): void
    {
        $this->patchJson('/api/v1/me', ['ho_ten' => 'Khách'])->assertUnauthorized();
        $this->postJson('/api/v1/me/avatar', [])->assertUnauthorized();

        $locked = User::factory()->create(['trang_thai_hoat_dong' => false])->refresh();
        Sanctum::actingAs($locked);

        $this->patchJson('/api/v1/me', ['ho_ten' => 'Bị Khóa'])->assertForbidden();

        Sanctum::actingAs($locked);
        $this->postJson('/api/v1/me/avatar', [
            'anh_dai_dien' => UploadedFile::fake()->image('avatar.png', 100, 100),
        ])->assertForbidden();
    }

    public function test_user_and_admin_can_update_allowed_fields_and_clear_phone(): void
    {
        $user = User::factory()->create([
            'ho_ten' => 'Người Dùng Cũ',
            'so_dien_thoai' => '0900000001',
            'vai_tro' => 'user',
        ])->refresh();

        Sanctum::actingAs($user);

        $this->patchJson('/api/v1/me', [
            'ho_ten' => '  Trương Ngọc Châu  ',
            'so_dien_thoai' => '0912345678',
        ])
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Trương Ngọc Châu')
            ->assertJsonPath('data.so_dien_thoai', '0912345678')
            ->assertJsonPath('data.vai_tro', 'user');

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Trương Ngọc Châu')
            ->assertJsonPath('data.so_dien_thoai', '0912345678');

        $this->patchJson('/api/v1/me', [
            'so_dien_thoai' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->patchJson('/api/v1/me', [
            'ho_ten' => 'Trương Ngọc Châu Mới',
        ])
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Trương Ngọc Châu Mới')
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Trương Ngọc Châu Mới')
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->patchJson('/api/v1/me', [
            'so_dien_thoai' => '123-abc',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['so_dien_thoai']);

        $admin = User::factory()->create([
            'vai_tro' => 'admin',
            'so_dien_thoai' => '0988777666',
        ])->refresh();
        Sanctum::actingAs($admin);

        $this->patchJson('/api/v1/me', ['so_dien_thoai' => null])
            ->assertOk()
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->patchJson('/api/v1/me', ['ho_ten' => 'Quản Trị Mới'])
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Quản Trị Mới')
            ->assertJsonPath('data.so_dien_thoai', null)
            ->assertJsonPath('data.vai_tro', 'admin');

        $this->getJson('/api/v1/me')
            ->assertOk()
            ->assertJsonPath('data.ho_ten', 'Quản Trị Mới')
            ->assertJsonPath('data.so_dien_thoai', null);

        $this->patchJson('/api/v1/me', ['vai_tro' => 'user'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['vai_tro']);
    }

    public function test_be_nc_t1_rejects_role_escalation_and_disallowed_fields(): void
    {
        $user = User::factory()->create([
            'ho_ten' => 'Châu',
            'vai_tro' => 'user',
            'trang_thai_hoat_dong' => true,
        ])->refresh();
        $originalEmail = $user->email;

        Sanctum::actingAs($user);

        foreach ([
            ['vai_tro' => 'admin'],
            ['trang_thai_hoat_dong' => false],
            ['email' => 'hacked@example.test'],
            ['mat_khau' => 'NewPass!2026'],
            ['ten_dang_nhap' => 'admin_fake'],
            ['anh_dai_dien' => 'https://evil.example/a.png'],
        ] as $payload) {
            $field = array_key_first($payload);
            $this->patchJson('/api/v1/me', $payload)
                ->assertUnprocessable()
                ->assertJsonValidationErrors([$field]);
        }

        $fresh = $user->fresh();
        $this->assertSame('user', $fresh->vai_tro);
        $this->assertTrue($fresh->trang_thai_hoat_dong);
        $this->assertSame($originalEmail, $fresh->email);
    }

    public function test_user_can_upload_and_replace_avatar_and_validates_type_and_size(): void
    {
        Storage::fake('public');
        $user = User::factory()->create()->refresh();
        Sanctum::actingAs($user);

        $this->postJson('/api/v1/me/avatar', [
            'anh_dai_dien' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['anh_dai_dien']);

        $this->postJson('/api/v1/me/avatar', [
            'anh_dai_dien' => UploadedFile::fake()->image('huge.png', 200, 200)->size(2500),
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['anh_dai_dien']);

        $first = UploadedFile::fake()->image('avatar1.png', 200, 200);
        $firstResponse = $this->postJson('/api/v1/me/avatar', ['anh_dai_dien' => $first])
            ->assertOk();

        $firstUrl = $firstResponse->json('data.anh_dai_dien');
        $this->assertMatchesRegularExpression('~^/api/v1/avatars/[A-Za-z0-9]{40}\.png$~', $firstUrl);
        $firstFilename = basename($firstUrl);
        Storage::disk('public')->assertExists('avatars/'.$firstFilename);

        $this->get($firstUrl)
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $second = UploadedFile::fake()->image('avatar2.jpg', 200, 200);
        $secondResponse = $this->postJson('/api/v1/me/avatar', ['anh_dai_dien' => $second])
            ->assertOk();

        $secondUrl = $secondResponse->json('data.anh_dai_dien');
        $secondFilename = basename($secondUrl);
        Storage::disk('public')->assertMissing('avatars/'.$firstFilename);
        Storage::disk('public')->assertExists('avatars/'.$secondFilename);
    }
}

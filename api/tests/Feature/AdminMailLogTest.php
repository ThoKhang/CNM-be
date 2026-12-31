<?php

namespace Tests\Feature;

use App\Models\MailEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AdminMailLogTest extends TestCase
{
    use DatabaseTransactions;

    private string $eventKey;

    protected function setUp(): void
    {
        parent::setUp();
        $this->eventKey = 'da_thu:'.Str::uuid();
    }

    public function test_guest_and_non_admin_cannot_access_mail_logs(): void
    {
        $this->getJson('/api/v1/admin/mail-logs')->assertUnauthorized();
        $this->getJson('/api/v1/admin/mail-logs/1')->assertUnauthorized();

        $customer = User::factory()->create(['vai_tro' => 'user'])->refresh();
        Sanctum::actingAs($customer);

        $this->getJson('/api/v1/admin/mail-logs')->assertForbidden();
        $this->getJson('/api/v1/admin/mail-logs/1')->assertForbidden();
    }

    public function test_admin_can_filter_mail_logs_and_view_masked_attempts_by_event(): void
    {
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $recipient = User::factory()->create(['email' => 'ngocchau@example.test'])->refresh();

        MailEvent::create([
            'ma_su_kien' => $this->eventKey,
            'loai_su_kien' => 'da_thu',
            'ma_nguoi_nhan' => $recipient->getKey(),
            'du_lieu_an_toan' => ['ma_don_hang' => 101],
        ]);

        MailEvent::whereKey($this->eventKey)->update([
            'trang_thai' => MailEvent::THANH_CONG,
            'so_lan_thu' => 2,
        ]);

        $firstId = DB::table('lich_su_gui_mail')->insertGetId([
            'ma_su_kien' => $this->eventKey,
            'lan_thu' => 1,
            'ma_nguoi_dung' => $recipient->getKey(),
            'email_nguoi_nhan' => 'ngocchau@example.test',
            'loai_mau_mail' => 'da_thu',
            'tieu_de' => '[VELO7] Thanh toán thành công',
            'trang_thai_gui' => 'that_bai',
            'thong_bao_loi' => 'Lỗi gửi thư tạm thời. ?token=SECRET_TOKEN_123 https://shop.test/dat-lai-mat-khau?token=ABC',
            'thoi_gian_gui' => now()->subMinute(),
        ]);

        $secondId = DB::table('lich_su_gui_mail')->insertGetId([
            'ma_su_kien' => $this->eventKey,
            'lan_thu' => 2,
            'ma_nguoi_dung' => $recipient->getKey(),
            'email_nguoi_nhan' => 'ngocchau@example.test',
            'loai_mau_mail' => 'da_thu',
            'tieu_de' => '[VELO7] Thanh toán thành công',
            'trang_thai_gui' => 'thanh_cong',
            'thong_bao_loi' => null,
            'thoi_gian_gui' => now(),
        ]);

        $legacyId = DB::table('lich_su_gui_mail')->insertGetId([
            'ma_su_kien' => null,
            'lan_thu' => null,
            'ma_nguoi_dung' => $recipient->getKey(),
            'email_nguoi_nhan' => 'ngocchau@example.test',
            'loai_mau_mail' => 'xac_thuc_email',
            'tieu_de' => '[VELO7] Xác thực email',
            'trang_thai_gui' => 'thanh_cong',
            'thong_bao_loi' => null,
            'thoi_gian_gui' => now()->subMinutes(5),
        ]);

        Sanctum::actingAs($admin);

        $listResponse = $this->getJson('/api/v1/admin/mail-logs?ma_su_kien='.urlencode($this->eventKey).'&trang_thai_gui=that_bai')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.ma_lich_su_mail', (string) $firstId)
            ->assertJsonPath('data.0.email_nguoi_nhan', 'ng***@example.test')
            ->assertJsonPath('data.0.trang_thai_su_kien', 'thanh_cong');

        $errorText = (string) $listResponse->json('data.0.thong_bao_loi');
        $this->assertStringNotContainsString('SECRET_TOKEN_123', $errorText);
        $this->assertStringNotContainsString('dat-lai-mat-khau', $errorText);

        $this->getJson('/api/v1/admin/mail-logs/'.$secondId)
            ->assertOk()
            ->assertJsonPath('data.ma_lich_su_mail', (string) $secondId)
            ->assertJsonCount(2, 'data.cac_lan_thu')
            ->assertJsonPath('data.cac_lan_thu.0.lan_thu', 1)
            ->assertJsonPath('data.cac_lan_thu.0.trang_thai_gui', 'that_bai')
            ->assertJsonPath('data.cac_lan_thu.1.lan_thu', 2)
            ->assertJsonPath('data.cac_lan_thu.1.trang_thai_gui', 'thanh_cong');

        $this->getJson('/api/v1/admin/mail-logs/'.$legacyId)
            ->assertOk()
            ->assertJsonPath('data.ma_su_kien', null)
            ->assertJsonCount(0, 'data.cac_lan_thu');
    }
}

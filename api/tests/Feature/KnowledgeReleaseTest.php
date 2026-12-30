<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Chat\Evaluation\BenchmarkSet;
use App\Services\Chat\Evaluation\ChatBenchmark;
use App\Services\Rag\GuideEvidence;
use App\Services\Rag\KnowledgeChecklist;
use App\Services\Rag\KnowledgeReader;
use App\Services\Rag\KnowledgeSearch;
use App\Services\Rag\SourceImporter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ShoppingTestCase;

final class KnowledgeReleaseTest extends ShoppingTestCase
{
    private const ADMIN = '/api/v1/admin/knowledge';

    private const RELEASE = self::ADMIN.'/release';

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
    }

    private function audit(int $exit): array
    {
        $this->assertSame($exit, Artisan::call('rag:audit', ['--released' => true, '--json' => true]));

        return json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR);
    }

    private function entry(array $row): array
    {
        return [
            'id' => $row['id'], 'ma_nguon' => $row['ma_nguon'], 'phien_ban' => $row['phien_ban'],
            'dau_noi_dung' => $row['dau_noi_dung'], 'dau_ra_soat' => $row['ra_soat']['dau_ra_soat'],
        ];
    }

    private function draft(string $code): array
    {
        $draft = app(SourceImporter::class)->stage($code);
        $row = $this->getJson(self::ADMIN.'/'.$draft->id)->assertOk()->json('data');

        return $this->entry($row);
    }

    public function test_release_requires_an_active_admin_with_review_permission(): void
    {
        $this->postJson(self::RELEASE)->assertUnauthorized();
        $this->actingAs(User::factory()->create()->refresh())->postJson(self::RELEASE)->assertForbidden();
        Auth::forgetGuards();
        $this->withToken($this->admin->createToken('test', ['cart'])->plainTextToken)
            ->postJson(self::RELEASE)->assertForbidden();
        $this->admin->forceFill(['trang_thai_hoat_dong' => false])->save();
        Auth::forgetGuards();
        $this->actingAs($this->admin, 'web')->postJson(self::RELEASE)->assertForbidden();
    }

    public function test_release_requires_an_explicit_unique_list_of_complete_decisions(): void
    {
        $this->actingAs($this->admin, 'web');
        $item = $this->draft('faq-bien-the');
        foreach ([[], [$item, $item], [['cong_khai' => true] + $item],
            [array_diff_key($item, ['dau_ra_soat' => true])], [['phien_ban' => '1'] + $item]] as $list) {
            $this->postJson(self::RELEASE, ['nguon' => $list])->assertUnprocessable();
        }
        $this->assertSame(0, NguonTriThuc::published()->count());
    }

    public function test_one_wrong_version_code_or_stamp_rolls_back_the_whole_release(): void
    {
        $this->actingAs($this->admin, 'web');
        $a = $this->draft('co-giant-escape-3');
        $b = $this->draft('faq-gio-hang');
        foreach (['phien_ban' => 2, 'ma_nguon' => 'faq-dia-chi', 'dau_noi_dung' => str_repeat('0', 64),
            'dau_ra_soat' => str_repeat('f', 64)] as $field => $bad) {
            $this->postJson(self::RELEASE, ['nguon' => [[$field => $bad] + $b, $a]])->assertConflict();
            $this->assertSame(0, NguonTriThuc::whereNotNull('nguoi_duyet')->count());
        }
        $this->postJson(self::RELEASE, ['nguon' => [$a, $b]])->assertOk()->assertJsonCount(2, 'data');
        $this->assertSame(2, NguonTriThuc::published()->where('nguoi_duyet', $this->admin->getKey())->count());
    }

    public function test_expiring_first_chart_during_last_write_does_not_leave_a_partial_release(): void
    {
        $this->actingAs($this->admin, 'web');
        $first = $this->draft('co-giant-escape-3');
        $last = $this->draft('faq-bien-the');
        $expiry = NguonTriThuc::findOrFail($first['id'])->het_hieu_luc;
        NguonTriThuc::updated(function (NguonTriThuc $source) use ($last, $expiry) {
            if ((string) $source->id === $last['id']) {
                $this->travelTo($expiry);
            }
        });
        $this->postJson(self::RELEASE, ['nguon' => [$first, $last]])->assertConflict();
        $this->assertTrue(now()->equalTo($expiry));
        $this->assertSame(0, NguonTriThuc::whereNotNull('nguoi_duyet')->count());
        $this->assertSame(0, NguonTriThuc::where('dang_dung', true)->count());
    }

    public function test_single_and_grouped_approval_block_held_content_and_demo_bikes(): void
    {
        $this->actingAs($this->admin, 'web');
        $ready = $this->draft('co-giant-escape-3');
        foreach (['co-trek-domane-al-2-gen-4', 'co-specialized-diverge-e5', 'sp-trek-domane-al-2-gen-4',
            'sp-aero-r1', 'sp-ridge-x3', 'sp-city-s1'] as $code) {
            $blocked = $this->draft($code);
            $this->postJson(self::ADMIN.'/'.$blocked['id'].'/publish', ['dau_noi_dung' => $blocked['dau_noi_dung']])->assertConflict();
            $this->getJson('/api/v1/chat/knowledge/'.$code.'/1')->assertNotFound();
        }
        $this->postJson(self::RELEASE, ['nguon' => [$ready, $blocked]])->assertConflict();
        $this->assertSame(0, NguonTriThuc::published()->count());
        Http::assertNothingSent();
    }

    public function test_technical_guides_are_bound_to_one_complete_reviewed_article_and_expose_only_public_evidence(): void
    {
        $this->actingAs($this->admin, 'web');
        $cases = collect((new BenchmarkSet(suite: '32c'))->retrieval)->whereNotNull('dau_bai');
        $this->assertCount(16, $cases->unique('code'));
        foreach ($cases as $case) {
            $code = $case['code'];
            $row = app(SourceImporter::class)->stage($code);
            $this->assertSame($case['dau_bai'], $row->dau_noi_dung);
            $this->assertCount(1, $row->chunks);
            $this->assertFalse(GuideEvidence::permits($code, str_repeat('0', 64), now()));
            $this->assertFalse(GuideEvidence::permits($code, $row->dau_noi_dung, Carbon::parse('2026-12-28 23:59:59 UTC')));
            $this->assertTrue(GuideEvidence::permits($code, $row->dau_noi_dung, Carbon::parse('2026-12-29 07:00:00 +07:00')));
            $this->assertFalse(GuideEvidence::permits($code, $row->dau_noi_dung, Carbon::parse('2027-03-29 07:00:00 +07:00')));
            $meta = $row->publicMetadata();
            $this->assertArrayNotHasKey('tu_khoa', $meta);
            $evidence = $meta['doi_chieu_ky_thuat'];
            $this->assertSame('2026-12-29', $evidence['ngay_doi_chieu']);
            $this->assertSame('2027-03-29T00:00:00Z', $evidence['het_hieu_luc']);
            $this->assertNotEmpty($evidence['gioi_han']);
            $this->assertGreaterThanOrEqual(2, count(array_unique($evidence['tai_lieu'])));
            foreach ($evidence['tai_lieu'] as $url) {
                $this->assertStringStartsWith('https://', $url);
                $this->assertNotFalse(filter_var($url, FILTER_VALIDATE_URL));
            }
            $this->assertStringNotContainsString($row->dau_noi_dung, json_encode($meta));
            if (in_array($code, ['hd-phanh-yeu', 'hd-phanh-dinh-dau', 'hd-carbon-va-cham'], true)) {
                $this->assertSame('dung_xe', $evidence['pham_vi']);
                $this->assertStringContainsString('dừng', mb_strtolower($row->chunks->sole()->noi_dung));
            }
        }
        Http::assertNothingSent();
    }

    public function test_expired_technical_evidence_blocks_search_citations_and_new_publication_but_allows_revocation(): void
    {
        $this->actingAs($this->admin, 'web');
        $brake = $this->draft('hd-phanh-yeu');
        $chain = $this->draft('hd-tra-dau');
        $ordinary = $this->draft('hd-gravel');
        $this->travelTo(Carbon::parse('2027-03-28 23:59:59 UTC'));
        $this->postJson(self::RELEASE, ['nguon' => [$ordinary, $brake]])->assertOk();
        $url = '/api/v1/chat/knowledge/hd-phanh-yeu/1';
        $q = 'Tay phanh bóp sát ghi đông';
        $search = app(KnowledgeSearch::class);
        $hit = $search->search($q)[0];
        $this->getJson($url)->assertOk()->assertJsonPath('data.metadata.doi_chieu_ky_thuat.pham_vi', 'dung_xe');
        $this->assertSame(0, Artisan::call('rag:search', ['question' => $q]));
        $output = Artisan::output();
        $this->assertStringContainsString('2027-03-29T00:00:00Z', $output);
        $this->assertStringContainsString($hit['metadata']['doi_chieu_ky_thuat']['gioi_han'], $output);
        $this->assertSame(1, substr_count($output, 'https://si.shimano.com/'));
        $this->travelTo(Carbon::parse('2027-03-29 00:00:00 UTC'));
        $this->getJson($url)->assertNotFound();
        $this->getJson('/api/v1/chat/knowledge/hd-gravel/1')->assertOk();
        $this->assertSame([], $search->search($q));
        $this->assertSame([], $search->preview($q));
        $this->assertSame(0, Artisan::call('rag:search', ['question' => $q]));
        $this->assertStringContainsString('Chưa có nguồn phù hợp.', Artisan::output());
        $this->assertNull(app(KnowledgeReader::class)->resolve('hd-phanh-yeu', 1, $hit['ma_doan']));
        $this->getJson(self::ADMIN.'/'.$chain['id'])->assertOk()->assertJsonPath('data.ra_soat.ket_luan', 'can_xac_minh');
        $this->postJson(self::RELEASE, ['nguon' => [$chain]])->assertConflict();
        $this->assertSame(16, $this->audit(1)['tong']['doi_chieu_ky_thuat_can_xem_lai']);
        $this->postJson(self::ADMIN.'/'.$brake['id'].'/revoke', ['dau_noi_dung' => $brake['dau_noi_dung']])->assertOk();
        Http::assertNothingSent();
    }

    public function test_technical_expiry_at_end_of_release_rolls_back_even_if_last_source_has_no_expiry(): void
    {
        $this->actingAs($this->admin, 'web');
        $first = $this->draft('hd-ap-suat');
        $last = $this->draft('hd-gravel');
        NguonTriThuc::updated(function (NguonTriThuc $source) use ($last) {
            if ((string) $source->id === $last['id']) {
                $this->travelTo(Carbon::parse('2027-03-29 00:00:00 UTC'));
            }
        });
        $this->postJson(self::RELEASE, ['nguon' => [$last, $first]])->assertConflict();
        $this->assertSame(0, NguonTriThuc::whereNotNull('nguoi_duyet')->count());
        $this->assertSame(0, NguonTriThuc::where('dang_dung', true)->count());
    }

    public function test_frame_drift_after_preview_requires_new_review_and_revocation_survives_a_broken_checklist(): void
    {
        $this->actingAs($this->admin, 'web');
        $chart = $this->draft('co-giant-escape-3');
        $faq = $this->draft('faq-bien-the');
        $this->postJson(self::RELEASE, ['nguon' => [$faq]])->assertOk();
        ProductVariant::where('ma_sku', 'GES3-A-M')->toBase()->update(['kich_thuoc_khung' => 'XL']);
        $this->postJson(self::RELEASE, ['nguon' => [$chart]])->assertConflict();
        $this->app->bind(KnowledgeChecklist::class, fn () => new KnowledgeChecklist('/missing/'.Str::uuid()));
        $this->postJson(self::ADMIN.'/'.$chart['id'].'/publish', ['dau_noi_dung' => $chart['dau_noi_dung']])->assertConflict();
        $this->postJson(self::ADMIN.'/'.$faq['id'].'/revoke', ['dau_noi_dung' => $faq['dau_noi_dung']])->assertOk();
        $this->assertSame(0, NguonTriThuc::published()->count());
    }

    public function test_two_approved_charts_restore_advice_and_removing_one_disables_only_its_own_scenarios(): void
    {
        $this->actingAs($this->admin, 'web');
        $escape = $this->draft('co-giant-escape-3');
        $marlin = $this->draft('co-trek-marlin-5-gen-3');
        $set = new BenchmarkSet;
        $advice = new BenchmarkSet(json_encode(['retrieval' => [], 'advice' => $set->advice], JSON_THROW_ON_ERROR));
        $benchmark = app(ChatBenchmark::class);
        $measure = function (int $expected, array $missing) use ($benchmark, $advice) {
            $r = $benchmark->run($advice, false);
            $this->assertSame($expected, $r['advice']['passed']);
            $this->assertSame($missing, collect($r['results'])->where('mode', 'thieu_nguon')
                ->filter(fn ($row) => $row['errors'])->pluck('id')->values()->all());
        };
        $measure(36, ['S018', 'S019', 'S020', 'S039']);
        $this->postJson(self::RELEASE, ['nguon' => [$escape]])->assertOk();
        $measure(39, ['S018']);
        $this->postJson(self::RELEASE, ['nguon' => [$marlin]])->assertOk();
        $measure(40, []);
        $this->postJson(self::ADMIN.'/'.$escape['id'].'/revoke', ['dau_noi_dung' => $escape['dau_noi_dung']])->assertOk();
        $measure(37, ['S019', 'S020', 'S039']);
        $this->postJson(self::RELEASE, ['nguon' => [$escape]])->assertConflict();
        $this->assertSame('thieu_nguon', $this->ask('Trek Domane AL 2 Gen 4 cao 168 cm size 50')['che_do']);
        Http::assertNothingSent();
    }

    public function test_partial_account_articles_do_not_replace_recovery_or_unlink_instructions(): void
    {
        $this->actingAs($this->admin, 'web');
        $login = $this->draft('faq-dang-nhap');
        $change = $this->draft('faq-doi-mat-khau');
        $this->postJson(self::RELEASE, ['nguon' => [$login, $change]])->assertOk();
        $search = app(KnowledgeSearch::class);
        foreach (['Quên mk thì khôi phục tài khoản thế nào?', 'Tôi cần đặt lại mật khẩu', 'Gỡ liên kết đăng nhập Google thế nào?'] as $query) {
            $this->assertSame([], $search->search($query));
        }
        $recovery = $this->draft('faq-quen-mat-khau');
        $this->postJson(self::RELEASE, ['nguon' => [$recovery]])->assertOk();
        $this->assertSame(['faq-quen-mat-khau'], array_column($search->search('Quên mk thì khôi phục tài khoản thế nào?'), 'ma_nguon'));
    }

    public function test_public_release_is_exactly_the_reviewed_scope_and_keeps_the_global_readiness_separate(): void
    {
        $this->actingAs($this->admin, 'web');
        $this->artisan('rag:index')->assertSuccessful();
        $initial = $this->audit(1);
        $this->assertFalse($initial['dung_pham_vi_duyet']);
        $this->assertSame(0, Artisan::call('rag:audit', ['--json' => true]));
        $this->assertArrayNotHasKey('dung_pham_vi_duyet', json_decode(Artisan::output(), true, flags: JSON_THROW_ON_ERROR));
        $selected = collect($initial['nguon'])->where('trang_thai', 'ban_nhap')->where('ra_soat.ket_luan', 'de_nghi_duyet')
            ->map($this->entry(...))->values()->all();
        $this->assertCount(147, $selected);
        $this->postJson(self::RELEASE, ['nguon' => $selected])->assertOk()->assertJsonCount(147, 'data');
        $live = $this->audit(0);
        $this->assertTrue($live['dung_pham_vi_duyet']);
        $this->assertFalse($live['san_sang']);
        $this->assertSame(0, $live['tong']['nhap_de_nghi_duyet']);
        $this->assertSame(147, $live['tong']['da_duyet_dung_phieu']);
        $this->assertSame(8, $live['tong']['ban_nhap']);
        $this->assertEqualsCanonicalizing((new KnowledgeChecklist)->recommendedCodes(), NguonTriThuc::published()->pluck('ma_nguon')->all());
        $this->assertSame(0, NguonTriThuc::where('dang_dung', false)->whereNotNull('nguoi_duyet')->count());
        $this->assertSame(1, Artisan::call('rag:audit', ['--strict' => true]));
        $search = app(KnowledgeSearch::class);
        foreach (['Đã trả tiền nhưng trạng thái chưa cập nhật' => 'faq-tru-tien',
            'Tôi muốn chấm sao sản phẩm đã mua' => 'faq-danh-gia'] as $question => $code) {
            $this->assertSame($code, $search->search($question)[0]['ma_nguon'] ?? null, $question);
        }
        $this->assertSame('faq-doi-mat-khau', $search->search('Đổi mật khẩu hiện tại')[0]['ma_nguon']);
        $this->assertSame(40, app(ChatBenchmark::class)->run(new BenchmarkSet, false)['advice']['passed']);
        $first = $selected[0];
        $this->postJson(self::ADMIN.'/'.$first['id'].'/revoke', ['dau_noi_dung' => $first['dau_noi_dung']])->assertOk();
        $this->assertFalse($this->audit(1)['dung_pham_vi_duyet']);
        Http::assertNothingSent();
    }
}

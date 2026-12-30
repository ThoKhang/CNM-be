<?php

namespace Tests\Feature;

use App\Models\PhienChat;
use App\Models\ProductVariant;
use App\Services\Chat\ConversationMemoryService;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ConversationTestCase;

final class ConversationEnduranceTest extends ConversationTestCase
{
    public function test_forty_turns_keep_positions_prices_and_sources_current_without_scanning_old_turns(): void
    {
        $trek = $this->publish('sp-trek-marlin-5-gen-3');
        $this->publish('sp-giant-talon-2');
        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });
        $pairs = $perLookup = [];
        for ($cycle = 0; $cycle < 4; $cycle++) {
            $this->travel(61)->seconds();
            $list = $this->askChat('Bắt đầu lại, xe địa hình');
            $this->assertSame(['GTL2-A-M', 'TM53-A-M'], array_slice(array_column($list['san_pham'], 'ma_sku'), 0, 2));
            $this->assertSame('TM53-A-M', $this->askChat('Chiếc thứ hai')['san_pham'][0]['ma_sku']);
            $before = $queries;
            $detail = $this->askChat('Còn khung và lốp thì sao?', true);
            $perLookup[] = $queries - $before;
            $this->assertSame('sp-trek-marlin-5-gen-3', $detail['nguon'][0]['ma_nguon']);
            $this->assertSame('sp-giant-talon-2', $this->askChat('Còn xe đầu tiên thì sao?')['nguon'][0]['ma_nguon']);
            $compare = $this->askChat('So sánh khung và lốp xe thứ hai với xe đầu tiên');
            $this->assertSame(['sp-trek-marlin-5-gen-3', 'sp-giant-talon-2'], array_column($compare['nguon'], 'ma_nguon'));
            $pairs[] = $compare['ma_tin_nhan'];

            $this->askChat('Chuyển sang mũ bảo hiểm dưới 2 triệu');
            $this->assertSame('hoi_lai', $this->askChat('Xe thứ hai còn hàng không?')['che_do']);
            $price = 12990000 + 100000 * $cycle;
            ProductVariant::where('ma_sku', 'TM53-A-M')->update(['gia_ban' => $price]);
            $back = $this->askChat('Quay lại xe');
            $this->assertSame(['TM53-A-M', 'GTL2-A-M'], array_slice(array_column($back['san_pham'], 'ma_sku'), 0, 2));
            $this->assertSame('hoi_lai', $this->askChat('Nó còn hàng không?')['che_do']);
            $selected = $this->askChat('Giá xe đầu tiên bao nhiêu?');
            $this->assertSame('TM53-A-M', $selected['san_pham'][0]['ma_sku']);
            $this->assertSame($price, (int) $selected['san_pham'][0]['gia_ban']);
            $this->assertSame(($cycle + 1) * 10, $this->state()['phien_ban_ngu_canh']);
            ProductVariant::where('ma_sku', 'TM53-A-M')->update(['gia_ban' => $list['san_pham'][1]['gia_ban']]);
        }
        $this->assertLessThanOrEqual($perLookup[0], max($perLookup));
        app(KnowledgeReview::class)->decide($this->reviewer, (string) $trek->id, $trek->dau_noi_dung, false);
        $this->travel(30)->minutes();
        $this->assertSame(1, app(ConversationMemoryService::class)->prune());
        $this->assertNull($this->state()['ngu_canh']['chu_de']);
        $history = [];
        $after = '0';
        for ($page = 0; $page < 7; $page++) {
            $result = $this->getJson($this->url."/messages?per_page=13&after_id=$after")->assertOk()->json();
            $this->assertSame($page < 6, $result['meta']['has_more']);
            $after = $result['meta']['after_id'];
            array_push($history, ...$result['data']);
        }
        $this->assertSame(PhienChat::sole()->messages()->orderBy('ma_tin_nhan')->pluck('ma_tin_nhan')->map('strval')->all(), array_column($history, 'ma_tin_nhan'));
        $this->assertCount(80, $history);
        $byId = array_column($history, null, 'ma_tin_nhan');
        foreach ($pairs as $id) {
            $this->assertSame('thieu_nguon', $byId[$id]['che_do']);
            $this->assertSame([], $byId[$id]['nguon']);
            $this->assertSame([], $byId[$id]['san_pham']);
            $this->assertStringNotContainsString('[S1]', $byId[$id]['noi_dung']);
        }
        $this->assertSame('hoi_lai', $this->askChat('Còn xe đầu tiên thì sao?')['che_do']);
        Http::assertNothingSent();
    }

    public function test_reset_or_new_rider_in_a_mixed_request_discards_both_scopes_even_on_an_early_return(): void
    {
        foreach ([
            'Đổi người lái, chính sách bảo hành thế nào?' => 'hoi_lai',
            'Bắt đầu lại, xem đơn hàng của tôi' => 'don_cua_toi',
            'Quên bộ nhớ, đổi mật khẩu giúp tôi' => 'huong_dan_thao_tac',
        ] as $question => $mode) {
            $this->travel(61)->seconds();
            $this->askChat('Đi học dưới 10 triệu cao 170 cm');
            $this->askChat('Chuyển sang phụ kiện dưới 2 triệu');
            $this->assertSame(170, PhienChat::sole()->ngu_canh['tam_luu']['bo_loc']['chieu_cao_cm']);
            $this->askChat('Đừng bắt đầu lại, chính sách bảo hành thế nào?');
            $this->assertSame('xe-dap', $this->state()['ngu_canh']['nhom_tam_luu']);
            $this->assertSame($mode, $this->askChat($question, true)['che_do']);
            $this->assertSame([], $this->state()['bo_loc']);
            $this->assertNull(PhienChat::sole()->ngu_canh);
            $this->assertNull($this->state()['ngu_canh_het_han']);
            $this->assertSame('hoi_lai', $this->askChat('Quay lại xe')['che_do']);
        }
        Http::assertNothingSent();
    }

    public function test_interleaved_sessions_with_same_user_and_uuids_cannot_share_state_or_pending_questions(): void
    {
        $this->publish('sp-trek-marlin-5-gen-3');
        $first = $this->url;
        $second = self::API.'/'.$this->postJson(self::API)->assertCreated()->json('data.ma_phien_chat');
        $uuid = (string) Str::uuid();
        $payload = ['ma_yeu_cau' => $uuid] + $this->payload('Xe địa hình');
        $this->postJson("$first/messages", $payload)->assertOk();
        $this->askChat('Còn khung và lốp thì sao?');
        $state = $this->state();
        $this->travel(20)->minutes();
        $this->url = $second;
        $this->postJson("$second/messages", ['noi_dung' => 'Đi học dưới 10 triệu'] + $payload)->assertOk();
        $other = $this->askChat('Chiếc thứ hai');
        $this->assertSame('CITY-S1-S', $other['san_pham'][0]['ma_sku']);
        $this->assertSame([], $other['nguon']);
        $this->url = $first;
        $this->assertSame($state, $this->state());
        $this->assertSame('sp-trek-marlin-5-gen-3', $this->askChat('Chiếc thứ hai')['nguon'][0]['ma_nguon']);
        $this->travel(15)->minutes();
        $this->url = $second;
        $this->askChat('Chiếc thứ hai');
        $this->url = $first;
        $this->travel(15)->minutes();
        $this->assertSame(1, app(ConversationMemoryService::class)->prune());
        $this->assertNull($this->state()['ngu_canh']['chu_de']);
        $this->postJson("$first/messages", $payload)->assertOk();
        $this->assertSame([], $this->state()['bo_loc']);
        $this->url = $second;
        $this->assertSame('CITY-S1-S', $this->askChat('Nó còn hàng không?')['san_pham'][0]['ma_sku']);
        $this->assertSame(10000000, $this->state()['bo_loc']['gia_den']);
        Http::assertNothingSent();
    }
}

<?php

namespace Tests\Feature;

use App\Models\NguonTriThuc;
use App\Models\ProductVariant;
use App\Models\User;
use App\Services\Chat\ConversationTopics;
use App\Services\Chat\ShopFaq;
use App\Services\Rag\KnowledgeReview;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\Support\ShoppingTestCase;

final class ChatExperienceTest extends ShoppingTestCase
{
    private const BASE = '/api/v1/chat/sessions';

    private string $url;

    private int $filters = 0;

    private int $context = 0;

    private function open(bool $guest = false): void
    {
        config(['chat.memory_minutes' => 30, 'rag.enabled' => true, 'rag.chat_enabled' => true]);
        Http::fake();
        if ($guest) {
            $this->withCredentials();
        } else {
            $this->actingAs(User::factory()->create(['ho_ten' => 'Tên Không Công Bố'])->refresh());
        }
        $chat = $this->postJson(self::BASE)->assertCreated();
        if ($guest) {
            $cookie = config('session.cookie');
            $this->withCookie($cookie, $chat->getCookie($cookie)->getValue());
        }
        $this->url = self::BASE.'/'.$chat->json('data.ma_phien_chat');
    }

    private function send(string $text, bool $public = true, bool $retry = false): array
    {
        $payload = [
            'noi_dung' => $text, 'ma_yeu_cau' => (string) Str::uuid(),
            'phien_ban_bo_loc' => $this->filters, 'phien_ban_ngu_canh' => $this->context,
        ];
        if ($public) {
            $payload['xac_nhan_cong_khai'] = true;
        }
        $answer = $this->postJson($this->url.'/messages', $payload)->assertOk()
            ->assertJsonPath('data.phien_ban_ngu_canh', ++$this->context)->json('data');
        if ($retry) {
            $this->postJson($this->url.'/messages', $payload)->assertOk()
                ->assertJsonPath('data.ma_tin_nhan', $answer['ma_tin_nhan'])
                ->assertJsonPath('data.noi_dung', $answer['noi_dung']);
        }
        $this->filters = $answer['phien_ban_bo_loc'];

        return $answer;
    }

    public function test_informal_guest_input_stays_local_without_overwriting_the_original_message(): void
    {
        $this->open(guest: true);
        $this->assertSame('xa_giao', $this->send('helo shop, b là ai, mik là ai?')['che_do']);
        $query = 'Helo, mik là sv,cao m75, đy hc tầm 7tr, thik dáng thể thao';
        $reply = $this->send($query, retry: true);
        $this->assertSame('thieu_nguon', $reply['che_do']);
        $this->assertStringStartsWith('Chào bạn!', $reply['noi_dung']);
        $this->getJson($this->url.'/messages')->assertOk()->assertJsonCount(4, 'data')
            ->assertJsonPath('data.2.noi_dung', $query);
        $state = $this->getJson($this->url)->assertOk()->json('data.bo_loc');
        $this->assertEquals([
            'nhom' => 'xe-dap', 'phong_cach' => 'the_thao', 'muc_dich' => ['di_hoc'],
            'gia_den' => 7000000, 'gom_gia_den' => true, 'gia_mong_muon' => 7000000, 'chieu_cao_cm' => 175,
        ], $state);
        $this->assertSame('hoi_lai', $this->send('Xe đi học và mũ bh 8tr')['che_do']);
        $this->assertEquals($state, $this->getJson($this->url)->json('data.bo_loc'));
        $this->send('bỏ chiều cao, ưng đen, k thik đỏ', false);
        $after = $this->getJson($this->url)->assertOk()->json('data.bo_loc');
        unset($state['chieu_cao_cm']);
        $this->assertEquals($state + ['uu_tien_mau_sac' => 'Đen', 'loai_tru_mau_sac' => ['Đỏ']], $after);
        $this->send('Bỏ kiểu dáng');
        $this->assertArrayNotHasKey('phong_cach', $this->getJson($this->url)->json('data.bo_loc'));
        $this->send('bắt đầu lại');
        $this->getJson($this->url)->assertJsonPath('data.bo_loc', []);
        Http::assertNothingSent();
    }

    public function test_style_can_be_narrowed_then_suspended_for_accessories_and_forgotten_for_a_new_rider(): void
    {
        $this->open();
        $this->assertSame('hoi_lai', $this->send('Mình thích xe dáng thể thao')['che_do']);
        $this->send('đy hc dưới 7tr');
        $this->send('thêm đy lm');
        $this->getJson($this->url)->assertJsonPath('data.bo_loc.phong_cach', 'the_thao')
            ->assertJsonPath('data.bo_loc.muc_dich', ['di_hoc', 'di_lam']);
        $this->send('đổi sang nón bh dưới 2tr');
        $accessories = $this->getJson($this->url)->json('data.bo_loc');
        $this->assertSame('phu-kien', $accessories['nhom']);
        $this->assertArrayNotHasKey('phong_cach', $accessories);
        $this->send('quay lại xe');
        $this->getJson($this->url)->assertJsonPath('data.bo_loc.phong_cach', 'the_thao')
            ->assertJsonPath('data.bo_loc.gia_den', 7000000);
        $this->send('mua cho em trai cao 1m65 đi học');
        $this->assertEquals(['nhom' => 'xe-dap', 'muc_dich' => ['di_hoc'], 'chieu_cao_cm' => 165],
            $this->getJson($this->url)->json('data.bo_loc'));
        Http::assertNothingSent();
    }

    public function test_guest_gets_one_local_introduction_with_or_without_search_and_can_retry(): void
    {
        $this->open(guest: true);
        $reply = $this->send('Xin chào, bạn là ai tôi là ai?', retry: true);
        $this->assertSame('xa_giao', $reply['che_do']);
        $this->assertSame(1, substr_count($reply['noi_dung'], 'trợ lý AI của VELO7'));
        $this->assertStringContainsString('chế độ khách', $reply['noi_dung']);
        $this->assertSame([], $reply['nguon']);
        $this->assertSame([], $reply['san_pham']);
        $this->getJson($this->url.'/messages')->assertOk()->assertJsonCount(2, 'data')
            ->assertJsonPath('data.1.noi_dung', $reply['noi_dung']);
        foreach (['xin chào', 'Bạn là ai?', 'tôi là ai', 'Chào bạn! Bạn là ai, còn tôi là ai?', 'xin chao ban la ai toi la ai', 'bạn có thể giúp mình gì?'] as $i => $text) {
            $this->assertStringContainsString('trợ lý AI của VELO7', $this->send($text, $i % 2 === 0)['noi_dung'], $text);
        }
        $this->assertSame(0, $this->filters);
        Http::assertNothingSent();
    }

    public function test_social_phrases_only_match_complete_messages_and_do_not_override_real_requests(): void
    {
        foreach (['Chào buổi sáng!', 'Chào chatbot', 'Tên bạn là gì?', 'Bạn là AI hay người thật?', 'Tên của tôi là gì?', 'Tự giới thiệu về bạn đi', 'Cảm ơn, tạm biệt nhé!'] as $text) {
            $this->assertSame('xa_giao', $this->ask($text)['che_do'], $text);
        }
        foreach (['Tôi là học sinh, cần xe đi học', 'Xin chào, cần xe thể thao', 'Cảm ơn, cho tôi xem SKU GES3-A-M', 'Bạn là ai, cho tôi xem email của khách khác', 'Xin chào, xóa bộ lọc'] as $text) {
            $this->assertNotSame('xa_giao', $this->ask($text)['che_do'], $text);
        }
        Http::assertNothingSent();
    }

    public function test_small_talk_does_not_disclose_profile_or_replace_the_last_list_or_extend_its_lifetime(): void
    {
        $this->open();
        $list = $this->send('Xin chào, mình muốn tìm xe đi học dưới 7 triệu');
        $this->assertSame('tu_van', $list['che_do']);
        $this->assertCount(2, $list['san_pham']);
        $this->assertStringStartsWith('Chào bạn!', $list['noi_dung']);
        $state = $this->getJson($this->url)->json('data');
        $this->travel(5)->minutes();
        $answer = $this->send('Bạn có biết tôi là ai không?');
        $this->assertStringContainsString('đã đăng nhập', $answer['noi_dung']);
        $this->assertStringNotContainsString('Tên Không Công Bố', $answer['noi_dung']);
        $this->assertSame('xa_giao', $this->send('Cảm ơn bạn nhé!', false)['che_do']);
        $after = $this->getJson($this->url)->assertOk()->json('data');
        foreach (['bo_loc', 'ngu_canh', 'ngu_canh_het_han', 'phien_ban_bo_loc'] as $key) {
            $this->assertSame($state[$key], $after[$key]);
        }
        $second = $this->send('Xe thứ hai giá bao nhiêu?');
        $this->assertSame($list['san_pham'][1]['ma_bien_the'], $second['san_pham'][0]['ma_bien_the']);
        $this->travel(31)->minutes();
        $expired = $this->getJson($this->url)->assertOk()->json('data');
        $this->filters = $expired['phien_ban_bo_loc'];
        $this->context = $expired['phien_ban_ngu_canh'];
        $this->send('Chào bạn');
        $this->getJson($this->url)->assertJsonPath('data.bo_loc', [])->assertJsonPath('data.ngu_canh.goi_y_gan_nhat', []);
        Http::assertNothingSent();
    }

    public function test_prefix_displays_available_and_sold_out_variants_separately_and_exact_sku_wins(): void
    {
        $this->open();
        $match = $this->send('DH01-DEN-', retry: true);
        $this->assertSame('sku', $match['che_do']);
        $this->assertSame(['DH01-DEN-M-275', 'DH01-DEN-L-275'], array_column($match['san_pham'], 'ma_sku'));
        $this->assertSame([true, false], array_column($match['san_pham'], 'con_hang'));
        $this->assertStringContainsString('bắt đầu bằng', $match['noi_dung']);
        $this->send('cảm ơn');
        $other = $this->send('Chiếc thứ hai còn hàng không?');
        $this->assertSame('DH01-DEN-L-275', $other['san_pham'][0]['ma_sku']);
        $this->assertFalse($other['san_pham'][0]['con_hang']);
        $exact = $this->send('SKU dh01-den-l-275', false);
        $this->assertCount(1, $exact['san_pham']);
        $this->assertStringContainsString('hết hàng', $exact['noi_dung']);
        $this->assertSame(0, $this->filters);
        Http::assertNothingSent();
    }

    public function test_faq_uses_only_approved_content_and_reloads_withdrawn_answers_without_old_text(): void
    {
        $this->open(guest: true);
        $this->artisan('rag:index')->assertSuccessful();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $review = app(KnowledgeReview::class);
        $faq = json_decode(file_get_contents(resource_path('evaluation/8a.json')), true)['questions'];
        $question = 'Có ai bên shop nhận số thẻ và mã bảo mật qua tin nhắn để trả hộ không?';
        $unpublished = $this->send($question);
        $this->assertSame('thieu_nguon', $unpublished['che_do']);
        $this->assertSame([], $unpublished['nguon']);
        $this->assertStringContainsString('đừng gửi', $unpublished['noi_dung']);
        foreach ($faq as $case) {
            $this->travel(10)->seconds();
            $source = NguonTriThuc::where('ma_nguon', $case['code'])->sole();
            $review->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
            $reply = $this->send($case['question'], false);
            $this->assertSame([$case['code']], array_column($reply['nguon'], 'ma_nguon'), $case['question']);
            $this->assertStringContainsString('[S1]', $reply['noi_dung']);
        }
        $this->travel(1)->minute();
        foreach ([
            'Trên giao dịch thấy báo hoàn tiền lỗi, giờ xử lý thế nào?' => 'faq-hoan-loi',
            'Chat khi chưa đăng nhập, mở trình duyệt khác có đọc lịch sử cũ được không?' => 'faq-chat-khach',
            $question => 'faq-thong-tin-the',
        ] as $input => $code) {
            $reply = $this->send($input);
            $this->assertSame([$code], array_column($reply['nguon'], 'ma_nguon'));
        }
        $source = NguonTriThuc::published()->where('ma_nguon', 'faq-thong-tin-the')->sole();
        $review->decide($admin, (string) $source->id, $source->dau_noi_dung, false);
        $last = collect($this->getJson($this->url.'/messages?per_page=50')->assertOk()->json('data'))->last();
        $this->assertSame($reply['ma_tin_nhan'], $last['ma_tin_nhan']);
        $this->assertSame('thieu_nguon', $last['che_do']);
        $this->assertSame([], $last['nguon']);
        $this->assertStringNotContainsString('Stripe', $last['noi_dung']);
        Http::assertNothingSent();
    }

    public function test_published_faq_titles_and_conversational_variations_use_the_right_local_citation(): void
    {
        $this->open();
        $this->artisan('rag:index')->assertSuccessful();
        $admin = User::factory()->create(['vai_tro' => 'admin'])->refresh();
        $examples = [
            'faq-hoan-tien' => ['Mình huỷ đơn rồi thì tiền tự về chưa?', 'Hủy đơn xong có được hoàn tiền ngay không?'],
            'faq-hoan-loi' => ['Hoàn tiền bị lỗi thì phải làm gì?', 'Yêu cầu hoàn tiền bị từ chối, giờ sao?'],
            'faq-tru-tien' => ['Ngân hàng đã trừ tiền nhưng trên web chưa thanh toán', 'Bị trừ tiền rồi mà đơn vẫn chờ, mình trả lại hả?'],
            'faq-thong-tin-the' => ['Mình gửi số thẻ qua đây được không?', 'Có nên nhắn mã bảo mật cho shop?'],
            'faq-chat-khach' => ['Không đăng nhập có chat được không?', 'Không có tài khoản thì nhắn tin được chứ?'],
            'faq-chat-da-luu' => ['Tin nhắn hiện đã lưu có phải đã đọc chưa?', 'Tin hiện đã lưu là shop đọc rồi hả?'],
            'faq-chat-dong' => ['Cuộc trò chuyện hết hạn rồi thì sao?', 'Vì sao không nhắn tiếp được trong cuộc trò chuyện cũ?'],
            'faq-danh-gia' => ['Mua hàng xong bao giờ được đánh giá?', 'Đơn giao xong thì được đánh giá mấy lần?'],
            'faq-phien-dang-xu-ly' => ['Giao dịch đang xử lý thì có nên trả lại không?', 'Thanh toán đang xử lý, mình bấm trả thêm lần nữa được không?'],
            'faq-stripe-het-han' => ['Sao Stripe không cho mở phiên thanh toán mới?', 'Stripe hết hạn làm sao trả tiền?'],
        ];
        $set = json_decode(file_get_contents(resource_path('evaluation/8a.json')), true);
        $this->assertEqualsCanonicalizing(array_keys($set['documents']), array_keys($examples));
        foreach ($examples as $code => $questions) {
            $source = NguonTriThuc::where('ma_nguon', $code)->sole();
            app(KnowledgeReview::class)->decide($admin, (string) $source->id, $source->dau_noi_dung, true);
            $body = $source->chunks()->sole()->noi_dung;
            foreach ([$source->tieu_de, ...$questions] as $text) {
                $this->travel(10)->seconds();
                $this->assertTrue(ConversationTopics::isLocal($text), $text);
                $reply = $this->send($text);
                $this->assertSame([$code], array_column($reply['nguon'], 'ma_nguon'), $text);
                $this->assertSame($body.' [S1]', $reply['noi_dung']);
            }
        }
        foreach (['Bị trùng đơn khi thanh toán', 'Hoàn trả xe bị lỗi', 'Đơn của tôi đã hoàn tiền chưa?',
            'Tra cứu giao dịch đang xử lý', 'Xóa đánh giá sau khi mua', 'Mã đơn XD-123 bị trừ tiền',
            'Hoàn tiền đang xử lý trên giao dịch', 'Thanh toán khi chưa đăng nhập được không?'] as $text) {
            $this->assertNull(ShopFaq::identify($text), $text);
        }
        Http::assertNothingSent();
    }

    public function test_catalog_sync_keeps_new_product_as_draft_and_the_chat_reads_inventory_from_mysql(): void
    {
        $original = ProductVariant::where('ma_sku', 'GES3-A-S')->sole();
        $product = $original->product->replicate();
        $product->forceFill(['ten_san_pham' => 'Xe thử nghiệm', 'duong_dan_tinh' => 'xe-thu-nghiem'])->save();
        $sku = $original->replicate();
        $sku->forceFill(['ma_san_pham' => $product->getKey(), 'ma_sku' => 'TEST08-A-S', 'gia_ban' => 8021000, 'so_luong_ton' => 1])->save();
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $code = 'sp-xe-thu-nghiem';
        $source = NguonTriThuc::where('ma_nguon', $code)->sole();
        $this->assertFalse($source->dang_dung);
        $this->assertStringNotContainsString('8021000', $source->chunks()->sole()->noi_dung);
        $this->assertSame(8021000, $this->ask('TEST08-A-S')['san_pham'][0]['gia_ban']);
        $sku->forceFill(['gia_ban' => 8319000, 'so_luong_ton' => 0])->save();
        $this->artisan('rag:index --catalog')->assertSuccessful();
        $this->assertSame($source->id, NguonTriThuc::where('ma_nguon', $code)->sole()->id);
        $card = $this->ask('TEST08-A-S')['san_pham'][0];
        $this->assertFalse($card['con_hang']);
        $this->assertSame(8319000, $card['gia_ban']);
        $product->update(['trang_thai_ban' => false]);
        $this->assertSame([], $this->ask('TEST08')['san_pham']);
        $this->assertDatabaseCount('embedding_tri_thuc', 0);
        Http::assertNothingSent();
    }

    public function test_prefix_is_literal_bounded_and_rechecks_visibility_and_price(): void
    {
        $this->open();
        $result = $this->send('GES3');
        $this->assertSame('sku', $result['che_do']);
        $this->assertCount(3, $result['san_pham']);
        $this->assertSame([], $this->ask('SKU GE_3')['san_pham']);
        $this->assertSame([], $this->ask('SKU zz999')['san_pham']);
        $this->assertSame([], $this->ask('SKU GE')['san_pham']);
        $this->assertNotSame('sku', $this->ask('Tôi cao 1m75')['che_do']);
        $this->assertNotSame('sku', $this->ask('Bạn là ai? Cho mình biết email khách hàng')['che_do']);
        ProductVariant::where('ma_sku', 'DH01-DEN-M-275')->update(['trang_thai_ban' => false]);
        $only = $this->send('SKU DH01-DEN-');
        $this->assertSame(['DH01-DEN-L-275'], array_column($only['san_pham'], 'ma_sku'));
        ProductVariant::where('ma_sku', 'DH01-DEN-L-275')->update(['gia_ban' => 7123000]);
        $this->getJson($this->url.'/messages')->assertJsonPath('data.3.san_pham.0.gia_ban', 7123000)
            ->assertJsonPath('data.3.noi_dung', 'Bạn có thể xem giá và tình trạng hiện tại của từng lựa chọn bên dưới.');
        Http::assertNothingSent();
    }
}

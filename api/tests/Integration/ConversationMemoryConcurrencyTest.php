<?php

namespace Tests\Integration;

use App\Models\PhienChat;
use App\Models\User;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\Support\CartDatabaseTestCase;

final class ConversationMemoryConcurrencyTest extends CartDatabaseTestCase
{
    public function test_mysql_serializes_distinct_turns_and_deduplicates_concurrent_retries(): void
    {
        $user = User::factory()->create()->refresh();
        $chat = PhienChat::create(['ma_nguoi_dung' => $user->getKey()]);
        try {
            $first = $this->sendPair($user, $chat, [(string) Str::uuid(), (string) Str::uuid()], 0);
            $this->assertContains('PHIEN_BAN_NGU_CANH_CU', $first);
            $this->assertContains((string) $chat->messages()->where('nguoi_gui', 'bot')->sole()->getKey(), $first);
            $this->assertSame(2, $chat->messages()->count());
            $this->assertSame(0, $chat->fresh()->phien_ban_bo_loc);
            $this->assertSame(1, $chat->fresh()->phien_ban_ngu_canh);

            $same = (string) Str::uuid();
            [$left, $right] = $this->sendPair($user, $chat, [$same, $same], 1);
            $this->assertSame($left, $right);
            $this->assertSame((string) $chat->messages()->where('ma_yeu_cau', $same)->where('nguoi_gui', 'bot')->sole()->getKey(), $right);
            $this->assertSame(4, $chat->messages()->count());
            $this->assertSame(1, $chat->fresh()->phien_ban_bo_loc);
            $this->assertSame(2, $chat->fresh()->phien_ban_ngu_canh);
            $this->assertSame(10000000, $chat->fresh()->bo_loc['gia_den']);
        } finally {
            $chat->messages()->delete();
            $chat->delete();
            $user->delete();
        }
    }

    private function sendPair(User $user, PhienChat $chat, array $requests, int $version): array
    {
        $group = bin2hex(random_bytes(16));
        $workers = $results = [];
        try {
            foreach ($requests as $index => $uuid) {
                $worker = new Process([PHP_BINARY, base_path('tests/Support/memory-worker.php'), $group, (string) $index,
                    (string) $user->getKey(), (string) $chat->getKey(), $uuid, (string) $version], timeout: 20);
                $worker->start();
                $workers[] = $worker;
            }
            foreach ($workers as $worker) {
                $this->assertSame(0, $worker->wait(), $worker->getErrorOutput().$worker->getOutput());
                $results[] = trim($worker->getOutput());
            }
        } finally {
            foreach ($workers as $worker) {
                $worker->stop(1);
            }
            foreach (glob(sys_get_temp_dir().'/memory-'.$group.'-*') as $file) {
                unlink($file);
            }
        }

        return $results;
    }
}

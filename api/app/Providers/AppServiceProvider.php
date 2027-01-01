<?php

namespace App\Providers;

use App\Contracts\EmbeddingProvider;
use App\Contracts\MailEventSender;
use App\Models\DiaChiNguoiDung;
use App\Models\User;
use App\Policies\DiaChiNguoiDungPolicy;
use App\Services\Rag\EmbeddingException;
use App\Services\Rag\EmbeddingService;
use App\Services\Rag\GeminiEmbeddingService;
use App\Services\SmtpMailEventSender;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Laravel\Sanctum\PersonalAccessToken;
use Laravel\Sanctum\Sanctum;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MailEventSender::class, SmtpMailEventSender::class);
        $this->app->bind(EmbeddingProvider::class, fn () => match (config('rag.embed_provider')) {
            'gemini' => new GeminiEmbeddingService,
            'openai' => new EmbeddingService,
            default => throw new EmbeddingException('RAG_EMBED_PROVIDER không được hỗ trợ.'),
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Sanctum dùng isPast(), nên cần từ chối cả thời điểm đúng bằng expires_at.
        Sanctum::authenticateAccessTokensUsing(static fn (PersonalAccessToken $token, bool $valid): bool => $valid
            && ($token->expires_at === null || $token->expires_at->isFuture()));

        Gate::policy(DiaChiNguoiDung::class, DiaChiNguoiDungPolicy::class);
        Gate::define('review-knowledge', fn (User $user) => $user->vai_tro === 'admin'
            && $user->trang_thai_hoat_dong && $user->tokenCan('knowledge:review'));

        RateLimiter::for('chat-messages', function (Request $request): array {
            $actor = $request->user()?->getKey() ?? $request->session()->getId();

            return [
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perMinute(10)->by('session:'.$actor.':'.$request->route('id')),
            ];
        });
    }
}

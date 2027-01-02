<?php

$backendUrl = rtrim((string) env('APP_URL', 'http://localhost:8080'), '/');

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI', $backendUrl.'/oauth/google/callback'),
    ],

    'facebook' => [
        'client_id' => env('FACEBOOK_CLIENT_ID'),
        'client_secret' => env('FACEBOOK_CLIENT_SECRET'),
        'redirect' => env('FACEBOOK_REDIRECT_URI', $backendUrl.'/oauth/facebook/callback'),
    ],

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    // DQ · Stripe Checkout. Khóa chỉ đặt trong .env, không commit, không ghi log.
    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        // Trang FE nhận khách quay về sau Checkout. URL quay về không tự đổi trạng thái đơn.
        'frontend_url' => env('FRONTEND_URL', 'http://localhost:5173'),
        'webhook_tolerance' => (int) env('STRIPE_WEBHOOK_TOLERANCE', 300),
        // Stripe yêu cầu expires_at từ 30 phút đến 24 giờ sau lúc tạo phiên.
        'phien_toi_thieu_phut' => 30,
        'phien_toi_da_phut' => 24 * 60 - 5,
        // Dự phòng lệch đồng hồ giữa máy chủ và Stripe.
        'lech_dong_ho_giay' => (int) env('STRIPE_CLOCK_SKEW_SECONDS', 120),
        'so_lan_xu_ly_toi_da' => (int) env('STRIPE_MAX_EVENT_ATTEMPTS', 5),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

];

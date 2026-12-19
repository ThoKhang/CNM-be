<?php

// Chạy một lần từ bản sao mới. Không in mật khẩu và không thay khóa khi chạy lại.
$root = dirname(__DIR__);
$path = $root.'/.env';
$template = file_get_contents($root.'/.env.example');
if ($template === false) {
    exit(1);
}

if (file_exists($path)) {
    echo "Đã có .env, giữ nguyên cấu hình.\n";
    exit(0);
}

foreach ([
    'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
    'DB_PASSWORD' => bin2hex(random_bytes(24)),
    'MYSQL_ROOT_PASSWORD' => bin2hex(random_bytes(24)),
] as $key => $value) {
    $template = preg_replace('/^'.$key.'=(?=\r?$)/m', $key.'='.$value, $template, -1, $count);
    if ($count !== 1) {
        fwrite(STDERR, "Kiểm tra trường $key trong .env.example.\n");
        exit(1);
    }
}

umask(0077);
$file = fopen($path, 'xb');
if (!$file || fwrite($file, $template) !== strlen($template)) {
    exit(1);
}
fclose($file);
echo "Đã tạo .env cho Docker Compose.\n";

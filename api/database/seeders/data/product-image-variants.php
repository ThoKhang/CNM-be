<?php

// Chỉ tách các mẫu nhiều màu. Số là cột img trong images.csv, ảnh đầu là bìa SKU.
// Ảnh số 1 vẫn là bìa chung cho danh sách. Mẫu một màu dùng nguyên bộ ảnh chung.
return [
    'cannondale-quick-3' => [
        'Đỏ' => [1, 4, 5, 6, 7, 8],
        'Trắng' => [2],
        'Xanh lá' => [3],
    ],
    'giant-defy-advanced-2' => [
        'Đen' => [1, 2],
        'Đỏ' => [3],
    ],
    'giant-fathom-2' => [
        'Đỏ đất' => [1, 3],
        'Xanh đậm' => [2],
    ],
    'giant-stance' => [
        'Đen' => [1, 2, 4, 5, 6, 7, 8],
        'Be' => [3],
    ],
    'giant-talon-2' => [
        'Vàng cát' => [1, 3],
        'Đen' => [2, 4, 5, 6],
    ],
    'giant-tcr-advanced-2-kom' => [
        'Xanh ngọc' => [1],
        'Đen phối xanh dương' => [2, 3, 4, 5],
        'Xám đậm' => [7, 6], // Chỉ có ảnh cận, ảnh 7 thấy rõ khung và ghi đông hơn.
    ],
    'specialized-allez-sport' => [
        'Xanh cổ vịt' => [1],
        'Xám bạc' => [2],
        'Xanh nhạt' => [3],
    ],
    'specialized-rockhopper-sport-29' => [
        'Hồng phối kem' => [1, 3, 4],
        'Đỏ' => [2],
    ],
    'trek-marlin-5-gen-3' => [
        'Xanh đậm' => [1, 3, 4, 5],
        'Đỏ' => [2, 6, 7, 8, 9],
    ],
];

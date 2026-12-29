<?php

namespace App\Services\Rag;

use Carbon\CarbonInterface;

/**
 * Đối chiếu theo đúng phiên bản bài kỹ thuật, độc lập với ID và số lần nhập trên từng máy.
 * Hạn nội bộ theo UTC, không phải chứng nhận của hãng. Không gọi mạng lúc truy hồi.
 */
final class GuideEvidence
{
    private const REVIEWED = '2026-12-29';

    private const EXPIRES = '2027-03-29';

    private const ARTICLES = [
        'hd-phanh-dia' => [
            'ec5d4e389dc900b9347b38959d8b771ecad023cdc966cec63e436e2cc6ea3a0f',
            ['brake', 'brakesafety'], 'phan_biet',
            'So sánh cơ cấu truyền lực. Tay phanh hụt hoặc rò dầu cần kiểm tra trực tiếp.',
        ],
        'hd-shimano-sram' => [
            '237d01aa0202078a54dc059059d8d7c890b1afd1b97302eaccf9a0e2889b394f',
            ['shimano', 'eagle'], 'doi_chieu',
            'Cần mã linh kiện và bảng tương thích đúng thế hệ. Số cấp không xác nhận lắp chung.',
        ],
        'hd-sang-so' => [
            '4c525b7b86be1e48eb092b4a9b9d35726f554cc20ba79ebf722eb99e4dec89b3',
            ['shift', 'gear'], 'su_dung',
            'Chỉ áp dụng cho đề ngoài hoạt động bình thường. Xích trượt liên tục cần dừng xe.',
        ],
        'hd-lop-rong' => [
            'f7e47b23b24ab2db452ccebda9c972606307ce54f2c41f8fbe7bab727d6053dd',
            ['dims', 'tires'], 'doi_chieu',
            'Phải kiểm tra cả vành, khung, phuộc và khoảng hở. Không kết luận vừa một mẫu xe cụ thể.',
        ],
        'hd-ap-suat' => [
            '892d5a9a269085ee5987101947d3a1966041170662d4b28a3407c8007f736175',
            ['pressure', 'rimlimit'], 'doi_chieu',
            'Không đưa ra mức bơm cụ thể. Cần giới hạn của cả lốp và vành, tải và điều kiện sử dụng.',
        ],
        'hd-truoc-khi-di' => [
            '693dfe8b732be07c173aa61e04bb675f7b67ec202ecc1f90d3fa40884aec4ff6',
            ['preride', 'abc'], 'kiem_tra',
            'Kiểm tra trước khi đi không thay thế sửa chữa. Dừng nếu bánh lỏng hoặc phanh yếu.',
        ],
        'hd-rua-xe' => [
            'e51dd2fa2ecb5077658bc53cc465d9ec9f59d48e621f5d95e53068fd727e25ca',
            ['wash', 'abc'], 'bao_duong',
            'Vệ sinh bên ngoài bằng áp lực thấp. Tránh đưa nước vào ổ bi và dầu lên bề mặt phanh.',
        ],
        'hd-ve-sinh-xich' => [
            '4eddc4322492a2d2648b4d5a2c6c8e333cb462fad9eee87d447410e3c6689fb3',
            ['chain', 'wash'], 'bao_duong',
            'Làm sạch khi xe đứng vững. Tránh điểm kẹp và không dùng khăn dính dầu cho phanh.',
        ],
        'hd-tra-dau' => [
            '0f01cb8a1c2d459c7f53897587f5d723045edb7378c2e443a8842f58f18de8c5',
            ['chain', 'wash'], 'bao_duong',
            'Dùng loại thích hợp theo hướng dẫn của sản phẩm. Không bôi lên bề mặt phanh.',
        ],
        'hd-phanh-yeu' => [
            '8489c86ee6df153f22e39d8ca6e057cff6c23a844d7df1acc54a639bdf09a929',
            ['brakesafety', 'preride'], 'dung_xe',
            'Dừng sử dụng và nhờ kiểm tra. Không chỉ cách chỉnh, xả dầu hay cho phép đạp tiếp.',
        ],
        'hd-phanh-dinh-dau' => [
            'cbe031c73fb4e84263edfae51052a2a25cb1d24d135fd34d964469efed28494e',
            ['brakesafety', 'brake'], 'dung_xe',
            'Ngừng dùng xe và chuyển kỹ thuật viên. Không kết luận an toàn sau khi lau.',
        ],
        'hd-carbon-va-cham' => [
            'e5f9f21d47d22df99bffa8eb20aaedd80094eb12c37f288a30a7da5293a1f701',
            ['carbon', 'manual'], 'dung_xe',
            'Sau va đập mạnh hoặc nghi hỏng, cần kiểm tra chuyên môn kể cả khi bên ngoài còn nguyên.',
        ],
        'hd-luu-kho' => [
            '6812d47feb6003f58585eb07245442eba9649f94741215967331439285dcfb78',
            ['storage', 'store', 'abc'], 'bao_quan',
            'Chọn cách đỡ theo xe và kiểm tra trước khi dùng lại. Không suy ra cách treo cho mọi khung.',
        ],
        'hd-luc-siet' => [
            '05dc011e093cb005618f1cb6c52cd7c5ffe579ccb7dd80d208f024cd0cb551d3',
            ['torque', 'abc'], 'doi_chieu',
            'Không cho trị số siết. Nếu bộ phận lỏng phải dừng dùng và kiểm tra đúng tài liệu linh kiện.',
        ],
        'hd-mu-bao-hiem' => [
            '354d6f39564717237d929f02e0d9415cad8e9f20fc7e0e338cf142e1b36f3193',
            ['helmet', 'helmetfit'], 'kiem_tra',
            'Thử mũ theo đúng bảng cỡ của mẫu. Không chọn cỡ cụ thể từ một số đo chung.',
        ],
        'hd-den-xe' => [
            'a69f3b761ea3bb58b147cc14374431cbd65c7bc554247e7b8c9bdaf605723adf',
            ['visibility', 'lights'], 'kiem_tra',
            'Kiểm tra tầm nhìn và khả năng được nhận biết. Không tư vấn quy định giao thông tại địa phương.',
        ],
    ];

    public static function permits(string $code, string $digest, CarbonInterface $at): bool
    {
        if (! isset(self::ARTICLES[$code])) {
            return true;
        }
        $day = $at->toImmutable()->utc()->toDateString();

        return $day >= self::REVIEWED && $day < self::EXPIRES
            && hash_equals(self::ARTICLES[$code][0], $digest);
    }

    public static function details(string $code, string $digest): ?array
    {
        if (! isset(self::ARTICLES[$code]) || ! self::permits($code, $digest, now('UTC'))) {
            return null;
        }
        [, $references, $scope, $limit] = self::ARTICLES[$code];

        return [
            'ngay_doi_chieu' => self::REVIEWED,
            'het_hieu_luc' => self::EXPIRES.'T00:00:00Z',
            'pham_vi' => $scope,
            'gioi_han' => $limit,
            'tai_lieu' => GuideReferences::resolve($references),
        ];
    }
}

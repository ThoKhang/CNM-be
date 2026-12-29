<?php

namespace App\Services\Rag;

use InvalidArgumentException;

/** Chỉ lưu liên kết đã chọn khi biên soạn. Không đọc URL từ văn bản, không gọi mạng khi tra cứu. */
final class GuideReferences
{
    private const LINKS = [
        'brakesafety' => 'https://si.shimano.com/en/pdfs/dm/GN0001/DM-GN0001-26-ENG.pdf#page=78',
        'eagle' => 'https://support.sram.com/hc/en-us/articles/5928600310555-Can-I-use-non-SRAM-cassettes-with-my-SRAM-Eagle-drivetrain',
        'shift' => 'https://www.trekbikes.com/us/en_US/how-to-shift-gears/',
        'rimlimit' => 'https://www.schwalbe.com/en/tubeless-racing-bike-requirement/',
        'preride' => 'https://media.trekbikes.com/image/upload/TK_Bicycle_OwnersManual_EN-GB_Rev4_Oct2021_WEB.pdf#page=10',
        'wash' => 'https://media.trekbikes.com/image/upload/v1737489176/EL_OwnersManual_EN-GB_Rev5_Jan2025_WEB.pdf#page=50',
        'storage' => 'https://media.trekbikes.com/image/upload/v1736174277/EL_OwnersManual_EN-US_Rev5_Jan2025_WEB.pdf#page=44',
        'torque' => 'https://www.trekbikes.com/hr/en_HR/owners-manual/torque/',
        'helmetfit' => 'https://www.trekbikes.com/us/en_US/bike-helmet-fit/',
        'visibility' => 'https://media.trekbikes.com/image/upload/v1696456766/EL_OwnersManual_EN-US_Oct2023_WEB.pdf#page=27',
        'abc' => 'https://www.rei.com/learn/expert-advice/bike-maintenance.html',
        'bike' => 'https://www.rei.com/learn/expert-advice/bicycle.html',
        'brake' => 'https://www.rei.com/learn/expert-advice/rim-vs-disc-brakes.html',
        'carbon' => 'https://www.trekbikes.com/us/en_US/carbon_care/',
        'chain' => 'https://bike.shimano.com/en-NA/stories/article/a-clean-chain.html',
        'dims' => 'https://www.schwalbe.com/en/technology-faq/tire-dimensions/',
        'fit' => 'https://www.rei.com/learn/expert-advice/bike-fit.html',
        'gear' => 'https://www.rei.com/learn/expert-advice/bike-gears-and-shifting.html',
        'gravel' => 'https://www.rei.com/learn/expert-advice/road-bikes-vs-gravel-bikes.html',
        'helmet' => 'https://www.rei.com/learn/expert-advice/bicycle-helmet.html',
        'hybrid' => 'https://www.rei.com/learn/expert-advice/hybrid-bikes--how-to-choose.html',
        'lights' => 'https://www.rei.com/learn/expert-advice/bike-lights.html',
        'manual' => 'https://media.trekbikes.com/image/upload/v1777060271/TrekBicycleOwnersManual_EN-US_Rev6_Apr2026.pdf',
        'mtb' => 'https://www.rei.com/learn/expert-advice/mountain-bike.html',
        'pressure' => 'https://www.schwalbe.com/en/technology-faq/tire-pressure/',
        'pump' => 'https://www.rei.com/learn/expert-advice/bike-pumps.html',
        'road' => 'https://www.rei.com/learn/expert-advice/how-to-choose-road-bikes.html',
        'shimano' => 'https://productinfo.shimano.com/en/compatibility',
        'sram' => 'https://www.sram.com/en/learn/apex-axs-d1-welcome-guide/dial-in-your-drivetrain',
        'store' => 'https://www.rei.com/learn/expert-advice/bike-storage.html',
        'tires' => 'https://www.schwalbe.com/en/technology-faq/tire-sizes/',
        'tiretable' => 'https://www.schwalbe.com/media/32/85/58/1694006374/Schwalbe-TechInfo-2015_GB.pdf#page=5',
        'tour' => 'https://www.rei.com/learn/expert-advice/how-to-choose-a-bike-for-bike-touring.html',
        'wheels' => 'https://www.rei.com/learn/expert-advice/mountain-bike-wheel-size.html',
    ];

    public static function resolve(mixed $ids): array
    {
        if (! is_array($ids) || ! array_is_list($ids) || ! $ids || count($ids) > 4) {
            throw new InvalidArgumentException('Mỗi bài có dẫn nguồn cần từ một đến bốn mã tài liệu.');
        }

        $links = [];
        foreach ($ids as $id) {
            if (! is_string($id) || ! isset(self::LINKS[$id]) || isset($links[$id])) {
                throw new InvalidArgumentException('Mã tài liệu hướng dẫn chưa được đăng ký hoặc bị trùng.');
            }
            $links[$id] = self::LINKS[$id];
        }

        return array_values($links);
    }
}

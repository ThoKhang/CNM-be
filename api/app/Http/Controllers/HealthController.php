<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use PDOException;

class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            // Kiểm tra cả hai tệp SQL mà không đọc dữ liệu khách hàng.
            DB::select('SELECT 1 FROM nguoi_dung, san_pham, doan_tri_thuc LIMIT 0');
        } catch (PDOException $exception) {
            report($exception);

            return response()->json(['status' => 'unavailable'], 503);
        }

        return response()->json(['status' => 'ok']);
    }
}

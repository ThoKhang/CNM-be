<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AdminProductError
{
    public static function format(Response $response, Throwable $exception, Request $request): Response
    {
        if (! $request->is('api/v1/admin/products', 'api/v1/admin/products/*')) {
            return $response;
        }

        $variant = $request->routeIs('admin.products.variants.*');
        $status = $response->getStatusCode();
        [$code, $message] = match ($status) {
            401 => ['CHUA_DANG_NHAP', 'Vui lòng đăng nhập.'],
            403 => ['KHONG_CO_QUYEN', 'Bạn không có quyền thực hiện thao tác này.'],
            404 => ['KHONG_TIM_THAY', $variant ? 'Không tìm thấy sản phẩm hoặc biến thể.' : 'Không tìm thấy sản phẩm.'],
            409 => [$variant ? 'BIEN_THE_DANG_SU_DUNG' : 'SAN_PHAM_DANG_SU_DUNG', $exception->getMessage()],
            422 => ['DU_LIEU_KHONG_HOP_LE', $variant ? 'Dữ liệu biến thể không hợp lệ.' : 'Dữ liệu sản phẩm không hợp lệ.'],
            default => ['LOI_YEU_CAU', 'Không thể xử lý yêu cầu sản phẩm.'],
        };

        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => $exception instanceof ValidationException ? $exception->errors() : (object) [],
            'request_id' => (string) Str::uuid(),
        ], $status);
    }
}

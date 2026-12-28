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
        $image = $request->routeIs('admin.products.images.*');
        $status = $response->getStatusCode();
        [$code, $message] = match ($status) {
            401 => ['CHUA_DANG_NHAP', 'Vui lòng đăng nhập.'],
            403 => ['KHONG_CO_QUYEN', 'Bạn không có quyền thực hiện thao tác này.'],
            404 => ['KHONG_TIM_THAY', match (true) {
                $image => 'Không tìm thấy sản phẩm hoặc hình ảnh.',
                $variant => 'Không tìm thấy sản phẩm hoặc biến thể.',
                default => 'Không tìm thấy sản phẩm.',
            }],
            409 => $image
                ? ['XUNG_DOT_ANH_CHINH', 'Ảnh chính đã thay đổi. Vui lòng tải lại danh sách.']
                : [$variant ? 'BIEN_THE_DANG_SU_DUNG' : 'SAN_PHAM_DANG_SU_DUNG', $exception->getMessage()],
            413 => ['YEU_CAU_QUA_LON', 'Dung lượng yêu cầu vượt giới hạn cho phép.'],
            422 => ['DU_LIEU_KHONG_HOP_LE', match (true) {
                $request->routeIs('admin.products.images.store') => 'Dữ liệu tải ảnh không hợp lệ.',
                $request->routeIs('admin.products.images.update') => 'Dữ liệu cập nhật ảnh không hợp lệ.',
                $request->routeIs('admin.products.images.destroy') => 'Yêu cầu xóa ảnh không hợp lệ.',
                $image => 'Tham số lọc hình ảnh không hợp lệ.',
                $variant => 'Dữ liệu biến thể không hợp lệ.',
                default => 'Dữ liệu sản phẩm không hợp lệ.',
            }],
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

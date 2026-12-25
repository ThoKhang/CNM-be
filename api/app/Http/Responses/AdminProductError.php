<?php

namespace App\Http\Responses;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class AdminProductError
{
    public static function render(Throwable $error, Request $request): ?JsonResponse
    {
        if (! $request->routeIs('admin.products.index', 'admin.products.show', 'admin.products.store', 'admin.products.update', 'admin.products.destroy')) {
            return null;
        }

        $status = $error instanceof HttpExceptionInterface ? $error->getStatusCode() : 500;
        $mysql = $error instanceof QueryException ? (int) ($error->errorInfo[1] ?? 0) : 0;
        [$status, $code, $message] = match (true) {
            $error instanceof AuthenticationException => [401, 'CHUA_DANG_NHAP', 'Vui lòng đăng nhập.'],
            $status === 403 => [403, 'KHONG_CO_QUYEN', 'Yêu cầu tài khoản quản trị đang hoạt động.'],
            $status === 404 => [404, 'KHONG_TIM_THAY', 'Không tìm thấy sản phẩm.'],
            $status === 419 => [419, 'HET_PHIEN', 'Phiên đã hết hạn.'],
            $error instanceof ValidationException => [422, 'DU_LIEU_KHONG_HOP_LE', 'Dữ liệu sản phẩm không hợp lệ.'],
            $status === 409 || $mysql === 1451 => [409, 'SAN_PHAM_DANG_SU_DUNG', 'Sản phẩm có dữ liệu liên quan. Hãy chuyển sang ngừng bán.'],
            $mysql === 1452 => [409, 'PHAN_LOAI_DA_DOI', 'Danh mục hoặc thương hiệu không còn tồn tại.'],
            $mysql === 1062 => [409, 'TRUNG_DUONG_DAN', 'Đường dẫn sản phẩm đã được sử dụng.'],
            in_array($mysql, [1205, 1213], true) => [409, 'XUNG_DOT_CAP_NHAT', 'Sản phẩm đang được cập nhật. Vui lòng thử lại.'],
            default => [$status, 'LOI_SAN_PHAM', 'Không thể xử lý yêu cầu sản phẩm.'],
        };

        return response()->json([
            'message' => $message,
            'code' => $code,
            'errors' => $error instanceof ValidationException ? $error->errors() : (object) [],
            'request_id' => (string) Str::uuid(),
        ], $status);
    }
}

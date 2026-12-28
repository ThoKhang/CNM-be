<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AdminDashboard;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

class DashboardController extends Controller
{
    public function __invoke(Request $request, AdminDashboard $dashboard): JsonResponse
    {
        $dates = $request->validate([
            'tu_ngay' => ['required_with:den_ngay', 'date_format:Y-m-d'],
            'den_ngay' => ['required_with:tu_ngay', 'date_format:Y-m-d', 'after_or_equal:tu_ngay'],
        ]);

        $zone = AdminDashboard::TIME_ZONE;
        $end = isset($dates['den_ngay']) ? Carbon::parse($dates['den_ngay'], $zone) : Carbon::today($zone);
        $start = isset($dates['tu_ngay']) ? Carbon::parse($dates['tu_ngay'], $zone) : $end->copy()->subDays(6);
        if ($start->diffInDays($end) >= 366) {
            throw ValidationException::withMessages(['den_ngay' => 'Khoảng thống kê tối đa 366 ngày.']);
        }

        return response()->json(['data' => $dashboard->summarize($start, $end)]);
    }
}

<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Review;
use App\Models\User;
use App\Services\SalesReport;

class DashboardController extends Controller
{
    public function index(SalesReport $report)
    {
        $today = now()->startOfDay();
        $todaySales = $report->totalBetween($today, now());
        $yesterdaySales = $report->totalBetween($today->copy()->subDay(), now()->subDay());

        return view('admin.dashboard', [
            'stats' => [
                'orders_today' => $report->countBetween($today, now()),
                'tables' => DiningTable::count(),
                'staff' => User::count(),
                'menu_items' => MenuItem::count(),
            ],
            'todaySales' => $todaySales,
            'growth' => SalesReport::growth($todaySales, $yesterdaySales),
            'daily' => $report->daily(7),
            'liveOrders' => Order::with('diningTable')->whereIn('status', ['received', 'preparing', 'ready'])->latest()->take(8)->get(),
            'lowStock' => MenuItem::whereNotNull('stock')->orderBy('stock')->take(5)->get()->filter->isLowStock(),
            'unavailable' => MenuItem::where('is_available', false)->count(),
            'avgRating' => round((float) Review::avg('rating'), 1),
            'topItems' => $report->topItems(now()->subDays(7), now()),
        ]);
    }
}

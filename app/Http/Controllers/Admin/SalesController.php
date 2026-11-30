<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\SalesReport;
use App\Services\WhatsAppNotifier;
use Illuminate\Http\Request;

class SalesController extends Controller
{
    public function index(Request $request, SalesReport $report)
    {
        $days = in_array((int) $request->days, [7, 14, 30, 90], true) ? (int) $request->days : 30;

        $from = now()->subDays($days - 1)->startOfDay();
        $prevFrom = $from->copy()->subDays($days);
        $prevTo = $from->copy()->subSecond();

        $current = $report->totalBetween($from, now());
        $previous = $report->totalBetween($prevFrom, $prevTo);
        $orders = $report->countBetween($from, now());

        $byMethod = Order::where('payment_status', 'paid')
            ->where('created_at', '>=', $from)
            ->selectRaw('payment_method, SUM(total) as total, COUNT(*) as c')
            ->groupBy('payment_method')
            ->get();

        return view('admin.sales', [
            'days' => $days,
            'total' => $current,
            'previous' => $previous,
            'growth' => SalesReport::growth($current, $previous),
            'orders' => $orders,
            'avgOrder' => $orders ? $current / $orders : 0,
            'daily' => $report->daily($days),
            'topItems' => $report->topItems($from, now(), 10),
            'byMethod' => $byMethod,
            'todayText' => $report->dailySummaryText(now()),
        ]);
    }

    public function sendReport(SalesReport $report, WhatsAppNotifier $whatsapp)
    {
        $whatsapp->send($report->dailySummaryText(now()));

        return back()->with('success', 'Daily report sent (see storage/logs/whatsapp.log until WhatsApp API is connected).');
    }
}

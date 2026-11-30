<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class SalesReport
{
    /** Orders that count as sales (not cancelled). */
    private function sales()
    {
        return Order::query()->where('status', '!=', 'cancelled');
    }

    public function totalBetween(Carbon $from, Carbon $to): float
    {
        return (float) $this->sales()->whereBetween('created_at', [$from, $to])->sum('total');
    }

    public function countBetween(Carbon $from, Carbon $to): int
    {
        return $this->sales()->whereBetween('created_at', [$from, $to])->count();
    }

    public static function growth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }

        return round(($current - $previous) / $previous * 100, 1);
    }

    /** Daily totals for the last $days days, oldest first. */
    public function daily(int $days = 14): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = $this->sales()
            ->where('created_at', '>=', $from)
            ->get(['created_at', 'total'])
            ->groupBy(fn ($o) => $o->created_at->toDateString())
            ->map(fn ($g) => ['total' => (float) $g->sum('total'), 'orders' => $g->count()]);

        $out = [];
        foreach (CarbonPeriod::create($from, now()->startOfDay()) as $day) {
            $key = $day->toDateString();
            $out[] = [
                'date' => $key,
                'label' => $day->format('d M'),
                'total' => $rows[$key]['total'] ?? 0,
                'orders' => $rows[$key]['orders'] ?? 0,
            ];
        }

        return $out;
    }

    public function topItems(Carbon $from, Carbon $to, int $limit = 5)
    {
        return OrderItem::query()
            ->whereHas('order', fn ($q) => $q->where('status', '!=', 'cancelled')->whereBetween('created_at', [$from, $to]))
            ->selectRaw('name, SUM(quantity) as qty, SUM(line_total) as revenue')
            ->groupBy('name')
            ->orderByDesc('qty')
            ->limit($limit)
            ->get();
    }

    /** Text for the automatic daily WhatsApp report. */
    public function dailySummaryText(Carbon $day): string
    {
        $from = $day->copy()->startOfDay();
        $to = $day->copy()->endOfDay();
        $total = $this->totalBetween($from, $to);
        $prev = $this->totalBetween($from->copy()->subDay(), $to->copy()->subDay());
        $growth = self::growth($total, $prev);
        $top = $this->topItems($from, $to, 3)->map(fn ($i) => "• {$i->name} × {$i->qty}")->implode("\n");

        return implode("\n", array_filter([
            "Daily Sales Report – {$day->format('d M Y')}",
            'Orders: '.$this->countBetween($from, $to),
            'Sales: '.\App\Models\Setting::money($total),
            $growth !== null ? 'vs yesterday: '.($growth >= 0 ? '+' : '').$growth.'%' : null,
            $top ? "Top items:\n".$top : null,
        ]));
    }
}

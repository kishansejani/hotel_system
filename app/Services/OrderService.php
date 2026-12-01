<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(private WhatsAppNotifier $whatsapp) {}

    /**
     * @param  array<int, array{id:int, qty:int, notes?:string|null}>  $lines
     */
    public function place(DiningTable $table, array $lines, ?string $notes = null): Order
    {
        $lowStock = []; // items that just crossed the low-stock threshold

        $order = DB::transaction(function () use ($table, $lines, $notes, &$lowStock) {
            $ids = collect($lines)->pluck('id')->unique();
            $items = MenuItem::whereIn('id', $ids)->lockForUpdate()->get()->keyBy('id');

            $subtotal = 0;
            $rows = [];
            foreach ($lines as $line) {
                $item = $items->get($line['id']);
                $qty = max(1, (int) $line['qty']);

                if (! $item || ! $item->isOrderable()) {
                    throw ValidationException::withMessages([
                        'items' => ($item?->name ?? 'An item').' is not available right now.',
                    ]);
                }
                if ($item->stock !== null && $item->stock < $qty) {
                    throw ValidationException::withMessages([
                        'items' => "Only {$item->stock} portion(s) of {$item->name} left.",
                    ]);
                }

                $lineTotal = round((float) $item->price * $qty, 2);
                $subtotal += $lineTotal;
                $rows[] = [
                    'menu_item_id' => $item->id,
                    'name' => $item->name,
                    'price' => $item->price,
                    'quantity' => $qty,
                    'line_total' => $lineTotal,
                    'notes' => $line['notes'] ?? null,
                ];

                if ($item->stock !== null) {
                    $wasLow = $item->isLowStock();
                    $item->decrement('stock', $qty);
                    if (! $wasLow && $item->isLowStock()) {
                        $lowStock[$item->id] = $item;
                    }
                    if ($item->stock <= 0) {
                        $item->update(['is_available' => false]);
                    }
                }
            }

            $taxPercent = (float) Setting::get('tax_percent');
            $tax = round($subtotal * $taxPercent / 100, 2);

            $order = Order::create([
                'order_number' => Order::nextNumber(),
                'dining_table_id' => $table->id,
                'status' => 'received',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'notes' => $notes,
            ]);
            $order->items()->createMany($rows);

            return $order;
        });

        $order->load('items', 'diningTable');
        $this->whatsapp->newOrder($order);

        foreach ($lowStock as $item) {
            $this->whatsapp->lowStock($item);
        }

        return $order;
    }

    /** Bill for everything the table has ordered since the last payment. */
    public function billFor(DiningTable $table): array
    {
        $orders = $table->openOrders()->with('items')->orderBy('created_at')->get();

        return $this->summarizeOrders($orders);
    }

    /** Bill summary for a specific Payment record. */
    public function billForPayment(\App\Models\Payment $payment): array
    {
        $orders = Order::whereIn('id', $payment->order_ids ?? [])
            ->with('items')
            ->orderBy('created_at')
            ->get();

        return $this->summarizeOrders($orders, $payment);
    }

    private function summarizeOrders(\Illuminate\Support\Collection $orders, ?\App\Models\Payment $payment = null): array
    {
        $lines = $orders->flatMap->items
            ->groupBy(fn ($i) => $i->name.'|'.$i->price)
            ->map(fn ($group) => [
                'name' => $group->first()->name,
                'price' => (float) $group->first()->price,
                'qty' => $group->sum('quantity'),
                'total' => (float) $group->sum('line_total'),
            ])->values();

        $paymentStatus = $payment?->status === 'paid'
            ? 'paid'
            : ($orders->contains('payment_status', 'requested') ? 'requested' : 'unpaid');

        return [
            'orders' => $orders,
            'lines' => $lines,
            'subtotal' => (float) $orders->sum('subtotal'),
            'tax' => (float) $orders->sum('tax'),
            'total' => (float) $orders->sum('total'),
            'tax_percent' => (float) Setting::get('tax_percent'),
            'payment_status' => $paymentStatus,
            'payment' => $payment,
        ];
    }

    public function markTablePaid(DiningTable $table, ?string $method = null): int
    {
        return $table->openOrders()->get()->each(function (Order $order) use ($method) {
            $order->update([
                'payment_status' => 'paid',
                'payment_method' => $method ?? $order->payment_method ?? 'cash',
                'paid_at' => now(),
            ]);
        })->count();
    }
}

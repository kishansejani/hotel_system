<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        NotificationController::markOrdersSeen($request->user()); // clears the sidebar badge

        $orders = Order::with(['diningTable', 'items'])
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->payment, fn ($q, $p) => $q->where('payment_status', $p))
            ->when($request->table, fn ($q, $t) => $q->where('dining_table_id', $t))
            ->when($request->date, fn ($q, $d) => $q->whereDate('created_at', $d))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'tables' => DiningTable::orderBy('code')->get(),
        ]);
    }

    /** Lightweight feed so the list refreshes live. */
    public function feed()
    {
        return response()->json([
            'latest_id' => Order::max('id'),
            'counts' => Order::whereDate('created_at', today())
                ->selectRaw('status, count(*) as c')->groupBy('status')->pluck('c', 'status'),
        ]);
    }

    public function show(Order $order)
    {
        $order->load(['diningTable', 'items']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate(['status' => ['required', Rule::in(array_keys(Order::STATUSES))]]);
        $order->setStatus($data['status']);

        return back()->with('success', "Order #{$order->order_number} → {$order->status_label}");
    }

    public function markPaid(Request $request, Order $order)
    {
        $data = $request->validate(['method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))]]);
        $order->update(['payment_status' => 'paid', 'payment_method' => $data['method'], 'paid_at' => now()]);

        return back()->with('success', "Order #{$order->order_number} marked as paid.");
    }
}

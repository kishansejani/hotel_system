<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class KitchenController extends Controller
{
    public function index()
    {
        return view('kitchen.index');
    }

    /** Polled every few seconds by the KDS screen. */
    public function feed()
    {
        $orders = Order::with(['items', 'diningTable'])
            ->whereIn('status', ['received', 'preparing', 'ready'])
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'server_time' => now()->toIso8601String(),
            'orders' => $orders->map->toLiveArray()->values(),
        ]);
    }

    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['received', 'preparing', 'ready', 'served', 'cancelled'])],
        ]);

        $order->setStatus($data['status']);

        return response()->json(['ok' => true, 'status' => $order->status]);
    }
}

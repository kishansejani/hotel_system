<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Services\OrderService;
use Illuminate\Http\Request;

class WaiterController extends Controller
{
    public function index()
    {
        return view('waiter.index');
    }

    public function feed(OrderService $orders)
    {
        $requests = ServiceRequest::with('diningTable')
            ->where('status', 'pending')
            ->oldest()
            ->get()
            ->map(function (ServiceRequest $r) use ($orders) {
                return [
                    'id' => $r->id,
                    'type' => $r->type,
                    'table' => $r->diningTable->name,
                    'table_code' => $r->diningTable->code,
                    'payment_method' => $r->payment_method ? Order::PAYMENT_METHODS[$r->payment_method] ?? $r->payment_method : null,
                    'bill_total' => $r->type === 'bill' ? $orders->billFor($r->diningTable)['total'] : null,
                    'created_at' => $r->created_at->toIso8601String(),
                ];
            });

        $ready = Order::with(['items', 'diningTable'])->where('status', 'ready')->oldest('ready_at')->get();

        $tables = DiningTable::where('is_active', true)->orderBy('code')->get()->map(function ($t) use ($orders) {
            $bill = $orders->billFor($t);

            return [
                'code' => $t->code,
                'name' => $t->name,
                'occupied' => $bill['orders']->isNotEmpty(),
                'total' => $bill['total'],
                'payment_status' => $bill['payment_status'],
            ];
        });

        return response()->json([
            'requests' => $requests,
            'ready' => $ready->map->toLiveArray()->values(),
            'tables' => $tables,
        ]);
    }

    public function completeRequest(Request $request, ServiceRequest $serviceRequest)
    {
        $serviceRequest->update([
            'status' => 'done',
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return response()->json(['ok' => true]);
    }

    public function serve(Order $order)
    {
        $order->setStatus('served');

        return response()->json(['ok' => true]);
    }

    public function markPaid(Request $request, DiningTable $table, OrderService $orders)
    {
        $method = $request->input('method');
        $count = $orders->markTablePaid($table, in_array($method, array_keys(Order::PAYMENT_METHODS), true) ? $method : null);

        $table->serviceRequests()->where('type', 'bill')->where('status', 'pending')->update([
            'status' => 'done',
            'handled_by' => $request->user()->id,
            'handled_at' => now(),
        ]);

        return response()->json(['ok' => true, 'orders' => $count]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Review;
use App\Models\ServiceRequest;
use App\Models\Setting;
use App\Services\OrderService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CustomerController extends Controller
{
    public function __construct(private OrderService $orders) {}

    private function guard(DiningTable $table): void
    {
        abort_unless($table->is_active, 404, 'This table is not active.');
    }

    private function guardOrder(DiningTable $table, Order $order): void
    {
        abort_unless($order->dining_table_id === $table->id, 404);
    }

    /** The QR code points here: open the menu directly. */
    public function scan(DiningTable $table)
    {
        $this->guard($table);

        return redirect()->route('customer.menu', $table);
    }

    public function welcome(DiningTable $table)
    {
        $this->guard($table);

        return view('customer.welcome', [
            'table' => $table,
            'activeOrders' => $table->openOrders()->where('status', '!=', 'served')->count(),
        ]);
    }

    public function menu(DiningTable $table)
    {
        $this->guard($table);

        $categories = Category::where('is_active', true)
            ->orderBy('sort_order')
            ->with('menuItems')
            ->get()
            ->filter(fn ($c) => $c->menuItems->isNotEmpty())
            ->values();

        $menu = $categories->map(fn ($c) => [
            'id' => $c->id,
            'name' => $c->name,
            'items' => $c->menuItems->map(fn ($i) => [
                'id' => $i->id,
                'name' => $i->name,
                'description' => $i->description,
                'price' => (float) $i->price,
                'image' => $i->image_url,
                'prep_time' => $i->prep_time,
                'spice_level' => $i->spice_level,
                'is_veg' => $i->is_veg,
                'available' => $i->isOrderable(),
            ])->values(),
        ]);

        $openOrders = $table->openOrders();
        $openOrdersCount = (clone $openOrders)->count();
        $openBillTotal = (float) (clone $openOrders)->sum('total');

        return view('customer.menu', compact('table', 'menu', 'openOrdersCount', 'openBillTotal'));
    }

    public function placeOrder(Request $request, DiningTable $table)
    {
        $this->guard($table);

        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.id' => ['required', 'integer', 'exists:menu_items,id'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:50'],
            'items.*.notes' => ['nullable', 'string', 'max:200'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order = $this->orders->place($table, $data['items'], $data['notes'] ?? null);

        return response()->json([
            'order_number' => $order->order_number,
            'redirect' => route('customer.order.show', [$table, $order]),
        ]);
    }

    public function orders(DiningTable $table)
    {
        $this->guard($table);
        $orders = $table->openOrders()->with('items')->latest()->get();
        $billTotal = (float) $orders->sum('total');

        return view('customer.orders', compact('table', 'orders', 'billTotal'));
    }

    public function ordersLive(DiningTable $table)
    {
        $this->guard($table);
        $orders = $table->openOrders()->with(['items', 'diningTable'])->latest()->get();

        return response()->json([
            'orders' => $orders->map->toLiveArray()->values(),
            'open_count' => $orders->count(),
            'bill_total' => (float) $orders->sum('total'),
        ]);
    }

    public function orderStatus(DiningTable $table, Order $order)
    {
        $this->guardOrder($table, $order);
        $order->load('items');

        return view('customer.order-status', compact('table', 'order'));
    }

    public function orderLive(DiningTable $table, Order $order)
    {
        $this->guardOrder($table, $order);

        return response()->json([
            'status' => $order->status,
            'status_label' => $order->status_label,
            'payment_status' => $order->payment_status,
        ]);
    }

    public function bill(DiningTable $table)
    {
        $this->guard($table);

        $lastPayment = Payment::where('dining_table_id', $table->id)
            ->where('status', 'paid')
            ->where('paid_at', '>=', now()->subHours(6))
            ->latest('paid_at')
            ->first();

        return view('customer.bill', [
            'table' => $table,
            'bill' => $this->orders->billFor($table),
            'lastPayment' => $lastPayment,
        ]);
    }

    public function receipt(DiningTable $table, Payment $payment)
    {
        $this->guard($table);
        abort_unless($payment->dining_table_id === $table->id && $payment->status === 'paid', 404);

        return view('customer.receipt', [
            'table' => $table,
            'payment' => $payment,
            'bill' => $this->orders->billForPayment($payment),
        ]);
    }

    public function billPdf(Request $request, DiningTable $table)
    {
        $this->guard($table);

        if ($request->filled('payment')) {
            $payment = Payment::where('id', $request->integer('payment'))
                ->where('dining_table_id', $table->id)
                ->where('status', 'paid')
                ->firstOrFail();

            $bill = $this->orders->billForPayment($payment);
            $filename = sprintf('Bill-%s-%d.pdf', $table->code, $payment->id);
        } else {
            $bill = $this->orders->billFor($table);
            if ($bill['lines']->isEmpty()) {
                $latestPaid = Payment::where('dining_table_id', $table->id)
                    ->where('status', 'paid')
                    ->latest('paid_at')
                    ->first();
                abort_if(! $latestPaid, 404, 'No bill found to download.');
                $bill = $this->orders->billForPayment($latestPaid);
                $filename = sprintf('Bill-%s-%d.pdf', $table->code, $latestPaid->id);
            } else {
                $filename = sprintf('Bill-%s-%s.pdf', $table->code, now()->format('Ymd-His'));
            }
        }

        $pdf = Pdf::loadView('customer.bill-pdf', [
            'table' => $table,
            'bill' => $bill,
            'restaurantName' => Setting::get('restaurant_name'),
            'restaurantTagline' => Setting::get('restaurant_tagline'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download($filename);
    }

    public function requestBill(Request $request, DiningTable $table)
    {
        $this->guard($table);
        $data = $request->validate([
            'payment_method' => ['required', Rule::in(array_keys(Order::PAYMENT_METHODS))],
        ]);

        if ($data['payment_method'] === 'online') {
            // Online payments go through Razorpay Checkout (PaymentController), not this form.
            return back()->with('error', 'Please tap "Pay Online" to pay with UPI / card.');
        }

        $open = $table->openOrders();
        if (! $open->exists()) {
            return back()->with('error', 'There is nothing on your bill yet.');
        }

        $open->update(['payment_status' => 'requested', 'payment_method' => $data['payment_method']]);

        ServiceRequest::firstOrCreate(
            ['dining_table_id' => $table->id, 'type' => 'bill', 'status' => 'pending'],
            ['payment_method' => $data['payment_method']]
        );

        $msg = $data['payment_method'] === 'cash'
            ? 'Bill requested. A waiter will come to your table to collect the payment.'
            : 'Bill requested. Please pay at the counter on your way out.';

        return redirect()->route('customer.bill', $table)->with('success', $msg);
    }

    public function requestWaiter(DiningTable $table)
    {
        $this->guard($table);

        ServiceRequest::firstOrCreate([
            'dining_table_id' => $table->id,
            'type' => 'waiter',
            'status' => 'pending',
        ]);

        return response()->json(['message' => 'A waiter is on the way to '.$table->name.'.']);
    }

    public function review(DiningTable $table)
    {
        $this->guard($table);

        return view('customer.review', [
            'table' => $table,
            'googleUrl' => Setting::get('google_review_url'),
        ]);
    }

    public function storeReview(Request $request, DiningTable $table)
    {
        $this->guard($table);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
            'customer_name' => ['nullable', 'string', 'max:80'],
        ]);

        Review::create($data + [
            'dining_table_id' => $table->id,
            'order_id' => $table->orders()->latest()->value('id'),
        ]);

        return redirect()->route('customer.review', $table)
            ->with('reviewed', (int) $data['rating']);
    }
}

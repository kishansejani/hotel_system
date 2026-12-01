<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\Payment;
use App\Models\Setting;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class PaymentController extends Controller
{
    public function __construct(private RazorpayService $razorpay) {}

    /** Step 1: create a Razorpay order and return what Checkout needs. */
    public function create(DiningTable $table)
    {
        abort_unless($table->is_active, 404);

        if (! RazorpayService::enabled()) {
            return response()->json(['message' => 'Online payment is not set up yet. Please choose Cash or Counter.'], 422);
        }

        try {
            $payment = $this->razorpay->createOrder($table);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'key' => $this->razorpay->keyId(),
            'order_id' => $payment->provider_order_id,
            'amount' => (int) round($payment->amount * 100),
            'currency' => $payment->currency,
            'name' => Setting::get('restaurant_name'),
            'description' => 'Bill · '.$table->name,
            'verify_url' => route('customer.pay.verify', $table),
        ]);
    }

    /** Step 2: called by the Checkout success handler. */
    public function verify(Request $request, DiningTable $table)
    {
        $data = $request->validate([
            'razorpay_order_id' => ['required', 'string'],
            'razorpay_payment_id' => ['required', 'string'],
            'razorpay_signature' => ['required', 'string'],
        ]);

        $payment = Payment::where('provider_order_id', $data['razorpay_order_id'])
            ->where('dining_table_id', $table->id)
            ->firstOrFail();

        if (! $this->razorpay->verifySignature($data['razorpay_order_id'], $data['razorpay_payment_id'], $data['razorpay_signature'])) {
            $payment->update(['status' => 'failed', 'error' => 'Signature mismatch']);

            return response()->json(['message' => 'Payment could not be verified. If money was deducted, please show this screen to the staff.'], 422);
        }

        $this->razorpay->markPaid($payment, $data['razorpay_payment_id']);

        return response()->json([
            'message' => 'Payment successful. Thank you!',
            'redirect' => route('customer.receipt', [$table, $payment]),
        ]);
    }

    /** Razorpay → our server. URL: /razorpay/webhook (CSRF disabled). */
    public function webhook(Request $request)
    {
        $body = $request->getContent();

        if (! $this->razorpay->verifyWebhook($body, $request->header('X-Razorpay-Signature'))) {
            Log::warning('Razorpay webhook with invalid signature');

            return response()->json(['ok' => false], 400);
        }

        $this->razorpay->handleWebhook(json_decode($body, true) ?? []);

        return response()->json(['ok' => true]);
    }
}

<?php

namespace App\Services;

use App\Models\DiningTable;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Razorpay Standard Checkout.
 *
 * Flow: createOrder() → Razorpay Checkout popup on the phone → verify() checks the
 * signature and marks the bill as paid. The webhook (handleWebhook) is a backup in case
 * the customer closes the browser before verify() runs.
 *
 * Keys go in .env: RAZORPAY_KEY_ID, RAZORPAY_KEY_SECRET, RAZORPAY_WEBHOOK_SECRET
 */
class RazorpayService
{
    private const API = 'https://api.razorpay.com/v1';

    public function __construct(private OrderService $orders, private WhatsAppNotifier $whatsapp) {}

    public static function enabled(): bool
    {
        return filled(config('services.razorpay.key_id')) && filled(config('services.razorpay.key_secret'));
    }

    public function keyId(): string
    {
        return (string) config('services.razorpay.key_id');
    }

    /** Create a Razorpay order for the table's current unpaid bill. */
    public function createOrder(DiningTable $table): Payment
    {
        $bill = $this->orders->billFor($table);

        if ($bill['orders']->isEmpty() || $bill['total'] <= 0) {
            throw new RuntimeException('There is nothing on your bill yet.');
        }

        $amount = round($bill['total'], 2);

        $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->timeout(15)
            ->post(self::API.'/orders', [
                'amount' => (int) round($amount * 100), // paise
                'currency' => 'INR',
                'receipt' => 'T'.$table->code.'-'.now()->format('ymdHis'),
                'notes' => [
                    'table' => $table->name,
                    'orders' => $bill['orders']->pluck('order_number')->implode(','),
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Could not start the payment: '.($response->json('error.description') ?? 'Razorpay error'));
        }

        return Payment::create([
            'dining_table_id' => $table->id,
            'provider_order_id' => $response->json('id'),
            'amount' => $amount,
            'currency' => 'INR',
            'status' => 'created',
            'order_ids' => $bill['orders']->pluck('id')->all(),
        ]);
    }

    /** Signature check done after the Checkout popup succeeds. */
    public function verifySignature(string $orderId, string $paymentId, string $signature): bool
    {
        $expected = hash_hmac('sha256', $orderId.'|'.$paymentId, (string) config('services.razorpay.key_secret'));

        return hash_equals($expected, $signature);
    }

    public function verifyWebhook(string $body, ?string $signature): bool
    {
        $secret = (string) config('services.razorpay.webhook_secret');

        return $secret !== '' && $signature && hash_equals(hash_hmac('sha256', $body, $secret), $signature);
    }

    /** Mark the payment and its orders as paid. Safe to call twice (verify + webhook). */
    public function markPaid(Payment $payment, string $paymentId, ?string $method = null): Payment
    {
        $justPaid = DB::transaction(function () use ($payment, $paymentId, $method) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return false;
            }

            $payment->update([
                'status' => 'paid',
                'provider_payment_id' => $paymentId,
                'method' => $method ?? $payment->method,
                'paid_at' => now(),
                'error' => null,
            ]);

            Order::whereIn('id', $payment->order_ids)
                ->where('payment_status', '!=', 'paid')
                ->update([
                    'payment_status' => 'paid',
                    'payment_method' => 'online',
                    'payment_id' => $payment->id,
                    'paid_at' => now(),
                ]);

            // Close any pending "bill" request for this table.
            $payment->diningTable->serviceRequests()
                ->where('type', 'bill')->where('status', 'pending')
                ->update(['status' => 'done', 'handled_at' => now()]);

            return true;
        });

        $payment->refresh();

        if ($justPaid) {
            $this->whatsapp->send(sprintf(
                'Online payment received · %s · %s · %s',
                $payment->diningTable->name,
                Setting::money($payment->amount),
                $paymentId
            ));
        }

        return $payment;
    }

    /** Handle Razorpay webhook events (payment.captured, order.paid, payment.failed). */
    public function handleWebhook(array $event): void
    {
        $entity = $event['payload']['payment']['entity'] ?? null;
        if (! $entity || empty($entity['order_id'])) {
            return;
        }

        $payment = Payment::where('provider_order_id', $entity['order_id'])->first();
        if (! $payment) {
            return;
        }

        match ($event['event'] ?? '') {
            'payment.captured', 'order.paid' => $this->markPaid($payment, $entity['id'], $entity['method'] ?? null),
            'payment.failed' => $payment->status !== 'paid'
                ? $payment->update(['status' => 'failed', 'error' => $entity['error_description'] ?? 'Payment failed'])
                : null,
            default => null,
        };
    }
}

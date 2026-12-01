<?php

namespace Tests\Feature;

use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RazorpayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
        config([
            'services.razorpay.key_id' => 'rzp_test_dummy',
            'services.razorpay.key_secret' => 'secret123',
            'services.razorpay.webhook_secret' => 'whsec123',
        ]);
        Http::fake(['api.razorpay.com/*' => Http::response(['id' => 'order_TEST123', 'status' => 'created'])]);
    }

    private function placeOrder(): Order
    {
        $item = MenuItem::where('name', 'Paneer Tikka')->first();
        $this->postJson('/t/05/order', ['items' => [['id' => $item->id, 'qty' => 2]]])->assertOk();

        return Order::latest('id')->first();
    }

    public function test_checkout_and_verified_payment_marks_bill_paid(): void
    {
        $order = $this->placeOrder();

        $this->get('/t/05/bill')->assertSee('Pay Online')->assertDontSee('coming soon');

        $res = $this->postJson('/t/05/pay/razorpay')->assertOk()
            ->assertJson(['key' => 'rzp_test_dummy', 'order_id' => 'order_TEST123', 'amount' => (int) round($order->total * 100)]);

        Http::assertSent(fn ($r) => $r['amount'] === (int) round($order->total * 100) && $r['currency'] === 'INR');

        // Wrong signature is rejected
        $this->postJson($res->json('verify_url'), [
            'razorpay_order_id' => 'order_TEST123', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => 'bad',
        ])->assertStatus(422);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        // Correct signature marks everything paid
        $sig = hash_hmac('sha256', 'order_TEST123|pay_1', 'secret123');
        $verifyRes = $this->postJson($res->json('verify_url'), [
            'razorpay_order_id' => 'order_TEST123', 'razorpay_payment_id' => 'pay_1', 'razorpay_signature' => $sig,
        ])->assertOk()->assertJsonStructure(['redirect']);

        $order->refresh();
        $this->assertSame('paid', $order->payment_status);
        $this->assertSame('online', $order->payment_method);
        $payment = Payment::first();
        $this->assertSame('paid', $payment->status);

        // Receipt page & PDF download work after payment
        $this->get($verifyRes->json('redirect'))
            ->assertOk()
            ->assertSee('Payment Successful!')
            ->assertSee('Download Bill (PDF)');

        $pdfRes = $this->get('/t/05/bill/pdf?payment='.$payment->id)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        $owner = User::where('role', 'owner')->first();
        $this->actingAs($owner)->get('/admin/payments')->assertOk()->assertSee('order_TEST123');
    }

    public function test_webhook_marks_paid_and_rejects_bad_signature(): void
    {
        $order = $this->placeOrder();
        $this->postJson('/t/05/pay/razorpay')->assertOk();

        $body = json_encode([
            'event' => 'payment.captured',
            'payload' => ['payment' => ['entity' => ['id' => 'pay_W1', 'order_id' => 'order_TEST123', 'method' => 'upi']]],
        ]);

        $this->call('POST', '/razorpay/webhook', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => 'nope', 'CONTENT_TYPE' => 'application/json'], $body)
            ->assertStatus(400);
        $this->assertSame('unpaid', $order->fresh()->payment_status);

        $sig = hash_hmac('sha256', $body, 'whsec123');
        $this->call('POST', '/razorpay/webhook', [], [], [], ['HTTP_X_RAZORPAY_SIGNATURE' => $sig, 'CONTENT_TYPE' => 'application/json'], $body)
            ->assertOk();

        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertSame('upi', Payment::first()->method);
    }

    public function test_online_disabled_without_keys(): void
    {
        config(['services.razorpay.key_id' => null]);
        $this->placeOrder();
        $this->get('/t/05/bill')->assertSee('coming soon');
        $this->postJson('/t/05/pay/razorpay')->assertStatus(422);
    }
}

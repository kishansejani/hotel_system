<?php

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CoreFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_customer_pages_load_from_qr_url(): void
    {
        $table = DiningTable::where('code', '05')->first();

        $this->get('/t/05')->assertRedirect('/t/05/menu'); // QR opens the menu directly

        foreach (['/home', '/menu', '/orders', '/bill', '/review'] as $path) {
            $this->get('/t/05'.$path)->assertOk()->assertSee($table->name);
        }
        $this->get('/t/does-not-exist')->assertNotFound();
    }

    public function test_full_order_flow(): void
    {
        $table = DiningTable::where('code', '05')->first();
        $paneer = MenuItem::where('name', 'Paneer Tikka')->first();
        $naan = MenuItem::where('name', 'Butter Naan')->first();

        // 1. Customer places an order
        $res = $this->postJson('/t/05/order', [
            'items' => [['id' => $paneer->id, 'qty' => 2, 'notes' => 'less spicy'], ['id' => $naan->id, 'qty' => 3]],
        ])->assertOk();

        $order = Order::latest('id')->first();
        $this->assertSame($table->id, $order->dining_table_id);
        $this->assertEquals(2 * 280 + 3 * 60, (float) $order->subtotal);
        $this->assertEquals(round(740 * 1.05, 2), (float) $order->total);
        $this->assertSame('received', $order->status);

        $this->get($res->json('redirect'))->assertOk()->assertSee('Order Confirmed')->assertSee('#'.$order->order_number);

        // 2. Kitchen sees it and moves it along
        $kitchen = User::where('role', 'kitchen')->first();
        $this->actingAs($kitchen)->getJson('/kitchen/feed')->assertOk()->assertJsonFragment(['number' => $order->order_number]);
        $this->actingAs($kitchen)->postJson("/kitchen/orders/{$order->id}/status", ['status' => 'preparing'])->assertOk();
        $this->actingAs($kitchen)->postJson("/kitchen/orders/{$order->id}/status", ['status' => 'ready'])->assertOk();

        // 3. Customer live tracking reflects it
        $this->getJson("/t/05/orders/{$order->id}/live")->assertJson(['status' => 'ready']);

        // 4. Waiter serves, customer requests bill, waiter marks paid
        $waiter = User::where('role', 'waiter')->first();
        $this->actingAs($waiter)->postJson("/waiter/orders/{$order->id}/served")->assertOk();
        $this->assertSame('served', $order->fresh()->status);

        $this->post('/t/05/bill/request', ['payment_method' => 'cash'])->assertRedirect();
        $this->assertSame('requested', $order->fresh()->payment_status);
        $this->actingAs($waiter)->getJson('/waiter/feed')->assertJsonFragment(['type' => 'bill', 'table_code' => '05']);

        $this->actingAs($waiter)->postJson('/waiter/tables/05/paid')->assertOk();
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->get('/t/05/bill')->assertSee('Nothing on your bill yet');
    }

    public function test_unavailable_item_cannot_be_ordered_and_stock_runs_out(): void
    {
        $item = MenuItem::where('name', 'Mint Cooler')->first(); // seeded with stock 12
        $this->postJson('/t/05/order', ['items' => [['id' => $item->id, 'qty' => 13]]])->assertStatus(422);
        $this->postJson('/t/05/order', ['items' => [['id' => $item->id, 'qty' => 12]]])->assertOk();

        $item->refresh();
        $this->assertSame(0, $item->stock);
        $this->assertFalse($item->is_available);
        $this->postJson('/t/05/order', ['items' => [['id' => $item->id, 'qty' => 1]]])->assertStatus(422);
    }

    public function test_roles_are_enforced(): void
    {
        $kitchen = User::where('role', 'kitchen')->first();
        $waiter = User::where('role', 'waiter')->first();
        $owner = User::where('role', 'owner')->first();

        $this->get('/admin')->assertRedirect('/login');
        $this->actingAs($kitchen)->get('/admin')->assertForbidden();
        $this->actingAs($waiter)->get('/kitchen')->assertForbidden();
        $this->actingAs($owner)->get('/kitchen')->assertOk();
    }

    public function test_owner_dashboard_pages_load(): void
    {
        $owner = User::where('role', 'owner')->first();
        $order = Order::first();

        foreach ([
            '/admin', '/admin/orders', "/admin/orders/{$order->id}", '/admin/menu', '/admin/menu/create',
            '/admin/categories', '/admin/tables', '/admin/tables/05', '/admin/qr-print', '/admin/staff',
            '/admin/sales', '/admin/sales?days=7', '/admin/reviews', '/admin/settings', '/kitchen', '/waiter',
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }

        $this->actingAs($owner)->get('/admin/tables/05/qr.svg')
            ->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    }

    public function test_owner_can_toggle_availability_and_login_works(): void
    {
        $this->post('/login', ['email' => 'owner@hotel.test', 'password' => 'password'])->assertRedirect('/admin');

        $item = MenuItem::first();
        $this->postJson("/admin/menu/{$item->id}/toggle")->assertJson(['is_available' => false]);
        $this->get('/t/05/menu')->assertOk();
        $this->postJson('/t/05/order', ['items' => [['id' => $item->id, 'qty' => 1]]])->assertStatus(422);
    }

    public function test_sidebar_badge_counts_new_orders_until_owner_opens_orders(): void
    {
        $owner = User::where('role', 'owner')->first();
        $item = MenuItem::where('name', 'Paneer Tikka')->first();

        $this->actingAs($owner)->get('/admin/orders')->assertOk(); // owner has seen everything
        $this->actingAs($owner)->getJson('/admin/notifications')->assertJson(['orders' => 0, 'payments' => 0]);

        $this->travel(5)->seconds();
        $this->postJson('/t/07/order', ['items' => [['id' => $item->id, 'qty' => 1]]])->assertOk();

        $this->actingAs($owner)->getJson('/admin/notifications')->assertJson(['orders' => 1]);
        $this->actingAs($owner)->get('/admin')->assertOk();                 // dashboard does not clear it
        $this->actingAs($owner)->getJson('/admin/notifications')->assertJson(['orders' => 1]);

        $this->travel(5)->seconds();
        $this->actingAs($owner)->get('/admin/orders')->assertOk();          // opening Orders clears it
        $this->actingAs($owner)->getJson('/admin/notifications')->assertJson(['orders' => 0]);
    }

    public function test_multiple_orders_accumulate_on_table_and_live_status_updates_until_checkout(): void
    {
        $paneer = MenuItem::where('name', 'Paneer Tikka')->first();
        $naan = MenuItem::where('name', 'Butter Naan')->first();

        // Round 1 order: does not prompt immediate online payment
        $r1 = $this->postJson('/t/05/order', [
            'items' => [['id' => $paneer->id, 'qty' => 1]],
        ])->assertOk()->assertJsonMissing(['pay_online' => true]);

        // Round 2 order while eating: accumulates on the same table
        $r2 = $this->postJson('/t/05/order', [
            'items' => [['id' => $naan->id, 'qty' => 2]],
        ])->assertOk()->assertJsonMissing(['pay_online' => true]);

        $order1 = Order::where('order_number', $r1->json('order_number'))->firstOrFail();
        $order2 = Order::where('order_number', $r2->json('order_number'))->firstOrFail();

        // Kitchen updates round 1 to preparing -> ready, and waiter serves it
        $kitchen = User::where('role', 'kitchen')->first();
        $waiter = User::where('role', 'waiter')->first();
        $this->actingAs($kitchen)->postJson("/kitchen/orders/{$order1->id}/status", ['status' => 'preparing'])->assertOk();
        $this->actingAs($kitchen)->postJson("/kitchen/orders/{$order1->id}/status", ['status' => 'ready'])->assertOk();
        $this->actingAs($waiter)->postJson("/waiter/orders/{$order1->id}/served")->assertOk();

        // Live orders endpoint returns both orders with their live statuses and combined bill total
        $expectedTotal = round((float) $order1->total + (float) $order2->total, 2);
        $this->getJson('/t/05/orders/live')
            ->assertOk()
            ->assertJson([
                'open_count' => 2,
                'bill_total' => $expectedTotal,
            ])
            ->assertJsonFragment(['number' => $order1->order_number, 'status' => 'served'])
            ->assertJsonFragment(['number' => $order2->order_number, 'status' => 'received']);

        // Menu page shows the running table tab
        $this->get('/t/05/menu')->assertOk()->assertSee('Table Tab: 2 orders');

        // Checkout page shows both orders combined
        $this->get('/t/05/bill')
            ->assertOk()
            ->assertSee('#'.$order1->order_number)
            ->assertSee('#'.$order2->order_number)
            ->assertSee('Checkout & Bill', false);
    }
}

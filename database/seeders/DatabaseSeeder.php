<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\MenuItem;
use App\Models\Order;
use App\Models\Review;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Setting::put(Setting::DEFAULTS);

        // --- Staff (change these passwords after first login!) ---
        User::updateOrCreate(['email' => 'owner@hotel.test'], ['name' => 'Owner', 'role' => 'owner', 'password' => 'password']);
        User::updateOrCreate(['email' => 'kitchen@hotel.test'], ['name' => 'Kitchen', 'role' => 'kitchen', 'password' => 'password']);
        User::updateOrCreate(['email' => 'waiter@hotel.test'], ['name' => 'Waiter', 'role' => 'waiter', 'password' => 'password']);

        // --- Tables 01..10 ---
        foreach (range(1, 10) as $n) {
            $code = str_pad($n, 2, '0', STR_PAD_LEFT);
            DiningTable::updateOrCreate(['code' => $code], ['name' => "Table {$code}", 'seats' => $n % 3 === 0 ? 6 : 4]);
        }

        // --- Menu ---
        $menu = [
            'Starters' => [
                ['Paneer Tikka', 'Cottage cheese cubes marinated in yoghurt & spices, char-grilled in the tandoor.', 280, '15–20 min', 'Medium spicy', true],
                ['Hara Bhara Kabab', 'Spinach, peas and potato patties, crisp outside, soft inside.', 220, '10–15 min', 'Mild', true],
                ['Chicken 65', 'Crispy fried chicken tossed with curry leaves and red chilli.', 320, '15–20 min', 'Hot', false],
                ['Veg Manchurian', 'Vegetable dumplings in a tangy Indo-Chinese sauce.', 240, '10–15 min', 'Medium spicy', true],
            ],
            'Mains' => [
                ['Paneer Butter Masala', 'Paneer in a rich, creamy tomato-butter gravy.', 340, '15–20 min', 'Mild', true],
                ['Dal Makhani', 'Black lentils slow-cooked overnight with butter and cream.', 260, '10–15 min', 'Mild', true],
                ['Butter Chicken', 'Tandoori chicken simmered in a velvety makhani gravy.', 420, '20–25 min', 'Mild', false],
                ['Veg Biryani', 'Fragrant basmati rice layered with vegetables and saffron, served with raita.', 300, '20–25 min', 'Medium spicy', true],
                ['Butter Naan', 'Soft leavened bread from the tandoor, brushed with butter.', 60, '5–10 min', 'Not spicy', true],
            ],
            'Drinks' => [
                ['Mint Cooler', 'Fresh mint, lime and soda over crushed ice.', 120, '5 min', null, true, 12],
                ['Sweet Lassi', 'Thick churned yoghurt drink, lightly sweetened.', 110, '5 min', null, true],
                ['Masala Chaas', 'Spiced buttermilk with roasted cumin.', 80, '5 min', 'Mild', true],
                ['Cold Coffee', 'Blended coffee with milk and ice cream.', 150, '5–10 min', null, true],
            ],
            'Desserts' => [
                ['Gulab Jamun', 'Two warm milk dumplings in cardamom sugar syrup.', 120, '5 min', null, true],
                ['Sizzling Brownie', 'Walnut brownie on a hot plate with vanilla ice cream & chocolate sauce.', 220, '10 min', null, true],
                ['Rasmalai', 'Soft cottage cheese discs soaked in saffron milk.', 140, '5 min', null, true],
            ],
        ];

        $sort = 0;
        foreach ($menu as $categoryName => $items) {
            $category = Category::updateOrCreate(['name' => $categoryName], ['sort_order' => $sort++, 'is_active' => true]);
            foreach ($items as $i => $row) {
                MenuItem::updateOrCreate(['name' => $row[0]], [
                    'category_id' => $category->id,
                    'description' => $row[1],
                    'price' => $row[2],
                    'prep_time' => $row[3],
                    'spice_level' => $row[4],
                    'is_veg' => $row[5],
                    'stock' => $row[6] ?? null,
                    'is_available' => true,
                    'sort_order' => $i,
                ]);
            }
        }

        // --- Demo history so the dashboard & sales chart have data ---
        if (Order::count() === 0) {
            $this->seedHistory();
        }
    }

    private function seedHistory(): void
    {
        $items = MenuItem::all();
        $tables = DiningTable::all();
        $number = 101;
        $tax = (float) Setting::get('tax_percent');

        foreach (range(13, 1) as $daysAgo) {
            $count = random_int(6, 14);
            for ($k = 0; $k < $count; $k++) {
                $at = now()->subDays($daysAgo)->setTime(random_int(12, 22), random_int(0, 59));
                $picked = $items->random(random_int(1, 4));
                $subtotal = 0;
                $rows = [];
                foreach ($picked as $item) {
                    $qty = random_int(1, 3);
                    $line = (float) $item->price * $qty;
                    $subtotal += $line;
                    $rows[] = ['menu_item_id' => $item->id, 'name' => $item->name, 'price' => $item->price, 'quantity' => $qty, 'line_total' => $line];
                }
                $order = Order::create([
                    'order_number' => $number++,
                    'dining_table_id' => $tables->random()->id,
                    'status' => 'served',
                    'subtotal' => $subtotal,
                    'tax' => round($subtotal * $tax / 100, 2),
                    'total' => round($subtotal * (1 + $tax / 100), 2),
                    'payment_status' => 'paid',
                    'payment_method' => collect(['cash', 'counter'])->random(),
                    'preparing_at' => $at->copy()->addMinutes(2),
                    'ready_at' => $at->copy()->addMinutes(18),
                    'served_at' => $at->copy()->addMinutes(20),
                    'paid_at' => $at->copy()->addMinutes(55),
                ]);
                $order->forceFill(['created_at' => $at, 'updated_at' => $at])->save();
                $order->items()->createMany($rows);
            }
        }

        $comments = ['Loved the paneer tikka!', 'Quick service, great food.', 'Biryani was amazing.', null, 'Nice ambience.', 'A little slow today but tasty.'];
        foreach (range(1, 12) as $r) {
            Review::create([
                'dining_table_id' => $tables->random()->id,
                'rating' => collect([5, 5, 5, 4, 4, 3])->random(),
                'comment' => collect($comments)->random(),
            ]);
        }
    }
}

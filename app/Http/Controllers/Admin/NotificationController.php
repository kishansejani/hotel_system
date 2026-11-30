<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Sidebar badges for the owner: how many orders / online payments arrived
 * since the owner last opened the Orders / Online Payments page.
 */
class NotificationController extends Controller
{
    public function index(Request $request)
    {
        return response()->json(self::counts($request->user()));
    }

    public static function counts(User $user): array
    {
        // First time (new staff account): start counting from now.
        if (! $user->orders_seen_at || ! $user->payments_seen_at) {
            $user->forceFill([
                'orders_seen_at' => $user->orders_seen_at ?? now(),
                'payments_seen_at' => $user->payments_seen_at ?? now(),
            ])->save();
        }

        $latest = Order::where('created_at', '>', $user->orders_seen_at)->with('diningTable')->latest('id')->first();

        return [
            'orders' => Order::where('created_at', '>', $user->orders_seen_at)->count(),
            'payments' => Payment::where('status', 'paid')->where('paid_at', '>', $user->payments_seen_at)->count(),
            'latest' => $latest ? '#'.$latest->order_number.' · '.$latest->diningTable?->name : null,
        ];
    }

    public static function markOrdersSeen(User $user): void
    {
        $user->forceFill(['orders_seen_at' => now()])->save();
    }

    public static function markPaymentsSeen(User $user): void
    {
        $user->forceFill(['payments_seen_at' => now()])->save();
    }
}

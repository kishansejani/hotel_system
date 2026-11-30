<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\RazorpayService;

class PaymentController extends Controller
{
    public function index()
    {
        NotificationController::markPaymentsSeen(request()->user()); // clears the sidebar badge

        return view('admin.payments', [
            'payments' => Payment::with('diningTable')->latest()->paginate(30),
            'enabled' => RazorpayService::enabled(),
            'webhookUrl' => route('razorpay.webhook'),
            'todayTotal' => (float) Payment::where('status', 'paid')->whereDate('paid_at', today())->sum('amount'),
        ]);
    }
}

@extends('layouts.customer', ['title' => 'Payment Receipt', 'back' => true])

@section('content')
<div class="px-4">
    <div class="card overflow-hidden text-center">
        <div class="bg-brand-600 px-6 py-7 text-white">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-white/15 text-3xl">✓</div>
            <h1 class="mt-3 font-display text-2xl font-bold">Payment Successful!</h1>
            <p class="mt-1 text-sm text-brand-100">{{ $table->name }} · {{ $payment->paid_at?->format('d M Y, h:i A') }}</p>
            <div class="mt-3 text-3xl font-extrabold">{{ \App\Models\Setting::money($payment->amount) }}</div>
            @if ($payment->provider_payment_id)
                <p class="mt-1.5 text-xs text-brand-100/90">Ref: {{ $payment->provider_payment_id }}</p>
            @endif
        </div>

        <div class="p-5">
            <a href="{{ route('customer.bill.pdf', [$table, 'payment' => $payment->id]) }}"
               class="btn-accent flex w-full items-center justify-center gap-2 py-4 text-base shadow-md">
                <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 12l-4-4m4 4l4-4M4 20h16"/>
                </svg>
                Download Bill (PDF)
            </a>
        </div>
    </div>

    <div class="card mt-4 p-5">
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs text-stone-500">
            <span class="font-semibold text-stone-700">Bill Summary</span>
            <span>Orders: {{ $bill['orders']->pluck('order_number')->map(fn($n) => '#'.$n)->implode(', ') }}</span>
        </div>
        <ul class="divide-y divide-dashed divide-stone-200 text-sm">
            @foreach ($bill['lines'] as $line)
                <li class="flex justify-between py-2">
                    <span><span class="font-medium">{{ $line['name'] }}</span> <span class="text-stone-400">× {{ $line['qty'] }}</span></span>
                    <span>{{ \App\Models\Setting::money($line['total']) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-2 space-y-1 border-t border-stone-200 pt-3 text-sm">
            <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span>{{ \App\Models\Setting::money($bill['subtotal']) }}</span></div>
            <div class="flex justify-between"><span class="text-stone-500">Tax {{ rtrim(rtrim(number_format($bill['tax_percent'], 2), '0'), '.') }}%</span><span>{{ \App\Models\Setting::money($bill['tax']) }}</span></div>
            <div class="flex justify-between pt-1.5 text-base font-bold"><span>Total Paid</span><span class="text-brand-700">{{ \App\Models\Setting::money($bill['total']) }}</span></div>
        </div>
    </div>

    <div class="mt-4 grid grid-cols-2 gap-3">
        <a href="{{ route('customer.review', $table) }}" class="btn-primary py-3.5 text-center">⭐ Rate Meal</a>
        <a href="{{ route('customer.welcome', $table) }}" class="btn-light py-3.5 text-center">Back to Home</a>
    </div>
</div>
@endsection

@extends('layouts.customer', ['title' => 'Your Bill', 'back' => true])

@section('content')
@php $online = \App\Services\RazorpayService::enabled(); @endphp
<div class="px-4" x-data="billPage({{ $online ? 'true' : 'false' }})">
    <h1 class="mb-4 font-display text-2xl font-bold text-brand-800">Your Bill</h1>

    @if ($bill['lines']->isEmpty())
        <div class="card p-8 text-center">
            <div class="text-5xl">🧾</div>
            <p class="mt-3 text-stone-500">Nothing on your bill yet.</p>
            <a href="{{ route('customer.menu', $table) }}" class="btn-primary mt-4">Order something</a>
        </div>
    @else
        <div class="card p-5">
            <div class="mb-3 flex justify-between text-xs text-stone-500">
                <span>{{ $table->name }}</span>
                <span>Orders: {{ $bill['orders']->pluck('order_number')->map(fn($n) => '#'.$n)->implode(', ') }}</span>
            </div>
            <ul class="divide-y divide-dashed divide-stone-200 text-sm">
                @foreach ($bill['lines'] as $line)
                    <li class="flex justify-between py-2.5">
                        <span><span class="font-medium">{{ $line['name'] }}</span> <span class="text-stone-400">× {{ $line['qty'] }}</span></span>
                        <span>{{ \App\Models\Setting::money($line['total']) }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-2 space-y-1.5 border-t border-stone-200 pt-3 text-sm">
                <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span>{{ \App\Models\Setting::money($bill['subtotal']) }}</span></div>
                <div class="flex justify-between"><span class="text-stone-500">Tax {{ rtrim(rtrim(number_format($bill['tax_percent'], 2), '0'), '.') }}%</span><span>{{ \App\Models\Setting::money($bill['tax']) }}</span></div>
                <div class="flex justify-between pt-2 text-lg font-bold"><span>Total</span><span>{{ \App\Models\Setting::money($bill['total']) }}</span></div>
            </div>
        </div>

        @if ($bill['payment_status'] === 'requested')
            <div class="mt-4 rounded-2xl bg-brand-50 p-4 text-sm text-brand-800 ring-1 ring-brand-100">
                ✅ Bill requested ({{ \App\Models\Order::PAYMENT_METHODS[$bill['orders']->first()->payment_method] ?? '' }}). Our staff will help you shortly.
            </div>
        @endif

        <form method="POST" action="{{ route('customer.bill.request', $table) }}" class="mt-5" @submit="if (method === 'online') { $event.preventDefault(); payOnline(); }">
            @csrf
            <h2 class="mb-3 font-bold">How would you like to pay?</h2>
            <div class="space-y-2">
                @foreach ([
                    'online' => ['💳', 'Online Payment', $online ? 'UPI / Card / Wallet / Netbanking' : 'Card / UPI / Wallet · coming soon', ! $online],
                    'cash' => ['💵', 'Cash at Table', 'Waiter will collect at your table', false],
                    'counter' => ['🏪', 'Pay at Counter', 'Pay on your way out', false],
                ] as $key => [$icon, $label, $hint, $disabled])
                    <label class="card flex cursor-pointer items-center gap-3 p-4 {{ $disabled ? 'opacity-50' : '' }}"
                           :class="method === '{{ $key }}' && 'ring-2 ring-brand-500'">
                        <input type="radio" name="payment_method" value="{{ $key }}" x-model="method" class="sr-only" @disabled($disabled)>
                        <span class="text-2xl">{{ $icon }}</span>
                        <span class="flex-1"><span class="block font-semibold">{{ $label }}</span><span class="text-xs text-stone-500">{{ $hint }}</span></span>
                        <span class="grid size-5 place-items-center rounded-full ring-2" :class="method === '{{ $key }}' ? 'ring-brand-500' : 'ring-stone-300'">
                            <span class="size-2.5 rounded-full" :class="method === '{{ $key }}' && 'bg-brand-500'"></span>
                        </span>
                    </label>
                @endforeach
            </div>
            <button class="btn-accent mt-5 w-full py-4 text-base" :disabled="paying">
                <span x-text="method === 'online' ? (paying ? 'Opening payment…' : 'Pay Online · {{ \App\Models\Setting::money($bill['total']) }}') : 'Request Bill'"></span>
            </button>
        </form>

        <a href="{{ route('customer.review', $table) }}" class="mt-4 block text-center text-sm font-semibold text-brand-600">⭐ Rate your meal</a>
    @endif
</div>
@endsection

@push('scripts')
@if ($online)
    <script src="https://checkout.razorpay.com/v1/checkout.js" defer></script>
@endif
<script>
function billPage(online) {
    return {
        method: online ? 'online' : 'cash',
        paying: false,
        async payOnline() {
            if (!window.Razorpay) { Alpine.store('toast').show('Payment page is still loading, try again.', 'error'); return; }
            this.paying = true;
            try {
                const o = await api(@js(route('customer.pay.create', $table)), 'POST');
                const rzp = new Razorpay({
                    key: o.key, order_id: o.order_id, amount: o.amount, currency: o.currency,
                    name: o.name, description: o.description,
                    theme: { color: '#1f6f43' },
                    handler: async (resp) => {
                        try {
                            const r = await api(o.verify_url, 'POST', resp);
                            Alpine.store('toast').show(r.message);
                            setTimeout(() => window.location = r.redirect, 1200);
                        } catch (e) { Alpine.store('toast').show(e.message, 'error'); this.paying = false; }
                    },
                    modal: { ondismiss: () => { this.paying = false; } },
                });
                rzp.on('payment.failed', (r) => Alpine.store('toast').show(r.error?.description || 'Payment failed', 'error'));
                rzp.open();
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
                this.paying = false;
            }
        },
    };
}
</script>
@endpush

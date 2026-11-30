@extends('layouts.customer', ['title' => 'Order #'.$order->order_number, 'back' => true])

@section('content')
<div x-data="tracker()" x-init="start()" class="px-4">
    <div class="card overflow-hidden text-center">
        <div class="bg-brand-600 px-6 py-7 text-white">
            <div class="mx-auto grid size-16 place-items-center rounded-full bg-white/15 text-3xl">✓</div>
            <h1 class="mt-3 font-display text-2xl font-bold">Order Confirmed</h1>
            <p class="mt-1 text-brand-100">#{{ $order->order_number }} · {{ $table->name }}</p>
            <span class="mt-3 inline-block rounded-full px-3 py-1 text-xs font-bold"
                  :class="paid ? 'bg-white text-brand-700' : 'bg-saffron-500 text-white'"
                  x-text="paid ? '✓ Paid' : 'Payment pending'"></span>
        </div>

        {{-- Live status tracker --}}
        <div class="px-6 py-6 text-left">
            <template x-if="status === 'cancelled'">
                <div class="rounded-xl bg-red-50 p-4 text-center font-semibold text-red-700">This order was cancelled. Please ask a waiter.</div>
            </template>
            <ol x-show="status !== 'cancelled'" class="relative space-y-6">
                <template x-for="(step, i) in steps" :key="step.key">
                    <li class="relative flex items-center gap-4">
                        <div x-show="i < steps.length - 1" class="absolute left-[19px] top-10 h-6 w-0.5" :class="i < index ? 'bg-brand-500' : 'bg-stone-200'"></div>
                        <div class="relative grid size-10 shrink-0 place-items-center rounded-full text-lg transition"
                             :class="i < index ? 'bg-brand-500 text-white' : (i === index ? 'bg-saffron-500 text-white ring-4 ring-saffron-100' : 'bg-stone-100 text-stone-400')">
                            <span x-text="i < index ? '✓' : step.icon"></span>
                        </div>
                        <div>
                            <div class="font-semibold" :class="i <= index ? 'text-stone-900' : 'text-stone-400'" x-text="step.label"></div>
                            <div x-show="i === index" class="text-xs text-saffron-600" x-text="step.hint"></div>
                        </div>
                    </li>
                </template>
            </ol>
        </div>
    </div>

    <div class="card mt-4 p-5">
        <h2 class="mb-3 font-bold">Items</h2>
        <ul class="divide-y divide-stone-100 text-sm">
            @foreach ($order->items as $item)
                <li class="flex justify-between py-2">
                    <span>{{ $item->quantity }} × {{ $item->name }} @if($item->notes)<span class="block text-xs text-stone-500">“{{ $item->notes }}”</span>@endif</span>
                    <span class="font-medium">{{ \App\Models\Setting::money($item->line_total) }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3 flex justify-between border-t border-stone-100 pt-3 font-bold">
            <span>Total (incl. tax)</span><span>{{ \App\Models\Setting::money($order->total) }}</span>
        </div>
    </div>

    @if (\App\Services\RazorpayService::enabled())
        <button x-show="!paid" x-cloak @click="pay" :disabled="paying" class="btn-accent mt-4 w-full py-4 text-base">
            <span x-text="paying ? 'Opening payment…' : 'Pay Now (UPI / Card)'"></span>
        </button>
    @endif

    <div class="mt-4 grid grid-cols-2 gap-3">
        <a href="{{ route('customer.menu', $table) }}" class="btn-light py-3">+ Order more</a>
        <a href="{{ route('customer.bill', $table) }}" class="btn-primary py-3">View Bill</a>
    </div>
</div>
@endsection

@push('scripts')
<script>
function tracker() {
    return {
        status: @js($order->status),
        paid: @js($order->payment_status === 'paid'),
        paying: false,
        async pay() {
            this.paying = true;
            try {
                await payWithRazorpay(@js(route('customer.pay.create', $table)), {
                    onPaid: () => { this.paid = true; this.paying = false; },
                    onClose: () => { this.paying = false; },
                });
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); this.paying = false; }
        },
        steps: [
            { key: 'received', label: 'Order received', icon: '📝', hint: 'The kitchen has your order' },
            { key: 'preparing', label: 'Preparing', icon: '👨‍🍳', hint: 'Your food is being cooked' },
            { key: 'ready', label: 'Ready', icon: '🔔', hint: 'Coming to your table now' },
            { key: 'served', label: 'Served', icon: '🍽️', hint: 'Enjoy your meal!' },
        ],
        get index() { return this.steps.findIndex(s => s.key === this.status); },
        start() {
            const tick = async () => {
                if ((this.status === 'served' && this.paid) || this.status === 'cancelled') return;
                try {
                    const r = await api(@js(route('customer.order.live', [$table, $order])));
                    this.paid = r.payment_status === 'paid';
                    if (r.status !== this.status) {
                        this.status = r.status;
                        if (navigator.vibrate) navigator.vibrate(200);
                        Alpine.store('toast').show(r.status_label);
                    }
                } catch (e) {}
                setTimeout(tick, 5000);
            };
            setTimeout(tick, 5000);
        },
    };
}
</script>
@endpush

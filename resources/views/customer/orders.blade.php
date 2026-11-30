@extends('layouts.customer', ['title' => 'My orders', 'back' => true])

@section('content')
<div class="px-4" x-data="ordersTracker()" x-init="start()">
    <div class="mb-4 flex items-center justify-between gap-2">
        <h1 class="font-display text-2xl font-bold text-brand-800">Your orders</h1>
        <span x-show="orders.length" x-cloak class="flex items-center gap-1.5 rounded-full bg-brand-50 px-2.5 py-1 text-xs font-semibold text-brand-700 ring-1 ring-brand-200">
            <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-500 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-brand-600"></span></span>
            Live
        </span>
    </div>

    <template x-if="orders.length === 0">
        <div class="card p-8 text-center">
            <div class="text-5xl">🍽️</div>
            <p class="mt-3 text-stone-500">No active orders on your table yet.</p>
            <a href="{{ route('customer.menu', $table) }}" class="btn-primary mt-4">Browse the menu</a>
        </div>
    </template>

    <div class="space-y-3" x-show="orders.length > 0" x-cloak>
        <template x-for="order in orders" :key="order.id">
            <a :href="orderUrl(order.id)" class="card block p-4 transition active:scale-[.99]">
                <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2">
                        <span class="font-bold text-stone-900" x-text="'#' + order.number"></span>
                        <span class="text-xs text-stone-400" x-text="formatTime(order.created_at)"></span>
                    </div>
                    <span class="badge" :class="badgeClass(order.status)" x-text="order.status_label"></span>
                </div>

                {{-- 4-step live status bar: Received → Preparing → Ready → Served --}}
                <div class="mt-3 grid grid-cols-4 gap-1.5">
                    <template x-for="(step, idx) in steps" :key="step.key">
                        <div>
                            <div class="h-1.5 rounded-full transition-colors"
                                 :class="stepIndex(order.status) >= idx ? barColor(order.status, idx) : 'bg-stone-200'"></div>
                            <div class="mt-1 truncate text-[10px] font-semibold"
                                 :class="stepIndex(order.status) >= idx ? 'text-stone-700' : 'text-stone-400'"
                                 x-text="step.label"></div>
                        </div>
                    </template>
                </div>

                <p class="mt-3 line-clamp-2 text-sm text-stone-600"
                   x-text="order.items.map(i => i.qty + '× ' + i.name).join(', ')"></p>

                <div class="mt-2.5 flex items-center justify-between border-t border-stone-100 pt-2 text-sm">
                    <span class="text-xs font-medium text-brand-600">Tap for details →</span>
                    <span class="font-bold text-stone-900" x-text="money(order.total)"></span>
                </div>
            </a>
        </template>

        {{-- Accumulated table tab summary & actions --}}
        <div class="card mt-4 bg-brand-50/70 p-4 ring-brand-200">
            <div class="flex items-center justify-between text-sm">
                <span class="font-semibold text-brand-900">Table Tab (<span x-text="orders.length"></span> <span x-text="orders.length === 1 ? 'order' : 'orders'"></span>)</span>
                <span class="text-lg font-bold text-brand-800" x-text="money(billTotal)"></span>
            </div>
            <div class="mt-3 grid grid-cols-2 gap-2.5">
                <a href="{{ route('customer.menu', $table) }}" class="btn-light py-3 text-center">+ Order more</a>
                <a href="{{ route('customer.bill', $table) }}" class="btn-accent py-3 text-center">Checkout & Pay</a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function ordersTracker() {
    return {
        orders: @js($orders->map->toLiveArray()->values()),
        billTotal: {{ (float) $billTotal }},
        baseOrderUrl: @js(url('t/'.$table->code.'/orders')),
        steps: [
            { key: 'received', label: 'Received' },
            { key: 'preparing', label: 'Preparing' },
            { key: 'ready', label: 'Ready' },
            { key: 'served', label: 'Served' },
        ],
        orderUrl(id) {
            return this.baseOrderUrl + '/' + id;
        },
        stepIndex(status) {
            return this.steps.findIndex(s => s.key === status);
        },
        badgeClass(status) {
            return {
                received: 'bg-sky-50 text-sky-700',
                preparing: 'bg-saffron-50 text-saffron-600',
                ready: 'bg-green-100 text-green-700 animate-pulse',
                served: 'bg-brand-50 text-brand-700',
                cancelled: 'bg-red-50 text-red-600',
            }[status] || 'bg-stone-100 text-stone-600';
        },
        barColor(status, idx) {
            if (status === 'ready') return 'bg-green-500';
            if (status === 'served') return 'bg-brand-600';
            if (status === 'preparing') return 'bg-saffron-500';
            return idx === 0 ? 'bg-sky-500' : 'bg-stone-200';
        },
        formatTime(iso) {
            return new Date(iso).toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
        },
        start() {
            const poll = async () => {
                try {
                    const r = await api(@js(route('customer.orders.live', $table)));
                    const prev = new Map(this.orders.map(o => [o.id, o.status]));
                    r.orders.forEach(o => {
                        const old = prev.get(o.id);
                        if (old && old !== o.status) {
                            if (navigator.vibrate) navigator.vibrate(150);
                            Alpine.store('toast').show('Order #' + o.number + ': ' + o.status_label);
                        }
                    });
                    this.orders = r.orders;
                    this.billTotal = r.bill_total;
                } catch (e) {}
                setTimeout(poll, 4000);
            };
            setTimeout(poll, 4000);
        },
    };
}
</script>
@endpush

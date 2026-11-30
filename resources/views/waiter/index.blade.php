@extends('layouts.staff', ['title' => 'Waiter'])

@section('content')
<div x-data="waiter()" x-init="start()" class="mx-auto max-w-5xl p-4">
    <div x-show="!soundOn" class="mb-4 flex items-center justify-between rounded-xl bg-saffron-500/15 px-4 py-2 text-sm text-saffron-100 ring-1 ring-saffron-500/40">
        <span>🔔 Enable sound alerts for waiter calls</span>
        <button @click="soundOn = true; ding()" class="btn-sm btn-accent">Enable</button>
    </div>

    <div class="grid gap-4 md:grid-cols-2">
        {{-- Calls & bill requests --}}
        <section class="rounded-2xl bg-stone-900 p-4 ring-1 ring-white/5">
            <h2 class="mb-3 flex items-center justify-between text-lg font-bold">
                <span>🙋 Table requests</span>
                <span class="rounded-full bg-white/10 px-2.5 text-sm" x-text="requests.length"></span>
            </h2>
            <div class="space-y-2">
                <template x-for="r in requests" :key="r.id">
                    <div class="flex items-center gap-3 rounded-xl p-3" :class="r.type === 'bill' ? 'bg-brand-800/60' : 'bg-saffron-500/15'">
                        <span class="text-2xl" x-text="r.type === 'bill' ? '🧾' : '🙋'"></span>
                        <div class="flex-1">
                            <div class="font-bold" x-text="r.table + (r.type === 'bill' ? ' · Bill' : ' · Calling')"></div>
                            <div class="text-xs text-stone-400">
                                <span x-show="r.payment_method" x-text="r.payment_method + ' · ' + money(r.bill_total) + ' · '"></span>
                                <span x-text="elapsed(r.created_at, now) + ' ago'"></span>
                            </div>
                        </div>
                        <template x-if="r.type === 'bill'">
                            <button @click="paid(r.table_code)" class="btn-sm btn bg-green-600 text-white">Paid ✓</button>
                        </template>
                        <button @click="done(r)" class="btn-sm btn bg-white/10 text-white">Done</button>
                    </div>
                </template>
                <p x-show="!requests.length" class="py-6 text-center text-sm text-stone-600">No requests right now</p>
            </div>
        </section>

        {{-- Ready to serve --}}
        <section class="rounded-2xl bg-stone-900 p-4 ring-1 ring-white/5">
            <h2 class="mb-3 flex items-center justify-between text-lg font-bold">
                <span>🔔 Ready to serve</span>
                <span class="rounded-full bg-white/10 px-2.5 text-sm" x-text="ready.length"></span>
            </h2>
            <div class="space-y-2">
                <template x-for="o in ready" :key="o.id">
                    <div class="rounded-xl bg-green-600/15 p-3 ring-1 ring-green-500/30">
                        <div class="flex items-center justify-between">
                            <div class="font-bold"><span x-text="'#' + o.number"></span> · <span class="text-green-300" x-text="o.table"></span></div>
                            <button @click="serve(o)" class="btn-sm btn bg-green-600 text-white">Served ✓</button>
                        </div>
                        <div class="mt-1 text-sm text-stone-300" x-text="o.items.map(i => i.qty + '× ' + i.name).join(', ')"></div>
                    </div>
                </template>
                <p x-show="!ready.length" class="py-6 text-center text-sm text-stone-600">Nothing waiting</p>
            </div>
        </section>
    </div>

    {{-- Tables overview --}}
    <section class="mt-4 rounded-2xl bg-stone-900 p-4 ring-1 ring-white/5">
        <h2 class="mb-3 text-lg font-bold">Tables</h2>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-5">
            <template x-for="t in tables" :key="t.code">
                <div class="rounded-xl p-3 ring-1" :class="t.occupied ? (t.payment_status === 'requested' ? 'bg-brand-800/60 ring-brand-500/40' : 'bg-saffron-500/10 ring-saffron-500/30') : 'bg-stone-800 ring-white/5'">
                    <div class="font-bold" x-text="t.name"></div>
                    <div class="text-xs" :class="t.occupied ? 'text-saffron-200' : 'text-stone-500'"
                         x-text="t.occupied ? money(t.total) + (t.payment_status === 'requested' ? ' · bill asked' : ' · open') : 'Free'"></div>
                    <button x-show="t.occupied" @click="paid(t.code)" class="mt-2 w-full rounded-lg bg-white/10 py-1 text-xs font-semibold hover:bg-white/20">Mark paid</button>
                </div>
            </template>
        </div>
    </section>
</div>
@endsection

@push('scripts')
<script>
function waiter() {
    return {
        requests: [], ready: [], tables: [], seen: new Set(), first: true, soundOn: false, now: Date.now(),
        async load() {
            try {
                const r = await api(@js(route('waiter.feed')));
                const keys = [...r.requests.map(x => 'r' + x.id), ...r.ready.map(x => 'o' + x.id)];
                const hasNew = keys.some(k => !this.seen.has(k));
                keys.forEach(k => this.seen.add(k));
                Object.assign(this, { requests: r.requests, ready: r.ready, tables: r.tables });
                if (hasNew && !this.first && this.soundOn) ding();
                this.first = false;
            } catch (e) {}
        },
        async done(r) {
            this.requests = this.requests.filter(x => x.id !== r.id);
            await api(@js(url('waiter/requests')) + '/' + r.id + '/done', 'POST').catch(() => this.load());
        },
        async serve(o) {
            this.ready = this.ready.filter(x => x.id !== o.id);
            await api(@js(url('waiter/orders')) + '/' + o.id + '/served', 'POST').catch(() => this.load());
        },
        async paid(code) {
            if (!confirm('Mark the whole bill of this table as paid?')) return;
            try {
                await api(@js(url('waiter/tables')) + '/' + code + '/paid', 'POST');
                Alpine.store('toast').show('Payment recorded');
            } catch (e) { Alpine.store('toast').show(e.message, 'error'); }
            this.load();
        },
        start() {
            this.load();
            setInterval(() => this.load(), 5000);
            setInterval(() => this.now = Date.now(), 1000);
        },
    };
}
</script>
@endpush

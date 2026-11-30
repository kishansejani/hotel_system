@extends('layouts.staff', ['title' => 'Kitchen Display'])

@section('header')
    <span x-data class="flex items-center gap-2 text-xs text-stone-400">
        <span class="relative flex size-2"><span class="absolute inline-flex size-full animate-ping rounded-full bg-green-400 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-green-500"></span></span>
        Live
    </span>
@endsection

@section('content')
<div x-data="kds()" x-init="start()" class="p-4">
    <div x-show="!soundOn" class="mb-4 flex items-center justify-between rounded-xl bg-saffron-500/15 px-4 py-2 text-sm text-saffron-100 ring-1 ring-saffron-500/40">
        <span>🔔 Tap to enable the new-order sound</span>
        <button @click="soundOn = true; ding()" class="btn-sm btn-accent">Enable sound</button>
    </div>

    <div class="grid gap-4 lg:grid-cols-3">
        <template x-for="col in columns" :key="col.key">
            <section class="flex flex-col rounded-2xl bg-stone-900 ring-1 ring-white/5 lg:min-h-[70vh]">
                <header class="flex items-center justify-between border-b border-white/5 px-4 py-3">
                    <h2 class="text-lg font-bold" :class="col.color" x-text="col.title"></h2>
                    <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-sm font-bold" x-text="byStatus(col.key).length"></span>
                </header>
                <div class="flex-1 space-y-3 overflow-y-auto p-3">
                    <template x-for="o in byStatus(col.key)" :key="o.id">
                        <article class="rounded-xl bg-stone-800 p-4 ring-1 transition"
                                 :class="minutes(o) >= 20 && col.key !== 'ready' ? 'ring-red-500/70' : (isNew(o) ? 'ring-saffron-400 animate-pulse' : 'ring-white/5')">
                            <div class="flex items-start justify-between">
                                <div>
                                    <div class="text-2xl font-extrabold">#<span x-text="o.number"></span></div>
                                    <div class="text-sm font-semibold text-saffron-400" x-text="o.table"></div>
                                </div>
                                <div class="text-right">
                                    <div class="font-mono text-xl font-bold tabular-nums" :class="minutes(o) >= 20 ? 'text-red-400' : (minutes(o) >= 10 ? 'text-saffron-400' : 'text-green-400')" x-text="elapsed(o.created_at, now)"></div>
                                    <div class="text-[11px] text-stone-500">since order</div>
                                </div>
                            </div>
                            <ul class="mt-3 space-y-1 border-t border-white/5 pt-3">
                                <template x-for="(it, idx) in o.items" :key="idx">
                                    <li>
                                        <span class="font-bold text-white" x-text="it.qty + ' ×'"></span>
                                        <span class="text-stone-200" x-text="it.name"></span>
                                        <div x-show="it.notes" class="ml-6 text-xs italic text-saffron-300" x-text="'→ ' + it.notes"></div>
                                    </li>
                                </template>
                            </ul>
                            <p x-show="o.notes" class="mt-2 rounded-lg bg-saffron-500/10 px-2 py-1 text-xs text-saffron-200" x-text="'Note: ' + o.notes"></p>
                            <div class="mt-4 flex gap-2">
                                <template x-if="col.key === 'received'">
                                    <button @click="move(o, 'preparing')" class="btn flex-1 bg-saffron-500 text-white">Start preparing →</button>
                                </template>
                                <template x-if="col.key === 'preparing'">
                                    <div class="flex flex-1 gap-2">
                                        <button @click="move(o, 'received')" class="btn bg-white/5 text-stone-300">←</button>
                                        <button @click="move(o, 'ready')" class="btn flex-1 bg-green-600 text-white">Mark ready ✓</button>
                                    </div>
                                </template>
                                <template x-if="col.key === 'ready'">
                                    <div class="flex flex-1 gap-2">
                                        <button @click="move(o, 'preparing')" class="btn bg-white/5 text-stone-300">←</button>
                                        <button @click="move(o, 'served')" class="btn flex-1 bg-white/10 text-white">Served</button>
                                    </div>
                                </template>
                            </div>
                        </article>
                    </template>
                    <p x-show="!byStatus(col.key).length" class="py-12 text-center text-sm text-stone-600">No orders</p>
                </div>
            </section>
        </template>
    </div>
</div>
@endsection

@push('scripts')
<script>
function kds() {
    return {
        orders: [], seen: new Set(), fresh: {}, now: Date.now(), soundOn: false, first: true, offset: 0,
        columns: [
            { key: 'received', title: 'New', color: 'text-sky-400' },
            { key: 'preparing', title: 'Preparing', color: 'text-saffron-400' },
            { key: 'ready', title: 'Ready', color: 'text-green-400' },
        ],
        byStatus(s) { return this.orders.filter(o => o.status === s); },
        minutes(o) { return (this.now - new Date(o.created_at).getTime()) / 60000; },
        isNew(o) { return this.fresh[o.id] && this.now - this.fresh[o.id] < 15000; },
        async load() {
            try {
                const r = await api(@js(route('kitchen.feed')));
                this.offset = Date.now() - new Date(r.server_time).getTime();
                let hasNew = false;
                r.orders.forEach(o => {
                    if (!this.seen.has(o.id)) {
                        this.seen.add(o.id);
                        if (!this.first) { hasNew = true; this.fresh[o.id] = Date.now(); }
                    }
                });
                this.orders = r.orders;
                if (hasNew && this.soundOn) ding();
                this.first = false;
            } catch (e) {}
        },
        async move(o, status) {
            const prev = o.status;
            o.status = status;
            if (status === 'served') this.orders = this.orders.filter(x => x.id !== o.id);
            try { await api(@js(url('kitchen/orders')) + '/' + o.id + '/status', 'POST', { status }); }
            catch (e) { o.status = prev; Alpine.store('toast').show(e.message, 'error'); this.load(); }
        },
        start() {
            this.load();
            setInterval(() => this.load(), 4000);
            setInterval(() => this.now = Date.now() - this.offset, 1000);
        },
    };
}
</script>
@endpush

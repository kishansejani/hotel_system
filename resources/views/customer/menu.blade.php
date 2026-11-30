@extends('layouts.customer', ['title' => 'Menu', 'back' => true])

@section('content')
<div x-data="menuPage()" x-init="init()">
    {{-- Running table tab banner --}}
    @if ($openOrdersCount > 0)
        <div class="px-4 pb-2">
            <div class="flex flex-wrap items-center justify-between gap-2 rounded-2xl bg-brand-50 px-3.5 py-2.5 text-xs ring-1 ring-brand-200">
                <div class="flex items-center gap-2 min-w-0">
                    <span class="relative flex size-2 shrink-0"><span class="absolute inline-flex size-full animate-ping rounded-full bg-brand-500 opacity-75"></span><span class="relative inline-flex size-2 rounded-full bg-brand-600"></span></span>
                    <span class="truncate font-semibold text-brand-900">
                        Table Tab: {{ $openOrdersCount }} {{ Str::plural('order', $openOrdersCount) }} · {{ \App\Models\Setting::money($openBillTotal) }}
                    </span>
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <a href="{{ route('customer.orders', $table) }}" class="rounded-lg bg-white px-2.5 py-1 font-bold text-brand-700 ring-1 ring-brand-200">Track</a>
                    <a href="{{ route('customer.bill', $table) }}" class="rounded-lg bg-brand-600 px-2.5 py-1 font-bold text-white">Checkout</a>
                </div>
            </div>
        </div>
    @endif

    {{-- Category tabs --}}
    <div class="sticky top-[56px] z-20 bg-cream/95 backdrop-blur">
        <div class="no-scrollbar flex gap-2 overflow-x-auto px-4 pb-3 pt-1">
            <template x-for="cat in menu" :key="cat.id">
                <button @click="jump(cat.id)"
                        class="shrink-0 rounded-full px-4 py-2 text-sm font-semibold transition"
                        :class="active === cat.id ? 'bg-brand-600 text-white shadow-sm' : 'bg-white text-stone-600 ring-1 ring-stone-200'"
                        x-text="cat.name"></button>
            </template>
        </div>
        <div class="px-4 pb-3">
            <input x-model="search" type="search" placeholder="Search dishes…" class="input rounded-full bg-white text-base sm:text-sm">
        </div>
    </div>

    <div class="space-y-7 px-4 pt-2">
        <template x-for="cat in filtered" :key="cat.id">
            <section :id="'cat-' + cat.id" class="scroll-mt-36">
                <h2 class="mb-3 font-display text-xl font-bold text-brand-800" x-text="cat.name"></h2>
                <div class="space-y-3">
                    <template x-for="item in cat.items" :key="item.id">
                        <div class="card flex gap-3 p-3" :class="!item.available && 'opacity-60'">
                            <button @click="open(item)" class="relative size-24 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-saffron-100 to-brand-100">
                                <template x-if="item.image"><img :src="item.image" :alt="item.name" class="size-full object-cover" loading="lazy"></template>
                                <template x-if="!item.image"><span class="grid size-full place-items-center text-4xl" x-text="emoji(cat.name)"></span></template>
                            </button>
                            <div class="flex min-w-0 flex-1 flex-col">
                                <button @click="open(item)" class="text-left">
                                    <div class="flex items-center gap-1.5">
                                        <span class="grid size-3.5 shrink-0 place-items-center rounded-sm border" :class="item.is_veg ? 'border-green-600' : 'border-red-600'">
                                            <span class="size-1.5 rounded-full" :class="item.is_veg ? 'bg-green-600' : 'bg-red-600'"></span>
                                        </span>
                                        <h3 class="truncate font-semibold" x-text="item.name"></h3>
                                    </div>
                                    <p class="mt-0.5 line-clamp-2 text-xs text-stone-500" x-text="item.description"></p>
                                </button>
                                <div class="mt-auto flex items-center justify-between pt-2">
                                    <span class="font-bold text-stone-900" x-text="money(item.price)"></span>
                                    <template x-if="!item.available">
                                        <span class="badge bg-stone-100 text-stone-500">Not available</span>
                                    </template>
                                    <template x-if="item.available">
                                        <div>
                                            <button x-show="!$store.cart.qty(item.id)" @click="$store.cart.add(item)" class="btn-sm rounded-lg bg-brand-50 px-5 py-1.5 text-sm font-bold text-brand-700 ring-1 ring-brand-200">ADD</button>
                                            <div x-show="$store.cart.qty(item.id)" class="flex items-center rounded-lg bg-brand-600 text-white">
                                                <button @click="$store.cart.dec(item.id)" class="px-3 py-1.5 font-bold">−</button>
                                                <span class="min-w-6 text-center text-sm font-bold" x-text="$store.cart.qty(item.id)"></span>
                                                <button @click="$store.cart.add(item)" class="px-3 py-1.5 font-bold">+</button>
                                            </div>
                                        </div>
                                    </template>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </section>
        </template>
        <p x-show="!filtered.length" class="py-10 text-center text-stone-500">No dishes found.</p>
    </div>

    {{-- Cart bar --}}
    <div x-show="$store.cart.count" x-cloak x-transition class="fixed inset-x-0 bottom-[calc(68px+env(safe-area-inset-bottom))] z-30 mx-auto max-w-md px-4">
        <button @click="cartOpen = true" class="flex w-full items-center justify-between gap-2 rounded-2xl bg-brand-700 px-4 py-3.5 text-white shadow-xl active:scale-[.99]">
            <span class="truncate text-sm"><span class="font-bold" x-text="$store.cart.count"></span> item(s) · <span class="font-bold" x-text="money($store.cart.subtotal)"></span></span>
            <span class="shrink-0 font-bold">View Cart →</span>
        </button>
    </div>

    {{-- Item detail sheet --}}
    <div x-show="item" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/50" @click.self="item=null">
        <div x-show="item" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white">
            <template x-if="item">
                <div>
                    <div class="relative h-56 bg-gradient-to-br from-saffron-100 to-brand-100">
                        <template x-if="item.image"><img :src="item.image" class="size-full object-cover"></template>
                        <template x-if="!item.image"><span class="grid size-full place-items-center text-7xl" x-text="emoji(itemCat)"></span></template>
                        <button @click="item=null" class="absolute right-3 top-3 grid size-9 place-items-center rounded-full bg-white/90 text-lg">✕</button>
                    </div>
                    <div class="p-5 pb-8">
                        <h2 class="font-display text-2xl font-bold" x-text="item.name"></h2>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <span class="badge" :class="item.is_veg ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'" x-text="item.is_veg ? 'Veg' : 'Non-veg'"></span>
                            <span x-show="item.prep_time" class="badge bg-stone-100 text-stone-700">⏱ <span x-text="item.prep_time"></span></span>
                            <span x-show="item.spice_level" class="badge bg-saffron-50 text-saffron-600">🌶 <span x-text="item.spice_level"></span></span>
                        </div>
                        <p class="mt-3 text-sm leading-relaxed text-stone-600" x-text="item.description"></p>
                        <div class="mt-6 flex items-center gap-3">
                            <span class="text-2xl font-bold" x-text="money(item.price)"></span>
                            <template x-if="item.available">
                                <div class="ml-auto flex items-center gap-3">
                                    <div class="flex items-center rounded-xl ring-1 ring-stone-200">
                                        <button @click="qty = Math.max(1, qty - 1)" class="px-4 py-2.5 text-lg font-bold">−</button>
                                        <span class="w-6 text-center font-bold" x-text="qty"></span>
                                        <button @click="qty++" class="px-4 py-2.5 text-lg font-bold">+</button>
                                    </div>
                                    <button @click="$store.cart.add(item, qty); item = null; $store.toast.show('Added to cart')" class="btn-primary py-3">Add to Cart</button>
                                </div>
                            </template>
                            <span x-show="!item.available" class="badge ml-auto bg-stone-100 py-1.5 text-stone-500">Not available right now</span>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    {{-- Cart sheet --}}
    <div x-show="cartOpen" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-black/50" @click.self="cartOpen=false">
        <div x-show="cartOpen" x-transition:enter="transition duration-200" x-transition:enter-start="translate-y-full" class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-t-3xl bg-white p-5 pb-8">
            <div class="mb-4 flex items-center justify-between">
                <h2 class="text-xl font-bold">Your Cart</h2>
                <button @click="cartOpen=false" class="text-stone-400">✕</button>
            </div>
            <div class="divide-y divide-stone-100">
                <template x-for="line in $store.cart.lines" :key="line.id">
                    <div class="py-3">
                        <div class="flex items-center gap-3">
                            <div class="min-w-0 flex-1">
                                <div class="font-semibold" x-text="line.name"></div>
                                <div class="text-xs text-stone-500" x-text="money(line.price) + ' each'"></div>
                            </div>
                            <div class="flex items-center rounded-lg bg-brand-600 text-white">
                                <button @click="$store.cart.dec(line.id)" class="px-3 py-1 font-bold">−</button>
                                <span class="min-w-5 text-center text-sm font-bold" x-text="line.qty"></span>
                                <button @click="$store.cart.add(line)" class="px-3 py-1 font-bold">+</button>
                            </div>
                            <div class="w-20 text-right font-semibold" x-text="money(line.qty * line.price)"></div>
                        </div>
                        <input x-model="line.notes" @change="$store.cart.save()" maxlength="200" placeholder="Note (e.g. less spicy)" class="mt-2 w-full rounded-lg bg-stone-50 px-3 py-1.5 text-xs outline-none focus:ring-1 focus:ring-brand-400">
                    </div>
                </template>
            </div>
            <textarea x-model="notes" rows="2" maxlength="500" placeholder="Any instructions for the kitchen?" class="input mt-3 text-base sm:text-sm"></textarea>
            <div class="mt-4 space-y-1 text-sm">
                <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span x-text="money($store.cart.subtotal)"></span></div>
                <div class="flex justify-between"><span class="text-stone-500">Tax ({{ \App\Models\Setting::get('tax_percent') }}%)</span><span x-text="money($store.cart.subtotal * taxRate)"></span></div>
                <div class="flex justify-between pt-1 text-base font-bold"><span>Order Total</span><span x-text="money($store.cart.subtotal * (1 + taxRate))"></span></div>
            </div>
            <p class="mt-2 text-center text-xs text-stone-500">Orders add to your {{ $table->name }} tab · Pay once at Checkout</p>
            <button @click="placeOrder" :disabled="placing || !$store.cart.count" class="btn-accent mt-3 w-full py-4 text-base">
                <span x-text="placing ? 'Sending to kitchen…' : @js('Place Order · '.$table->name)"></span>
            </button>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
function menuPage() {
    return {
        menu: @js($menu),
        active: null, search: '', item: null, itemCat: '', qty: 1,
        cartOpen: false, notes: '', placing: false,
        taxRate: {{ (float) \App\Models\Setting::get('tax_percent') }} / 100,
        init() {
            Alpine.store('cart').load(@js($table->code));
            // Drop cart lines whose item no longer exists / is unavailable.
            const ok = new Set(this.menu.flatMap(c => c.items.filter(i => i.available).map(i => i.id)));
            const cart = Alpine.store('cart');
            cart.lines = cart.lines.filter(l => ok.has(l.id)); cart.save();
            this.active = this.menu[0]?.id;
            const obs = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) this.active = Number(e.target.id.replace('cat-', '')); });
            }, { rootMargin: '-40% 0px -55% 0px' });
            this.$nextTick(() => document.querySelectorAll('[id^=cat-]').forEach(el => obs.observe(el)));
        },
        get filtered() {
            const q = this.search.trim().toLowerCase();
            if (!q) return this.menu;
            return this.menu.map(c => ({ ...c, items: c.items.filter(i => (i.name + ' ' + (i.description || '')).toLowerCase().includes(q)) }))
                            .filter(c => c.items.length);
        },
        jump(id) { this.active = id; document.getElementById('cat-' + id)?.scrollIntoView({ behavior: 'smooth' }); },
        open(item) {
            this.item = item; this.qty = 1;
            this.itemCat = this.menu.find(c => c.items.includes(item))?.name || '';
        },
        emoji(cat) {
            const c = (cat || '').toLowerCase();
            if (c.includes('drink') || c.includes('bever')) return '🥤';
            if (c.includes('dessert') || c.includes('sweet')) return '🍨';
            if (c.includes('start')) return '🥟';
            return '🍛';
        },
        async placeOrder() {
            this.placing = true;
            const cart = Alpine.store('cart');
            try {
                const r = await api(@js(route('customer.order.store', $table)), 'POST', {
                    items: cart.lines.map(l => ({ id: l.id, qty: l.qty, notes: l.notes || null })),
                    notes: this.notes || null,
                });
                cart.clear();
                this.cartOpen = false;
                Alpine.store('toast').show('Order #' + r.order_number + ' sent to kitchen!');
                window.location = r.redirect;
            } catch (e) {
                Alpine.store('toast').show(e.message, 'error');
                this.placing = false;
            }
        },
    };
}
</script>
@endpush

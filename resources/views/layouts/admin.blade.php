<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-800 antialiased" x-data="adminShell()" x-init="start()">
@include('partials.toast')

@php
    $links = [
        ['admin.dashboard', 'Dashboard', 'M4 13h6V4H4v9zm0 7h6v-5H4v5zm10 0h6v-9h-6v9zm0-16v5h6V4h-6z', 'admin.dashboard'],
        ['admin.orders.index', 'Orders', 'M9 5h6M9 3h6a2 2 0 012 2 2 2 0 002 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 002-2 2 2 0 012-2zM9 12h6M9 16h4', 'admin.orders.*'],
        ['admin.menu.index', 'Menu & Prices', 'M4 6h16M4 12h16M4 18h10', 'admin.menu.*'],
        ['admin.categories.index', 'Categories', 'M7 7h.01M7 3h5l8.5 8.5a2 2 0 010 2.8l-5.2 5.2a2 2 0 01-2.8 0L4 11V6a3 3 0 013-3z', 'admin.categories.*'],
        ['admin.tables.index', 'Tables & QR', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM18 18h3v3h-3z', 'admin.tables.*'],
        ['admin.staff.index', 'Staff', 'M17 20h5v-2a4 4 0 00-5-3.9M9 20H2v-2a4 4 0 015-3.9m10-6.1a3 3 0 11-6 0 3 3 0 016 0zM9 8a3 3 0 11-6 0 3 3 0 016 0z', 'admin.staff.*'],
        ['admin.sales', 'Sales', 'M3 3v18h18M7 15l4-4 3 3 5-6', 'admin.sales'],
        ['admin.payments', 'Online Payments', 'M3 7h18v10H3zM3 10h18M7 14h3', 'admin.payments'],
        ['admin.reviews', 'Reviews', 'M12 3l2.7 5.6 6.1.9-4.4 4.3 1 6.1L12 17l-5.4 2.9 1-6.1L3.2 9.5l6.1-.9L12 3z', 'admin.reviews'],
        ['admin.settings', 'Settings', 'M12 15a3 3 0 100-6 3 3 0 000 6zM19.4 15a1.7 1.7 0 00.3 1.8l.1.1a2 2 0 11-2.8 2.8l-.1-.1a1.7 1.7 0 00-1.8-.3 1.7 1.7 0 00-1 1.5V21a2 2 0 11-4 0v-.1a1.7 1.7 0 00-1.1-1.5 1.7 1.7 0 00-1.8.3l-.1.1a2 2 0 11-2.8-2.8l.1-.1a1.7 1.7 0 00.3-1.8 1.7 1.7 0 00-1.5-1H3a2 2 0 110-4h.1a1.7 1.7 0 001.5-1.1 1.7 1.7 0 00-.3-1.8l-.1-.1a2 2 0 112.8-2.8l.1.1a1.7 1.7 0 001.8.3H9a1.7 1.7 0 001-1.5V3a2 2 0 114 0v.1a1.7 1.7 0 001 1.5 1.7 1.7 0 001.8-.3l.1-.1a2 2 0 112.8 2.8l-.1.1a1.7 1.7 0 00-.3 1.8V9a1.7 1.7 0 001.5 1H21a2 2 0 110 4h-.1a1.7 1.7 0 00-1.5 1z', 'admin.settings'],
    ];
@endphp

{{-- Sidebar --}}
<aside class="fixed inset-y-0 left-0 z-50 flex w-64 -translate-x-full flex-col bg-brand-900 text-brand-100 transition-transform lg:translate-x-0"
       :class="nav && 'translate-x-0'">
    <div class="px-6 py-6">
        <div class="font-display text-xl font-bold text-white">{{ \App\Models\Setting::get('restaurant_name') }}</div>
        <div class="text-xs text-brand-200/70">Owner Dashboard</div>
    </div>
    <nav class="flex-1 space-y-0.5 overflow-y-auto px-3">
        @foreach ($links as [$route, $label, $icon, $pattern])
            <a href="{{ route($route) }}"
               class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium {{ request()->routeIs($pattern) ? 'bg-white/10 text-white' : 'text-brand-100/80 hover:bg-white/5 hover:text-white' }}">
                <svg class="size-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                <span class="flex-1">{{ $label }}</span>
                @if ($route === 'admin.orders.index')
                    <span x-show="counts.orders > 0" x-cloak x-text="counts.orders" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
                @elseif ($route === 'admin.payments')
                    <span x-show="counts.payments > 0" x-cloak x-text="counts.payments" class="grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1.5 text-[11px] font-bold text-white"></span>
                @endif
            </a>
        @endforeach
        <div class="my-3 border-t border-white/10"></div>
        <a href="{{ route('kitchen.index') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-brand-100/80 hover:bg-white/5 hover:text-white">🍳 Kitchen Display ↗</a>
        <a href="{{ route('waiter.index') }}" target="_blank" class="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm text-brand-100/80 hover:bg-white/5 hover:text-white">🧑‍🍳 Waiter Screen ↗</a>
    </nav>
    <div class="border-t border-white/10 p-4">
        <div class="text-sm font-semibold text-white">{{ auth()->user()->name }}</div>
        <div class="mb-3 text-xs text-brand-200/70">{{ auth()->user()->email }}</div>
        <form method="POST" action="{{ route('logout') }}">@csrf
            <button class="text-xs font-semibold text-saffron-400 hover:text-saffron-100">Log out</button>
        </form>
    </div>
</aside>
<div x-show="nav" x-cloak @click="nav=false" class="fixed inset-0 z-40 bg-black/40 lg:hidden"></div>

<div class="lg:pl-64">
    <header class="sticky top-0 z-30 flex items-center gap-3 border-b border-stone-200 bg-white/90 px-4 py-3 backdrop-blur sm:px-8">
        <button @click="nav=true" class="relative lg:hidden rounded-lg p-1.5 ring-1 ring-stone-200">
            <span x-show="counts.orders + counts.payments > 0" x-cloak x-text="counts.orders + counts.payments" class="absolute -right-2 -top-2 grid h-5 min-w-5 place-items-center rounded-full bg-red-500 px-1 text-[11px] font-bold text-white"></span>
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
        <h1 class="text-lg font-bold text-stone-900">{{ $title ?? 'Dashboard' }}</h1>
        <div class="ml-auto flex items-center gap-2">@yield('actions')</div>
    </header>
    <main class="p-4 sm:p-8">
        @yield('content')
    </main>
</div>
<script>
    // Sidebar notification badges: new orders / online payments since the owner last looked.
    function adminShell() {
        return {
            nav: false,
            counts: @js(\App\Http\Controllers\Admin\NotificationController::counts(auth()->user())),
            baseTitle: document.title,
            paint() {
                const n = this.counts.orders + this.counts.payments;
                document.title = (n ? '(' + n + ') ' : '') + this.baseTitle;
            },
            start() {
                this.paint();
                setInterval(async () => {
                    try {
                        const r = await api(@js(route('admin.notifications')));
                        if (r.orders > this.counts.orders) {
                            ding();
                            Alpine.store('toast').show('🔔 New order ' + (r.latest || ''));
                        } else if (r.payments > this.counts.payments) {
                            ding();
                            Alpine.store('toast').show('💳 Online payment received');
                        }
                        this.counts = r;
                        this.paint();
                    } catch (e) {}
                }, 5000);
            },
        };
    }
</script>
@stack('scripts')
</body>
</html>

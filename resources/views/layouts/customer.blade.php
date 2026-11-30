<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head')
</head>
<body class="min-h-screen bg-cream font-sans text-stone-800 antialiased">
@include('partials.toast')

<div class="mx-auto min-h-screen max-w-md bg-cream pb-[calc(6rem+env(safe-area-inset-bottom))] sm:shadow-xl">
    <header class="sticky top-0 z-30 flex items-center justify-between gap-2 bg-cream/90 px-4 py-3 backdrop-blur">
        <a href="{{ route('customer.welcome', $table) }}" class="flex min-w-0 items-center gap-2">
            @isset($back)
                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-white ring-1 ring-stone-200">
                    <svg class="size-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path d="M15 19l-7-7 7-7"/></svg>
                </span>
            @endisset
            <span class="truncate font-display text-lg font-bold text-brand-800">{{ \App\Models\Setting::get('restaurant_name') }}</span>
        </a>
        <span class="badge shrink-0 bg-brand-600 px-3 py-1 text-white">{{ $table->name }}</span>
    </header>

    <main>
        @yield('content')
    </main>
</div>

{{-- Bottom navigation --}}
<nav class="fixed inset-x-0 bottom-0 z-40 mx-auto max-w-md border-t border-stone-200 bg-white/95 backdrop-blur pb-[env(safe-area-inset-bottom)]">
    @php
        $activeOrdersCount = $table->openOrders()->where('status', '!=', 'served')->count();
        $nav = [
            ['customer.welcome', 'Home', 'M3 12l9-9 9 9M5 10v10h14V10'],
            ['customer.menu', 'Menu', 'M4 6h16M4 12h16M4 18h10'],
            ['customer.orders', 'Orders', 'M9 5h6M9 3h6a2 2 0 012 2v0a2 2 0 002 2v12a2 2 0 01-2 2H7a2 2 0 01-2-2V7a2 2 0 002-2v0a2 2 0 012-2z'],
            ['customer.bill', 'Checkout', 'M9 14l6-6M9.5 8.5h.01M14.5 13.5h.01M5 21V5a2 2 0 012-2h10a2 2 0 012 2v16l-3.5-2-3.5 2-3.5-2L5 21z'],
        ];
    @endphp
    <div class="grid grid-cols-4">
        @foreach ($nav as [$route, $label, $icon])
            @php $active = request()->routeIs($route) || ($route === 'customer.orders' && request()->routeIs('customer.order.show')); @endphp
            <a href="{{ route($route, $table) }}" class="relative flex flex-col items-center gap-0.5 py-2.5 text-[11px] font-semibold {{ $active ? 'text-brand-600' : 'text-stone-400' }}">
                <span class="relative">
                    <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24"><path d="{{ $icon }}"/></svg>
                    @if ($route === 'customer.orders' && $activeOrdersCount > 0)
                        <span class="absolute -right-2 -top-1 grid h-4 min-w-4 place-items-center rounded-full bg-saffron-500 px-1 text-[10px] font-bold text-white">{{ $activeOrdersCount }}</span>
                    @endif
                </span>
                {{ $label }}
            </a>
        @endforeach
    </div>
</nav>
@stack('scripts')
</body>
</html>

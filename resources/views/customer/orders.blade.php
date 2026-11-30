@extends('layouts.customer', ['title' => 'My orders', 'back' => true])

@section('content')
<div class="px-4">
    <h1 class="mb-4 font-display text-2xl font-bold text-brand-800">Your orders</h1>

    @forelse ($orders as $order)
        @php
            $colors = ['received' => 'bg-sky-50 text-sky-700', 'preparing' => 'bg-saffron-50 text-saffron-600', 'ready' => 'bg-brand-50 text-brand-700', 'served' => 'bg-stone-100 text-stone-600', 'cancelled' => 'bg-red-50 text-red-600'];
        @endphp
        <a href="{{ route('customer.order.show', [$table, $order]) }}" class="card mb-3 block p-4">
            <div class="flex items-center justify-between">
                <span class="font-bold">#{{ $order->order_number }}</span>
                <span class="badge {{ $colors[$order->status] ?? '' }}">{{ $order->status_label }}</span>
            </div>
            <p class="mt-1 line-clamp-1 text-sm text-stone-500">{{ $order->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</p>
            <div class="mt-2 flex justify-between text-sm">
                <span class="text-stone-400">{{ $order->created_at->format('h:i A') }}</span>
                <span class="font-semibold">{{ \App\Models\Setting::money($order->total) }}</span>
            </div>
        </a>
    @empty
        <div class="card p-8 text-center">
            <div class="text-5xl">🍽️</div>
            <p class="mt-3 text-stone-500">No orders yet.</p>
            <a href="{{ route('customer.menu', $table) }}" class="btn-primary mt-4">Browse the menu</a>
        </div>
    @endforelse
</div>
@endsection

@extends('layouts.admin', ['title' => 'Order #'.$order->order_number])

@section('actions')
    <a href="{{ route('admin.orders.index') }}" class="btn-light btn-sm">← Orders</a>
    <button onclick="window.print()" class="btn-light btn-sm">🖨 Print</button>
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp
<div class="grid gap-6 lg:grid-cols-3">
    <div class="card p-6 lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
                <div class="text-2xl font-bold">#{{ $order->order_number }} · {{ $order->diningTable->name }}</div>
                <div class="text-sm text-stone-500">{{ $order->created_at->format('d M Y, h:i A') }}</div>
            </div>
            <div class="flex gap-2"><x-status :status="$order->status" /><x-status :status="$order->payment_status" /></div>
        </div>
        <table class="table-basic mt-5">
            <thead><tr><th>Item</th><th>Qty</th><th>Price</th><th class="text-right">Total</th></tr></thead>
            <tbody>
            @foreach ($order->items as $i)
                <tr>
                    <td>{{ $i->name }} @if($i->notes)<div class="text-xs italic text-stone-500">“{{ $i->notes }}”</div>@endif</td>
                    <td>{{ $i->quantity }}</td>
                    <td>{{ $m($i->price) }}</td>
                    <td class="text-right">{{ $m($i->line_total) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <div class="ml-auto mt-4 w-64 space-y-1 text-sm">
            <div class="flex justify-between"><span class="text-stone-500">Subtotal</span><span>{{ $m($order->subtotal) }}</span></div>
            <div class="flex justify-between"><span class="text-stone-500">Tax</span><span>{{ $m($order->tax) }}</span></div>
            <div class="flex justify-between border-t pt-2 text-lg font-bold"><span>Total</span><span>{{ $m($order->total) }}</span></div>
        </div>
        @if ($order->notes)
            <div class="mt-4 rounded-xl bg-saffron-50 p-3 text-sm"><b>Customer note:</b> {{ $order->notes }}</div>
        @endif
    </div>

    <div class="space-y-6">
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Status</h3>
            <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="flex gap-2">
                @csrf
                <select name="status" class="input">
                    @foreach (\App\Models\Order::STATUSES as $k => $v)
                        <option value="{{ $k }}" @selected($order->status === $k)>{{ $v }}</option>
                    @endforeach
                </select>
                <button class="btn-primary">Update</button>
            </form>
            <ol class="mt-4 space-y-1 text-sm text-stone-600">
                <li>📝 Received: {{ $order->created_at->format('h:i A') }}</li>
                <li>👨‍🍳 Preparing: {{ $order->preparing_at?->format('h:i A') ?? '–' }}</li>
                <li>🔔 Ready: {{ $order->ready_at?->format('h:i A') ?? '–' }}</li>
                <li>🍽️ Served: {{ $order->served_at?->format('h:i A') ?? '–' }}</li>
            </ol>
        </div>
        <div class="card p-5">
            <h3 class="mb-3 font-bold">Payment</h3>
            @if ($order->payment_status === 'paid')
                <p class="text-sm">✅ Paid via <b>{{ \App\Models\Order::PAYMENT_METHODS[$order->payment_method] ?? $order->payment_method }}</b> at {{ $order->paid_at?->format('h:i A') }}</p>
            @else
                <form method="POST" action="{{ route('admin.orders.paid', $order) }}" class="space-y-2">
                    @csrf
                    <select name="method" class="input">
                        @foreach (\App\Models\Order::PAYMENT_METHODS as $k => $v)
                            <option value="{{ $k }}" @selected($order->payment_method === $k)>{{ $v }}</option>
                        @endforeach
                    </select>
                    <button class="btn-primary w-full">Mark as paid</button>
                </form>
            @endif
        </div>
    </div>
</div>
@endsection

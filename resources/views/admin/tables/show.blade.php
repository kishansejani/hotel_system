@extends('layouts.admin', ['title' => $table->name])

@section('actions')
    <a href="{{ route('admin.tables.index') }}" class="btn-light btn-sm">← Tables</a>
@endsection

@section('content')
<div class="card overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Order</th><th>Items</th><th>Status</th><th>Payment</th><th>Total</th><th>Time</th></tr></thead>
        <tbody>
        @forelse ($table->orders as $o)
            <tr>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700">#{{ $o->order_number }}</a></td>
                <td class="max-w-xs truncate text-stone-600">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</td>
                <td><x-status :status="$o->status" /></td>
                <td><x-status :status="$o->payment_status" /></td>
                <td>{{ \App\Models\Setting::money($o->total) }}</td>
                <td class="text-stone-500">{{ $o->created_at->format('d M, h:i A') }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-8 text-center text-stone-500">No orders for this table yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection

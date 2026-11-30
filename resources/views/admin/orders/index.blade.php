@extends('layouts.admin', ['title' => 'Orders'])

@section('content')
<form method="GET" class="mb-4 flex flex-wrap gap-2">
    <select name="status" class="input w-40" onchange="this.form.submit()">
        <option value="">All statuses</option>
        @foreach (\App\Models\Order::STATUSES as $k => $v)
            <option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <select name="payment" class="input w-40" onchange="this.form.submit()">
        <option value="">Any payment</option>
        @foreach (['unpaid' => 'Unpaid', 'requested' => 'Bill requested', 'paid' => 'Paid'] as $k => $v)
            <option value="{{ $k }}" @selected(request('payment') === $k)>{{ $v }}</option>
        @endforeach
    </select>
    <select name="table" class="input w-36" onchange="this.form.submit()">
        <option value="">All tables</option>
        @foreach ($tables as $t)
            <option value="{{ $t->id }}" @selected(request('table') == $t->id)>{{ $t->name }}</option>
        @endforeach
    </select>
    <input type="date" name="date" value="{{ request('date') }}" class="input w-44" onchange="this.form.submit()">
    @if (request()->hasAny(['status', 'payment', 'table', 'date']))
        <a href="{{ route('admin.orders.index') }}" class="btn-light">Clear</a>
    @endif
</form>

<div x-data="liveOrders({{ (int) \App\Models\Order::max('id') }})" x-init="start()">
    <div x-show="newCount" x-cloak class="mb-3 flex items-center justify-between rounded-xl bg-saffron-50 px-4 py-2.5 text-sm ring-1 ring-saffron-100">
        <span class="font-semibold text-saffron-600" x-text="'New orders arrived'"></span>
        <button onclick="location.reload()" class="btn-accent btn-sm">Refresh</button>
    </div>
</div>

<div class="card overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Order</th><th>Table</th><th>Items</th><th>Status</th><th>Payment</th><th>Total</th><th>Time</th><th></th></tr></thead>
        <tbody>
        @forelse ($orders as $o)
            <tr>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700">#{{ $o->order_number }}</a></td>
                <td>{{ $o->diningTable->name }}</td>
                <td class="max-w-[260px] truncate text-stone-600">{{ $o->items->map(fn($i) => $i->quantity.'× '.$i->name)->implode(', ') }}</td>
                <td>
                    <form method="POST" action="{{ route('admin.orders.status', $o) }}">
                        @csrf
                        <select name="status" onchange="this.form.submit()" class="rounded-lg border-0 bg-stone-50 py-1 pl-2 pr-7 text-xs font-semibold ring-1 ring-stone-200">
                            @foreach (\App\Models\Order::STATUSES as $k => $v)
                                <option value="{{ $k }}" @selected($o->status === $k)>{{ $v }}</option>
                            @endforeach
                        </select>
                    </form>
                </td>
                <td>
                    <x-status :status="$o->payment_status" />
                    @if ($o->payment_method)<div class="mt-0.5 text-[11px] text-stone-500">{{ \App\Models\Order::PAYMENT_METHODS[$o->payment_method] ?? $o->payment_method }}</div>@endif
                </td>
                <td class="font-semibold">{{ \App\Models\Setting::money($o->total) }}</td>
                <td class="whitespace-nowrap text-stone-500">{{ $o->created_at->format('d M, h:i A') }}</td>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="btn-light btn-sm">View</a></td>
            </tr>
        @empty
            <tr><td colspan="8" class="py-10 text-center text-stone-500">No orders found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $orders->links() }}</div>
@endsection

@push('scripts')
<script>
function liveOrders(latest) {
    return {
        newCount: 0,
        start() {
            setInterval(async () => {
                try {
                    const r = await api(@js(route('admin.orders.feed')));
                    if (r.latest_id > latest) { this.newCount = r.latest_id - latest; ding(); latest = r.latest_id; }
                } catch (e) {}
            }, 8000);
        },
    };
}
</script>
@endpush

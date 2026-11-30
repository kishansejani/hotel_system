@extends('layouts.admin', ['title' => 'Sales'])

@section('actions')
    @foreach ([7, 14, 30, 90] as $d)
        <a href="{{ route('admin.sales', ['days' => $d]) }}" class="btn-sm btn {{ $days === $d ? 'bg-brand-600 text-white' : 'bg-white ring-1 ring-stone-200' }}">{{ $d }}d</a>
    @endforeach
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="card p-5">
        <div class="text-sm text-stone-500">Sales · last {{ $days }} days</div>
        <div class="mt-1 text-2xl font-bold">{{ $m($total) }}</div>
        @if (! is_null($growth))
            <div class="mt-1 text-sm font-semibold {{ $growth >= 0 ? 'text-green-600' : 'text-red-600' }}">{{ $growth >= 0 ? '▲' : '▼' }} {{ abs($growth) }}% growth</div>
        @endif
    </div>
    <div class="card p-5"><div class="text-sm text-stone-500">Previous {{ $days }} days</div><div class="mt-1 text-2xl font-bold">{{ $m($previous) }}</div></div>
    <div class="card p-5"><div class="text-sm text-stone-500">Orders</div><div class="mt-1 text-2xl font-bold">{{ $orders }}</div></div>
    <div class="card p-5"><div class="text-sm text-stone-500">Average order</div><div class="mt-1 text-2xl font-bold">{{ $m($avgOrder) }}</div></div>
</div>

<div class="card mt-6 p-6">
    <h3 class="font-bold">Daily sales</h3>
    <div class="mt-4 h-72"><canvas id="daily"></canvas></div>
</div>

<div class="mt-6 grid gap-6 lg:grid-cols-3">
    <div class="card overflow-hidden lg:col-span-2">
        <h3 class="px-5 pt-5 font-bold">Top items</h3>
        <table class="table-basic mt-3">
            <thead><tr><th>#</th><th>Item</th><th>Qty sold</th><th class="text-right">Revenue</th></tr></thead>
            <tbody>
            @foreach ($topItems as $i => $t)
                <tr><td class="text-stone-400">{{ $i + 1 }}</td><td class="font-medium">{{ $t->name }}</td><td>{{ $t->qty }}</td><td class="text-right">{{ $m($t->revenue) }}</td></tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="space-y-6">
        <div class="card p-5">
            <h3 class="font-bold">Payments received</h3>
            @forelse ($byMethod as $b)
                <div class="mt-2 flex justify-between text-sm">
                    <span>{{ \App\Models\Order::PAYMENT_METHODS[$b->payment_method] ?? ($b->payment_method ?: 'Other') }} ({{ $b->c }})</span>
                    <span class="font-semibold">{{ $m($b->total) }}</span>
                </div>
            @empty
                <p class="mt-2 text-sm text-stone-500">No payments yet.</p>
            @endforelse
        </div>
        <div class="card p-5">
            <h3 class="font-bold">📲 WhatsApp daily report</h3>
            <pre class="mt-3 whitespace-pre-wrap rounded-xl bg-[#e7f8e0] p-3 font-sans text-sm text-stone-800">{{ $todayText }}</pre>
            <p class="mt-2 text-xs text-stone-500">Sent automatically every night at 11 PM (needs <code>php artisan schedule:work</code>).</p>
            <form method="POST" action="{{ route('admin.sales.send') }}" class="mt-3">@csrf
                <button class="btn-primary btn-sm w-full">Send now</button>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const d = @js($daily);
    new Chart(document.getElementById('daily'), {
        data: {
            labels: d.map(x => x.label),
            datasets: [
                { type: 'bar', label: 'Sales', data: d.map(x => x.total), backgroundColor: '#2f8a57', borderRadius: 5, yAxisID: 'y', maxBarThickness: 36 },
                { type: 'line', label: 'Orders', data: d.map(x => x.orders), borderColor: '#ee8c10', backgroundColor: '#ee8c10', tension: .35, yAxisID: 'y1', pointRadius: 2 },
            ],
        },
        options: {
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            plugins: { tooltip: { callbacks: { label: c => c.dataset.label + ': ' + (c.datasetIndex === 0 ? money(c.raw) : c.raw) } } },
            scales: {
                y: { beginAtZero: true, ticks: { callback: v => money(v) } },
                y1: { beginAtZero: true, position: 'right', grid: { display: false } },
                x: { grid: { display: false } },
            },
        },
    });
});
</script>
@endpush

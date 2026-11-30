@extends('layouts.admin', ['title' => 'Dashboard'])

@section('actions')
    <a href="{{ route('admin.tables.print') }}" target="_blank" class="btn-light btn-sm">🖨 Print QR codes</a>
@endsection

@section('content')
@php $m = fn ($v) => \App\Models\Setting::money($v); @endphp

{{-- Stats --}}
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    @foreach ([
        ['Orders today', $stats['orders_today'], '🧾', route('admin.orders.index', ['date' => today()->toDateString()])],
        ['Tables', $stats['tables'], '🪑', route('admin.tables.index')],
        ['Staff', $stats['staff'], '👥', route('admin.staff.index')],
        ['Menu items', $stats['menu_items'], '🍛', route('admin.menu.index')],
    ] as [$label, $value, $icon, $href])
        <a href="{{ $href }}" class="card flex items-center gap-4 p-5 hover:ring-brand-200">
            <span class="grid size-12 place-items-center rounded-xl bg-brand-50 text-2xl">{{ $icon }}</span>
            <div>
                <div class="text-2xl font-bold text-stone-900">{{ $value }}</div>
                <div class="text-sm text-stone-500">{{ $label }}</div>
            </div>
        </a>
    @endforeach
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    {{-- Sales chart --}}
    <div class="card p-6 xl:col-span-2">
        <div class="flex flex-wrap items-end justify-between gap-2">
            <div>
                <div class="text-sm text-stone-500">Today's sales</div>
                <div class="text-3xl font-bold">{{ $m($todaySales) }}</div>
            </div>
            @if (! is_null($growth))
                <span class="badge {{ $growth >= 0 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-600' }} text-sm">
                    {{ $growth >= 0 ? '▲' : '▼' }} {{ abs($growth) }}% vs yesterday (same time)
                </span>
            @endif
        </div>
        <div class="mt-4 h-64"><canvas id="salesChart"></canvas></div>
        <a href="{{ route('admin.sales') }}" class="mt-2 inline-block text-sm font-semibold text-brand-600">Full sales report →</a>
    </div>

    {{-- Side panel --}}
    <div class="space-y-6">
        <div class="card p-5">
            <h3 class="font-bold">Quick look</h3>
            <dl class="mt-3 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Average rating</dt><dd class="font-semibold">⭐ {{ $avgRating ?: '–' }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Items switched off</dt><dd class="font-semibold">{{ $unavailable }}</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Live orders</dt><dd class="font-semibold">{{ $liveOrders->count() }}</dd></div>
            </dl>
        </div>
        <div class="card p-5">
            <h3 class="font-bold">⚠️ Low stock</h3>
            @forelse ($lowStock as $item)
                <div class="mt-2 flex justify-between text-sm"><span>{{ $item->name }}</span><span class="font-semibold text-red-600">{{ $item->stock }} left</span></div>
            @empty
                <p class="mt-2 text-sm text-stone-500">All good.</p>
            @endforelse
        </div>
        <div class="card p-5">
            <h3 class="font-bold">🔥 Top items (7 days)</h3>
            @foreach ($topItems as $t)
                <div class="mt-2 flex justify-between text-sm"><span>{{ $t->name }}</span><span class="text-stone-500">{{ $t->qty }} sold</span></div>
            @endforeach
        </div>
    </div>
</div>

{{-- Live orders --}}
<div class="card mt-6 overflow-hidden">
    <div class="flex items-center justify-between px-5 py-4">
        <h3 class="font-bold">Live orders</h3>
        <a href="{{ route('admin.orders.index') }}" class="text-sm font-semibold text-brand-600">All orders →</a>
    </div>
    <div class="overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Order</th><th>Table</th><th>Status</th><th>Total</th><th>Time</th></tr></thead>
        <tbody>
        @forelse ($liveOrders as $o)
            <tr>
                <td><a href="{{ route('admin.orders.show', $o) }}" class="font-semibold text-brand-700">#{{ $o->order_number }}</a></td>
                <td>{{ $o->diningTable->name }}</td>
                <td><x-status :status="$o->status" /></td>
                <td>{{ $m($o->total) }}</td>
                <td class="text-stone-500">{{ $o->created_at->diffForHumans() }}</td>
            </tr>
        @empty
            <tr><td colspan="5" class="py-8 text-center text-stone-500">No live orders right now.</td></tr>
        @endforelse
        </tbody>
    </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const d = @js($daily);
    new Chart(document.getElementById('salesChart'), {
        type: 'bar',
        data: {
            labels: d.map(x => x.label),
            datasets: [{ label: 'Sales', data: d.map(x => x.total), backgroundColor: '#2f8a57', borderRadius: 6, maxBarThickness: 42 }],
        },
        options: {
            maintainAspectRatio: false,
            plugins: { legend: { display: false }, tooltip: { callbacks: { label: c => money(c.raw) } } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => money(v) } }, x: { grid: { display: false } } },
        },
    });
    setTimeout(() => location.reload(), 60000); // refresh live data every minute
});
</script>
@endpush

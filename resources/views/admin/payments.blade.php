@extends('layouts.admin', ['title' => 'Online Payments'])

@section('content')
<div class="mb-6 grid gap-4 md:grid-cols-3">
    <div class="card p-5">
        <div class="text-sm text-stone-500">Razorpay</div>
        @if ($enabled)
            <div class="mt-1 text-lg font-bold text-brand-700">✅ Connected</div>
            <div class="text-xs text-stone-500">Mode: {{ str_starts_with(config('services.razorpay.key_id'), 'rzp_live') ? 'LIVE' : 'TEST' }}</div>
        @else
            <div class="mt-1 text-lg font-bold text-amber-700">⚠️ Not set up</div>
            <div class="text-xs text-stone-500">Add RAZORPAY_KEY_ID &amp; RAZORPAY_KEY_SECRET in .env</div>
        @endif
    </div>
    <div class="card p-5">
        <div class="text-sm text-stone-500">Received online today</div>
        <div class="mt-1 text-2xl font-bold">{{ \App\Models\Setting::money($todayTotal) }}</div>
    </div>
    <div class="card p-5">
        <div class="text-sm text-stone-500">Webhook URL (paste in Razorpay)</div>
        <code class="mt-1 block break-all text-xs">{{ $webhookUrl }}</code>
        <div class="mt-1 text-xs text-stone-500">Events: payment.captured, payment.failed, order.paid</div>
    </div>
</div>

<div class="card overflow-x-auto">
    <table class="table-basic">
        <thead><tr><th>Date</th><th>Table</th><th>Amount</th><th>Status</th><th>Method</th><th>Razorpay IDs</th></tr></thead>
        <tbody>
        @forelse ($payments as $p)
            <tr>
                <td class="whitespace-nowrap text-stone-500">{{ $p->created_at->format('d M, h:i A') }}</td>
                <td>{{ $p->diningTable?->name }}</td>
                <td class="font-semibold">{{ \App\Models\Setting::money($p->amount) }}</td>
                <td>
                    <span class="badge {{ ['paid' => 'bg-brand-50 text-brand-700', 'failed' => 'bg-red-50 text-red-600'][$p->status] ?? 'bg-stone-100 text-stone-600' }}">
                        {{ ['created' => 'Started', 'paid' => 'Paid', 'failed' => 'Failed'][$p->status] ?? $p->status }}
                    </span>
                    @if ($p->error)<div class="mt-0.5 text-[11px] text-red-600">{{ $p->error }}</div>@endif
                </td>
                <td class="uppercase text-stone-600">{{ $p->method ?? '–' }}</td>
                <td class="font-mono text-[11px] text-stone-500">{{ $p->provider_order_id }}<br>{{ $p->provider_payment_id }}</td>
            </tr>
        @empty
            <tr><td colspan="6" class="py-10 text-center text-stone-500">No online payments yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-4">{{ $payments->links() }}</div>
@endsection

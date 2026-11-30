@props(['status'])
@php
    $map = [
        'received' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'preparing' => 'bg-saffron-50 text-saffron-600 ring-saffron-100',
        'ready' => 'bg-green-50 text-green-700 ring-green-200',
        'served' => 'bg-stone-100 text-stone-600 ring-stone-200',
        'cancelled' => 'bg-red-50 text-red-600 ring-red-200',
        'unpaid' => 'bg-stone-100 text-stone-600 ring-stone-200',
        'requested' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'paid' => 'bg-brand-50 text-brand-700 ring-brand-200',
    ];
    $label = \App\Models\Order::STATUSES[$status] ?? ucfirst($status);
@endphp
<span {{ $attributes->class(['badge ring-1', $map[$status] ?? 'bg-stone-100 text-stone-600 ring-stone-200']) }}>{{ $label }}</span>

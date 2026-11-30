<!DOCTYPE html>
<html lang="en">
<head>
    @include('partials.head', ['title' => 'Print QR codes'])
    <style>
        @page { size: A4; margin: 12mm; }
        @media print { .no-print { display: none !important; } body { background: #fff !important; } }
        .qr svg { width: 100%; height: auto; }
    </style>
</head>
<body class="bg-stone-100 font-sans">
<div class="no-print sticky top-0 flex items-center justify-between bg-white px-6 py-3 shadow">
    <span class="font-semibold">{{ $tables->count() }} table cards</span>
    <button onclick="window.print()" class="btn-primary">🖨 Print</button>
</div>
<div class="mx-auto grid max-w-4xl grid-cols-2 gap-6 p-6 print:p-0">
    @foreach ($tables as $t)
        <div class="break-inside-avoid rounded-3xl border-2 border-brand-700 bg-white p-6 text-center">
            <div class="font-display text-2xl font-bold text-brand-800">{{ \App\Models\Setting::get('restaurant_name') }}</div>
            <div class="mt-1 text-sm font-semibold uppercase tracking-widest text-saffron-600">Scan · Order · Enjoy</div>
            <div class="qr mx-auto my-4 w-52">{!! $qr->inline($t->url, 400) !!}</div>
            <div class="font-display text-4xl font-bold text-stone-900">{{ $t->name }}</div>
            <div class="mt-2 text-xs text-stone-500">Scan with your phone camera to see the menu & order. No app needed.</div>
        </div>
    @endforeach
</div>
</body>
</html>

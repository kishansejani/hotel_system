@extends('layouts.admin', ['title' => 'Settings'])

@section('content')
<form method="POST" action="{{ route('admin.settings.update') }}" class="mx-auto max-w-3xl space-y-6">
    @csrf @method('PUT')

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">Restaurant</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Restaurant name</label><input name="restaurant_name" value="{{ old('restaurant_name', $settings['restaurant_name']) }}" required class="input"></div>
            <div><label class="label">Welcome headline</label><input name="restaurant_tagline" value="{{ old('restaurant_tagline', $settings['restaurant_tagline']) }}" class="input"></div>
            <div><label class="label">Currency symbol</label><input name="currency" value="{{ old('currency', $settings['currency']) }}" required class="input"></div>
            <div><label class="label">Tax %</label><input name="tax_percent" type="number" step="0.01" min="0" value="{{ old('tax_percent', $settings['tax_percent']) }}" required class="input"></div>
        </div>
    </div>

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">📱 QR code address</h3>
        <div>
            <label class="label">Address customers' phones can open</label>
            <input name="public_url" type="url" value="{{ old('public_url', $settings['public_url']) }}" class="input" placeholder="https://yourrestaurant.com  or  http://192.168.1.42:8000">
        </div>
        <p class="text-xs text-stone-500">
            This address is printed inside every table QR code. <b>*.test</b> addresses only work on this computer, so phones show "copy text" when they scan them.
            Use your live domain, or this PC's WiFi address while testing. After changing it, <a href="{{ route('admin.tables.print') }}" target="_blank" class="font-semibold text-brand-600 underline">print the QR codes again</a>.
        </p>
        <p class="text-xs text-stone-500">Table 05 QR now opens: <code>{{ \App\Models\DiningTable::first()?->url }}</code></p>
    </div>

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">📶 Guest WiFi</h3>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Network name</label><input name="wifi_name" value="{{ old('wifi_name', $settings['wifi_name']) }}" class="input"></div>
            <div><label class="label">Password</label><input name="wifi_password" value="{{ old('wifi_password', $settings['wifi_password']) }}" class="input"></div>
        </div>
    </div>

    <div class="card space-y-4 p-6">
        <h3 class="font-bold">⭐ Reviews & 📲 Alerts</h3>
        <div><label class="label">Google review link</label><input name="google_review_url" type="url" value="{{ old('google_review_url', $settings['google_review_url']) }}" class="input" placeholder="https://g.page/r/…/review"></div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div><label class="label">Owner WhatsApp number</label><input name="owner_whatsapp" value="{{ old('owner_whatsapp', $settings['owner_whatsapp']) }}" placeholder="919876543210" class="input"></div>
            <div><label class="label">Low-stock alert at (portions)</label><input name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', $settings['low_stock_threshold']) }}" class="input"></div>
        </div>
        <p class="text-xs text-stone-500">Alerts (new order, low stock, daily report) are written to <code>storage/logs/whatsapp.log</code>. Add <code>WHATSAPP_TOKEN</code> and <code>WHATSAPP_PHONE_ID</code> to <code>.env</code> to send them on WhatsApp.</p>
    </div>

    <div class="flex justify-end"><button class="btn-primary">Save settings</button></div>
</form>
@endsection

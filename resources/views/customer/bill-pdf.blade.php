<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Bill Receipt - {{ $table->name }}</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            color: #292524;
            font-size: 13px;
            line-height: 1.5;
            margin: 0;
            padding: 24px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #1f6f43;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .restaurant-name {
            font-size: 22px;
            font-weight: bold;
            color: #12432a;
            margin: 0;
        }
        .tagline {
            font-size: 11px;
            color: #78716c;
            margin: 4px 0 0;
        }
        .meta-table {
            width: 100%;
            margin-bottom: 18px;
            border-collapse: collapse;
        }
        .meta-table td {
            padding: 4px 0;
            vertical-align: top;
        }
        .meta-right {
            text-align: right;
        }
        .badge-paid {
            display: inline-block;
            background: #eef7f1;
            color: #185836;
            border: 1px solid #acd8bb;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .badge-pending {
            display: inline-block;
            background: #fff7eb;
            color: #cc6f06;
            border: 1px solid #ffe9c7;
            padding: 2px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        .items-table th {
            background: #f5f5f4;
            color: #57534e;
            text-transform: uppercase;
            font-size: 10px;
            letter-spacing: 0.5px;
            padding: 8px 10px;
            text-align: left;
            border-bottom: 1px solid #d6d3d1;
        }
        .items-table td {
            padding: 9px 10px;
            border-bottom: 1px dashed #e7e5e4;
        }
        .num {
            text-align: right;
            white-space: nowrap;
        }
        .totals {
            width: 260px;
            margin-left: auto;
            border-collapse: collapse;
        }
        .totals td {
            padding: 5px 0;
        }
        .totals .grand td {
            border-top: 2px solid #292524;
            padding-top: 8px;
            font-size: 16px;
            font-weight: bold;
            color: #12432a;
        }
        .footer {
            margin-top: 32px;
            padding-top: 12px;
            border-top: 1px solid #e7e5e4;
            text-align: center;
            font-size: 11px;
            color: #78716c;
        }
    </style>
</head>
<body>
    <div class="header">
        <p class="restaurant-name">{{ $restaurantName }}</p>
        @if ($restaurantTagline)
            <p class="tagline">{{ $restaurantTagline }}</p>
        @endif
    </div>

    <table class="meta-table">
        <tr>
            <td>
                <strong>Table:</strong> {{ $table->name }}<br>
                <strong>Orders:</strong> {{ $bill['orders']->pluck('order_number')->map(fn($n) => '#'.$n)->implode(', ') }}
            </td>
            <td class="meta-right">
                <strong>Date:</strong> {{ ($bill['payment']?->paid_at ?? now())->format('d M Y, h:i A') }}<br>
                <strong>Status:</strong>
                @if ($bill['payment_status'] === 'paid')
                    <span class="badge-paid">PAID</span>
                @else
                    <span class="badge-pending">{{ strtoupper($bill['payment_status']) }}</span>
                @endif
            </td>
        </tr>
        @if ($bill['payment']?->provider_payment_id)
            <tr>
                <td colspan="2" style="padding-top: 6px; font-size: 11px; color: #57534e;">
                    <strong>Payment ID:</strong> {{ $bill['payment']->provider_payment_id }}
                    @if ($bill['payment']->method)
                        &nbsp;·&nbsp; <strong>Method:</strong> {{ strtoupper($bill['payment']->method) }}
                    @endif
                </td>
            </tr>
        @endif
    </table>

    <table class="items-table">
        <thead>
            <tr>
                <th>Item</th>
                <th class="num">Qty</th>
                <th class="num">Rate</th>
                <th class="num">Amount</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($bill['lines'] as $line)
                <tr>
                    <td>{{ $line['name'] }}</td>
                    <td class="num">{{ $line['qty'] }}</td>
                    <td class="num">{{ \App\Models\Setting::money($line['price']) }}</td>
                    <td class="num">{{ \App\Models\Setting::money($line['total']) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr>
            <td>Subtotal</td>
            <td class="num">{{ \App\Models\Setting::money($bill['subtotal']) }}</td>
        </tr>
        <tr>
            <td>Tax ({{ rtrim(rtrim(number_format($bill['tax_percent'], 2), '0'), '.') }}%)</td>
            <td class="num">{{ \App\Models\Setting::money($bill['tax']) }}</td>
        </tr>
        <tr class="grand">
            <td>Total</td>
            <td class="num">{{ \App\Models\Setting::money($bill['total']) }}</td>
        </tr>
    </table>

    <div class="footer">
        Thank you for dining with {{ $restaurantName }}! Please visit again.
    </div>
</body>
</html>

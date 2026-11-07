@php
    use App\Enums\ShippingZone;
    use App\Models\Setting;
    use App\Support\Money;

    $zone = ShippingZone::tryFrom((string) $order->shipping_zone);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Invoice {{ $order->order_number }}</title>
<style>
    * { box-sizing: border-box; }
    body { margin: 0; font: 14px/1.5 Inter, 'Segoe UI', 'Hind Siliguri', Arial, sans-serif; color: #1a1c20; background: #f4f4f2; }
    .sheet { max-width: 760px; margin: 24px auto; background: #fff; padding: 40px; border: 1px solid #e7e5e1; }
    .head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; padding-bottom: 20px; border-bottom: 2px solid #1a1c20; }
    .head img { height: 44px; width: auto; }
    .head .meta { text-align: right; }
    .head h1 { margin: 0 0 4px; font-size: 22px; letter-spacing: .02em; }
    .muted { color: #6b717c; }
    .parties { display: grid; grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); gap: 24px; margin: 24px 0; }
    .parties h2 { font-size: 11px; text-transform: uppercase; letter-spacing: .08em; color: #6b717c; margin: 0 0 6px; }
    .parties p { margin: 0; overflow-wrap: anywhere; }
    table { width: 100%; border-collapse: collapse; }
    th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .06em; color: #6b717c; border-bottom: 1px solid #cdc9c2; padding: 8px 6px; }
    td { padding: 10px 6px; border-bottom: 1px solid #e7e5e1; vertical-align: top; }
    .num { text-align: right; white-space: nowrap; font-variant-numeric: tabular-nums; }
    tfoot td { border: 0; padding: 4px 6px; }
    tfoot .due td { border-top: 2px solid #1a1c20; padding-top: 10px; font-size: 16px; font-weight: 700; }
    .foot { margin-top: 40px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; font-size: 12px; }
    .actions { max-width: 760px; margin: 0 auto; text-align: right; padding: 0 0 24px; }
    .actions button { font: inherit; padding: 8px 16px; border: 1px solid #d9480f; background: #d9480f; color: #fff; border-radius: 6px; cursor: pointer; }
    @media (max-width: 600px) { .sheet { padding: 20px; margin: 0; border: 0; } .parties { grid-template-columns: minmax(0, 1fr); } .head .meta { text-align: left; } }
    @media print { body { background: #fff; } .sheet { margin: 0; border: 0; padding: 0; } .actions { display: none; } }
</style>
</head>
<body>
<div class="sheet">
    <div class="head">
        <div>
            <img src="{{ asset(Setting::get('logo', 'images/logo/rev-auto-bd.png')) }}" alt="{{ Setting::get('site_name', config('app.name')) }}">
            <div class="muted" style="margin-top:8px;max-width:36ch">{{ Setting::get('address') }}</div>
            <div class="muted">{{ Setting::get('hotline') }}{{ Setting::get('email') ? ', '.Setting::get('email') : '' }}</div>
        </div>
        <div class="meta">
            <h1>INVOICE</h1>
            <div><strong>{{ $order->order_number }}</strong></div>
            <div class="muted">{{ $order->created_at->format('d M Y, h:i A') }}</div>
            <div class="muted">Cash on delivery</div>
        </div>
    </div>

    <div class="parties">
        <div>
            <h2>Deliver to</h2>
            <p><strong>{{ $order->customer_name }}</strong></p>
            <p>{{ $order->phone }}</p>
            <p>{{ $order->address }}</p>
            <p>{{ $order->city }}</p>
        </div>
        @if($order->note)
            <div>
                <h2>Customer note</h2>
                <p>{{ $order->note }}</p>
            </div>
        @endif
    </div>

    <table>
        <thead>
            <tr><th>Item</th><th class="num">Price</th><th class="num">Qty</th><th class="num">Total</th></tr>
        </thead>
        <tbody>
            @foreach($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td class="num">{{ Money::bdt($item->price) }}</td>
                    <td class="num">{{ $item->quantity }}</td>
                    <td class="num">{{ Money::bdt($item->total) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr><td colspan="3" class="num muted">Subtotal</td><td class="num">{{ Money::bdt($order->subtotal) }}</td></tr>
            <tr><td colspan="3" class="num muted">Delivery{{ $zone ? ', '.$zone->label() : '' }}</td><td class="num">{{ Money::bdt($order->shipping_cost) }}</td></tr>
            @if($order->discount > 0)
                <tr><td colspan="3" class="num muted">Discount{{ $order->coupon_code ? ' ('.$order->coupon_code.')' : '' }}</td><td class="num">-{{ Money::bdt($order->discount) }}</td></tr>
            @endif
            <tr class="due"><td colspan="3" class="num">Amount to collect</td><td class="num">{{ Money::bdt($order->total) }}</td></tr>
        </tfoot>
    </table>

    <div class="foot muted">
        <span>Thank you for shopping with {{ Setting::get('site_name', config('app.name')) }}.</span>
        <span>Check the product before you pay the rider.</span>
    </div>
</div>
<div class="actions"><button type="button" onclick="window.print()">Print</button></div>
</body>
</html>

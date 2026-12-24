<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $order->kot_no }} — {{ $tenant->name }}</title>
    <style>
        body { font-family: ui-monospace, monospace; background: #f1f5f9; margin: 0; padding: 24px; }
        .slip { background: #fff; max-width: 320px; margin: auto; padding: 20px; border-radius: 8px;
                box-shadow: 0 4px 24px rgba(0,0,0,.08); }
        h1 { font-size: 18px; text-align: center; margin: 0; }
        .center { text-align: center; } .muted { color: #64748b; font-size: 12px; }
        hr { border: none; border-top: 1px dashed #cbd5e1; margin: 12px 0; }
        table { width: 100%; font-size: 14px; border-collapse: collapse; }
        td { padding: 4px 0; vertical-align: top; }
        .qty { font-weight: 800; width: 36px; }
        .big { font-size: 20px; font-weight: 800; }
        button { display: block; margin: 16px auto 0; padding: 10px 22px; border: 0; border-radius: 10px;
                 background: linear-gradient(135deg,#4f46e5,#06b6d4); color: #fff; font-weight: 700; cursor: pointer; }
        @media print { body { background: #fff; padding: 0; } button { display: none; } .slip { box-shadow: none; } }
    </style>
</head>
<body>
    <div class="slip">
        <h1>{{ $tenant->name }}</h1>
        <p class="center muted">KITCHEN ORDER TICKET</p>
        <hr>
        <p class="center"><span class="big">{{ $order->kot_no }}</span><br>
            <span class="muted">{{ $order->order_no }} · {{ strtoupper(str_replace('_', '-', $order->type)) }}
            @if($order->table) · {{ $order->table->name }} @endif<br>
            {{ $order->created_at->format('d M Y, h:i A') }}</span></p>
        <hr>
        <table>
            @foreach($order->items as $item)
                <tr>
                    <td class="qty">{{ $item->qty }} ×</td>
                    <td><b>{{ $item->name }}</b>
                        @if($item->variant_name)<br><span class="muted">({{ $item->variant_name }})</span>@endif
                        @if($item->addons)<br><span class="muted">+ {{ collect($item->addons)->pluck('name')->join(', ') }}</span>@endif
                    </td>
                </tr>
            @endforeach
        </table>
        @if($order->notes)<hr><p>📝 {{ $order->notes }}</p>@endif
        <hr>
        <p class="center muted">JM Company ERP</p>
        <button onclick="window.print()">🖨️ Print KOT</button>
    </div>
</body>
</html>

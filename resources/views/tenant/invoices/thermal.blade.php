<!DOCTYPE html>
<html lang="en"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $invoice->invoice_no }} — Thermal</title>
<style>
  body{font-family:ui-monospace,Menlo,monospace;background:#e2e8f0;margin:0;padding:16px;color:#0f172a}
  .receipt{width:80mm;max-width:100%;margin:0 auto;background:#fff;padding:14px 12px;font-size:13px;line-height:1.55;box-shadow:0 10px 30px rgba(0,0,0,.15)}
  .center{text-align:center}.row{display:flex;justify-content:space-between;gap:8px}
  .dash{border-top:1px dashed #94a3b8;margin:8px 0}.bold{font-weight:800}
  .btn{display:inline-block;background:linear-gradient(135deg,#4f46e5,#06b6d4);color:#fff;font-family:system-ui;
       font-weight:700;border:0;border-radius:12px;padding:10px 18px;cursor:pointer;text-decoration:none}
  .ghost{background:#fff;color:#334155;border:1px solid #cbd5e1}
  @media print{body{background:#fff;padding:0}.no-print{display:none}.receipt{box-shadow:none;width:80mm}}
  @page{size:80mm auto;margin:0}
</style></head>
<body>
<div class="no-print" style="max-width:80mm;margin:0 auto 12px;display:flex;gap:8px;flex-wrap:wrap">
  <button class="btn" onclick="window.print()">🖨️ Print Receipt</button>
  <a class="btn ghost" href="{{ route('tenant.invoices.print', [$tenant, $invoice]) }}">GST Invoice</a>
  <a class="btn ghost" href="{{ route('tenant.invoices.index', $tenant) }}">← Back</a>
</div>

<div class="receipt">
  <div class="center">
    @if($design['show_logo'])<img src="{{ asset('images/logo.webp') }}" style="height:48px;width:48px;object-fit:cover;border-radius:8px">@endif
    <div class="bold" style="font-size:17px">{{ strtoupper($tenant->name) }}</div>
    @if($design['show_phone'])<div>{{ $tenant->address }} {{ $tenant->city }}</div><div>Ph: {{ $tenant->phone }}</div>@endif
    @if($design['show_gst'] && $tenant->gst_number)<div>GSTIN: {{ $tenant->gst_number }}</div>@endif
  </div>
  <div class="dash"></div>
  <div class="row"><span>{{ $invoice->invoice_no }}</span><span>{{ $invoice->created_at->format('d/m/Y h:i A') }}</span></div>
  <div>Customer: {{ $invoice->customer_name ?? $invoice->customer?->name ?? 'Walk-in' }}</div>
  <div class="dash"></div>
  @foreach($invoice->items as $item)
    <div>{{ $item['name'] }}</div>
    <div class="row"><span>&nbsp;&nbsp;{{ $item['qty'] }} x ₹{{ number_format($item['price'], 2) }}</span><span>₹{{ number_format($item['total'], 2) }}</span></div>
  @endforeach
  <div class="dash"></div>
  <div class="row"><span>Subtotal</span><span>₹{{ number_format($invoice->subtotal, 2) }}</span></div>
  @if($invoice->discount > 0)<div class="row"><span>Discount</span><span>- ₹{{ number_format($invoice->discount, 2) }}</span></div>@endif
  @if($design['show_gst'])<div class="row"><span>GST</span><span>₹{{ number_format($invoice->tax, 2) }}</span></div>@endif
  <div class="row bold" style="font-size:16px"><span>TOTAL</span><span>₹{{ number_format($invoice->total, 2) }}</span></div>
  <div class="row"><span>Paid</span><span>₹{{ number_format($invoice->paid_amount, 2) }}</span></div>
  @if($invoice->dueAmount() > 0)<div class="row bold"><span>DUE</span><span>₹{{ number_format($invoice->dueAmount(), 2) }}</span></div>@endif
  <div class="dash"></div>
  <div class="center">{{ $design['footer'] }}<br><span style="color:#94a3b8;font-size:11px">Powered by JM Company</span></div>
</div>
</body></html>

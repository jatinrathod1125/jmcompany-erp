@extends('layouts.admin')
@section('title','Subscription Invoice')
@section('heading','Subscription Invoice')
@section('admin-content')

<div class="card mx-auto max-w-2xl p-6 sm:p-8">
  <div class="flex items-start justify-between gap-4">
    <div><h2 class="page-title">JM Company</h2><p class="text-sm text-slate-500">Subscription invoice</p></div>
    <div class="text-right"><p class="font-mono font-bold">{{ $payment->invoice_no }}</p>
      <p class="text-sm text-slate-500">{{ $payment->created_at->format('d M Y') }}</p>
      <span class="{{ ['paid'=>'badge-green','failed'=>'badge-red','refunded'=>'badge-amber'][$payment->status] ?? 'badge-slate' }} badge mt-1 capitalize">{{ $payment->status }}</span></div>
  </div>
  <div class="mt-6 grid gap-4 border-y border-slate-100 py-5 text-sm sm:grid-cols-2">
    <div><p class="kpi-label">Billed to</p><p class="mt-1 font-semibold">{{ $payment->tenant?->name }}</p>
      <p class="text-slate-500">{{ $payment->tenant?->address }} {{ $payment->tenant?->city }}</p>
      <p class="text-slate-500">{{ $payment->tenant?->email }}</p></div>
    <div><p class="kpi-label">Payment</p>
      <p class="mt-1 capitalize">{{ $payment->method }} · {{ $payment->reference }}</p>
      <p class="text-slate-500">Period {{ $payment->period_start?->format('d M Y') }} – {{ $payment->period_end?->format('d M Y') }}</p>
      @if($payment->paid_at)<p class="text-slate-500">Paid {{ $payment->paid_at->format('d M Y, h:i A') }}</p>@endif</div>
  </div>
  <table class="mt-5 w-full text-sm"><tbody>
    <tr><td class="td">{{ $payment->plan?->name }} plan (monthly)</td><td class="td text-right">₹{{ number_format($payment->amount + $payment->discount, 2) }}</td></tr>
    @if($payment->discount)<tr><td class="td">Coupon {{ $payment->coupon_code }}</td><td class="td text-right text-emerald-600">−₹{{ number_format($payment->discount, 2) }}</td></tr>@endif
    <tr class="font-bold"><td class="td">Total</td><td class="td text-right">₹{{ number_format($payment->amount, 2) }}</td></tr>
  </tbody></table>
  @if($payment->notes)<p class="mt-4 text-sm text-slate-500">{{ $payment->notes }}</p>@endif
  <button onclick="window.print()" class="btn-primary mt-6">Print / Save PDF</button>
</div>
@endsection

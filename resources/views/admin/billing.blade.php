@extends('layouts.admin')
@section('title','Billing')
@section('heading','Billing')
@section('admin-content')

<div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
  @foreach([['Collected total','₹'.number_format($collected)],['Collected this month','₹'.number_format($collectedMonth)],['Failed payments',$failed],['Refunded','₹'.number_format($refunded)]] as [$l,$v])
    <div class="card p-4 sm:p-5"><p class="kpi-label">{{ $l }}</p><p class="kpi-value">{{ $v }}</p></div>@endforeach
</div>

@if($trialsEnding->isNotEmpty())
<div class="card mt-5 p-5 sm:p-6"><h3 class="section-title">Trials ending / recently ended</h3>
  <ul class="mt-2 divide-y divide-slate-50 text-sm">
  @foreach($trialsEnding as $t)<li class="flex flex-wrap justify-between gap-2 py-2.5">
    <a class="font-semibold text-indigo-600" href="{{ route('admin.tenants.show',$t) }}">{{ $t->name }}</a>
    <span class="text-slate-500">{{ $t->plan?->name }} · trial {{ $t->trial_ends_at->isFuture() ? 'ends' : 'ended' }} {{ $t->trial_ends_at->format('d M Y') }} ({{ $t->trialDaysLeft() }} days)</span></li>@endforeach
  </ul></div>@endif

<div class="card mt-5 p-5 sm:p-6">
  <div class="flex flex-wrap items-center gap-3"><h3 class="section-title">Subscription payments</h3>
    <form method="GET" class="ml-auto flex gap-2">
      <input name="q" value="{{ request('q') }}" placeholder="Tenant or reference" class="input !w-52">
      <select name="status" class="input !w-auto"><option value="">All status</option>
        @foreach(['paid','failed','pending','refunded'] as $s)<option value="{{ $s }}" @selected(request('status')===$s)>{{ ucfirst($s) }}</option>@endforeach</select>
      <button class="btn-primary">Filter</button></form></div>
  <div class="mt-4 overflow-x-auto"><table class="w-full min-w-[860px] text-sm">
    <thead><tr><th class="th">Invoice</th><th class="th">Tenant</th><th class="th">Plan</th><th class="th">Amount</th><th class="th">Method</th><th class="th">Period</th><th class="th">Status</th><th class="th text-right">Action</th></tr></thead>
    <tbody>@forelse($payments as $p)<tr class="hover:bg-slate-50">
      <td class="td font-mono text-[12px]">{{ $p->invoice_no }}<span class="block text-slate-400">{{ $p->reference }}</span></td>
      <td class="td"><a class="font-semibold text-indigo-600" href="{{ route('admin.tenants.show',$p->tenant) }}">{{ $p->tenant?->name }}</a></td>
      <td class="td">{{ $p->plan?->name ?? '—' }}{{ $p->coupon_code ? ' · ' . $p->coupon_code : '' }}</td>
      <td class="td font-semibold">₹{{ number_format($p->amount) }}@if($p->discount)<span class="block text-[12px] font-normal text-emerald-600">−₹{{ number_format($p->discount) }} off</span>@endif</td>
      <td class="td capitalize">{{ $p->method }}</td>
      <td class="td whitespace-nowrap">{{ $p->period_start?->format('d M') }} – {{ $p->period_end?->format('d M Y') }}</td>
      <td class="td"><span class="{{ ['paid'=>'badge-green','failed'=>'badge-red','refunded'=>'badge-amber'][$p->status] ?? 'badge-slate' }} badge capitalize">{{ $p->status }}</span></td>
      <td class="td whitespace-nowrap text-right">
        <a class="mr-3 font-semibold text-indigo-600" href="{{ route('admin.billing.invoice',$p) }}">Invoice</a>
        @if($p->status==='paid')<form method="POST" class="inline" action="{{ route('admin.billing.refund',$p) }}" data-confirm="Refund ₹{{ number_format($p->amount) }} to {{ $p->tenant?->name }}?">@csrf
          <button class="font-semibold text-rose-600">Refund</button></form>@endif
      </td></tr>
    @empty<tr><td colspan="8" class="td py-10 text-center text-slate-400">No billing records.</td></tr>@endforelse</tbody></table></div>
  <div class="mt-4">{{ $payments->links() }}</div>
</div>

<div class="card mt-5 p-5 sm:p-6"><h3 class="section-title">Record manual / demo payment</h3>
  <form method="POST" action="{{ route('admin.billing.record') }}" class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-6">@csrf
    <select name="tenant_id" required class="input lg:col-span-2">
      @foreach(\App\Models\Tenant::orderBy('name')->get() as $t)<option value="{{ $t->id }}">{{ $t->name }}</option>@endforeach</select>
    <input name="amount" type="number" step="0.01" min="0" required placeholder="Amount ₹" class="input">
    <select name="status" class="input">@foreach(['paid','failed','pending'] as $s)<option value="{{ $s }}">{{ ucfirst($s) }}</option>@endforeach</select>
    <select name="method" class="input">@foreach(['demo','upi','card','manual'] as $m)<option value="{{ $m }}">{{ strtoupper($m) }}</option>@endforeach</select>
    <button class="btn-primary">Record</button>
    <input name="notes" placeholder="Notes (optional)" class="input sm:col-span-2 lg:col-span-6">
  </form>
  <p class="mt-2 text-[12px] text-slate-400">Real Razorpay checkout plugs in here later; webhook writes the same billing row.</p>
</div>
@endsection

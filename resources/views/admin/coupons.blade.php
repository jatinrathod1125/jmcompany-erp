@extends('layouts.admin')
@section('title','Platform Coupons')
@section('heading','Platform Coupons')
@section('admin-content')

<div class="grid gap-5 xl:grid-cols-[1fr_1.4fr]">
  <div class="card h-fit p-5 sm:p-6"><h3 class="section-title">New coupon</h3>
    <form method="POST" action="{{ route('admin.coupons.store') }}" class="mt-3 space-y-3">@csrf
      <input name="code" required maxlength="40" placeholder="CODE e.g. DIWALI30" class="input uppercase">
      <div class="grid grid-cols-2 gap-2">
        <select name="type" class="input"><option value="percent">Percent %</option><option value="flat">Flat ₹</option></select>
        <input name="value" type="number" step="0.01" min="1" required placeholder="Value" class="input"></div>
      <select name="plan_slug" class="input"><option value="">Any plan</option>
        @foreach($plans as $plan)<option value="{{ $plan->slug }}">{{ $plan->name }} only</option>@endforeach</select>
      <div class="grid grid-cols-2 gap-2">
        <input name="max_uses" type="number" min="1" placeholder="Max uses" class="input">
        <input name="expires_at" type="date" class="input"></div>
      <button class="btn-primary w-full">Create Coupon</button></form>
    <p class="mt-2 text-[12px] text-slate-400">Tenants apply it on their Subscription page during upgrade.</p></div>
  <div class="card p-5 sm:p-6"><h3 class="section-title">Coupons</h3>
    <div class="mt-3 overflow-x-auto"><table class="w-full min-w-[560px] text-sm">
      <thead><tr><th class="th">Code</th><th class="th">Discount</th><th class="th">Plan</th><th class="th">Used</th><th class="th">Expires</th><th class="th">Status</th><th class="th text-right">Action</th></tr></thead>
      <tbody>@forelse($coupons as $c)<tr class="hover:bg-slate-50">
        <td class="td font-mono font-bold">{{ $c->code }}</td>
        <td class="td">{{ $c->type==='percent' ? $c->value.'%' : '₹'.number_format($c->value) }}</td>
        <td class="td capitalize">{{ $c->plan_slug ?? 'Any' }}</td>
        <td class="td">{{ $c->used_count }}{{ $c->max_uses ? ' / '.$c->max_uses : '' }}</td>
        <td class="td">{{ $c->expires_at?->format('d M Y') ?? '—' }}</td>
        <td class="td"><span class="{{ $c->is_active?'badge-green':'badge-slate' }} badge">{{ $c->is_active?'Active':'Off' }}</span></td>
        <td class="td text-right"><form method="POST" action="{{ route('admin.coupons.toggle',$c) }}">@csrf
          <button class="font-semibold text-indigo-600">{{ $c->is_active?'Disable':'Enable' }}</button></form></td></tr>
      @empty<tr><td colspan="7" class="td py-10 text-center text-slate-400">No coupons yet.</td></tr>@endforelse</tbody></table></div>
    <div class="mt-4">{{ $coupons->links() }}</div></div>
</div>
@endsection

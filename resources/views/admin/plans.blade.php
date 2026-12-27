@extends('layouts.admin')
@section('title','Plans')
@section('heading','Plans')
@section('admin-content')

<div class="grid gap-5 xl:grid-cols-3">
@foreach($plans as $plan)
<div class="card p-5 sm:p-6">
  <div class="flex items-center justify-between"><h3 class="section-title">{{ $plan->name }}</h3>
    <span class="badge-slate badge">{{ $plan->tenants_count }} tenants</span></div>
  <form method="POST" action="{{ route('admin.plans.update',$plan) }}" class="mt-4 space-y-3">@csrf @method('PUT')
    <label class="block text-sm font-medium">Name<input name="name" value="{{ $plan->name }}" required class="input mt-1"></label>
    <div class="grid grid-cols-3 gap-2">
      <label class="block text-sm font-medium">Price ₹/mo<input name="price" type="number" min="0" value="{{ $plan->price }}" required class="input mt-1"></label>
      <label class="block text-sm font-medium">Max users<input name="max_users" type="number" min="1" value="{{ $plan->max_users }}" required class="input mt-1"></label>
      <label class="block text-sm font-medium">Max products<input name="max_products" type="number" min="1" value="{{ $plan->max_products }}" required class="input mt-1"></label>
    </div>
    <label class="block text-sm font-medium">Feature list (one per line, shown on pricing)
      <textarea name="features" rows="4" class="input mt-1">{{ implode("\n", $plan->features ?? []) }}</textarea></label>
    <fieldset><legend class="text-sm font-medium">Feature gating</legend>
      <div class="mt-2 grid gap-1.5">
      @foreach($featureKeys as $key => $label)
        <label class="flex items-center gap-2 text-sm text-slate-600">
          <input type="checkbox" name="feature_flags[]" value="{{ $key }}" @checked($plan->hasFeature($key)) class="rounded border-slate-300 text-indigo-600">
          {{ $label }} <span class="font-mono text-[11px] text-slate-400">{{ $key }}</span></label>
      @endforeach</div></fieldset>
    <label class="flex items-center gap-2 text-sm font-medium">
      <input type="checkbox" name="is_active" value="1" @checked($plan->is_active) class="rounded border-slate-300 text-indigo-600"> Active plan</label>
    <button class="btn-primary w-full">Save {{ $plan->name }}</button>
  </form>
</div>
@endforeach
</div>
<p class="mt-4 text-sm text-slate-500">Feature gating is enforced in code via <span class="font-mono text-[12px]">$tenant-&gt;hasFeature('ai_import')</span> (trial counts as Growth).</p>
@endsection

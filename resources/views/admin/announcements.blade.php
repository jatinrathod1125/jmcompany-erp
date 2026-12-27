@extends('layouts.admin')
@section('title','Announcements')
@section('heading','Announcements')
@section('admin-content')

<div class="grid gap-5 xl:grid-cols-[1fr_1.4fr]">
  <div class="card h-fit p-5 sm:p-6"><h3 class="section-title">New announcement</h3>
    <form method="POST" action="{{ route('admin.announcements.store') }}" class="mt-3 space-y-3">@csrf
      <input name="title" required maxlength="160" placeholder="Title" class="input">
      <textarea name="body" required rows="4" maxlength="2000" placeholder="Message tenants will see as a banner + notification" class="input"></textarea>
      <select name="audience" class="input" onchange="document.querySelectorAll('.aud').forEach(e=>e.classList.add('hidden'));document.getElementById('aud-'+this.value)?.classList.remove('hidden')">
        <option value="all">All tenants</option><option value="plan">By plan</option>
        <option value="business_type">By business type</option><option value="tenant">One tenant</option></select>
      <select id="aud-plan" name="audience_value" class="aud input hidden" disabled>
        @foreach($plans as $plan)<option value="{{ $plan->slug }}">{{ $plan->name }} plan</option>@endforeach</select>
      <select id="aud-business_type" name="audience_value" class="aud input hidden" disabled>
        @foreach(['bakery','cafe','restaurant','salon','kirana','pharmacy'] as $t)<option value="{{ $t }}">{{ ucfirst($t) }}</option>@endforeach</select>
      <select id="aud-tenant" name="audience_value" class="aud input hidden" disabled>
        @foreach($tenants as $t)<option value="{{ $t->slug }}">{{ $t->name }}</option>@endforeach</select>
      <label class="block text-sm font-medium">Show until (optional)<input type="date" name="ends_at" class="input mt-1"></label>
      <button class="btn-primary w-full">Send Announcement</button>
    </form>
    <script>document.querySelector('select[name=audience]').addEventListener('change',function(){
      document.querySelectorAll('.aud').forEach(e=>e.disabled=true);
      const el=document.getElementById('aud-'+this.value); if(el) el.disabled=false;});</script>
  </div>
  <div class="card p-5 sm:p-6"><h3 class="section-title">Sent announcements</h3>
    <ul class="mt-3 space-y-3">
    @forelse($announcements as $a)<li class="rounded-lg border border-slate-100 p-4">
      <div class="flex flex-wrap items-center gap-2"><p class="font-semibold">{{ $a->title }}</p>
        <span class="{{ $a->is_active?'badge-green':'badge-slate' }} badge">{{ $a->is_active?'Live':'Off' }}</span>
        <span class="badge-indigo badge capitalize">{{ $a->audience }}{{ $a->audience_value ? ': '.$a->audience_value : '' }}</span>
        <form method="POST" class="ml-auto" action="{{ route('admin.announcements.toggle',$a) }}">@csrf
          <button class="text-sm font-semibold text-indigo-600">{{ $a->is_active?'Turn off':'Turn on' }}</button></form></div>
      <p class="mt-1.5 text-sm text-slate-500">{{ $a->body }}</p>
      <p class="mt-1 text-[12px] text-slate-400">{{ $a->creator?->name ?? 'System' }} · {{ $a->created_at->diffForHumans() }}{{ $a->ends_at ? ' · until '.$a->ends_at->format('d M Y') : '' }}</p>
    </li>@empty<li class="text-slate-400">No announcements yet.</li>@endforelse</ul>
    <div class="mt-4">{{ $announcements->links() }}</div>
  </div>
</div>
@endsection

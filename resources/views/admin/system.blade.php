@extends('layouts.admin')
@section('title','System')
@section('heading','System & Settings')
@section('admin-content')

<div class="grid gap-5 xl:grid-cols-2">
  <div class="card p-5 sm:p-6"><h3 class="section-title">System health</h3>
    <ul class="mt-3 space-y-2.5 text-sm">
    @foreach($health as $label => $ok)<li class="flex items-center justify-between">
      <span>{{ $label }}</span><span class="{{ $ok?'badge-green':'badge-red' }} badge">{{ $ok?'OK':'Failing' }}</span></li>@endforeach</ul>
    <h4 class="mt-5 text-sm font-bold">Versions</h4>
    <ul class="mt-2 space-y-1.5 text-sm text-slate-500">
    @foreach($versions as $k => $v)<li class="flex justify-between"><span>{{ $k }}</span><span class="font-medium text-slate-800">{{ $v }}</span></li>@endforeach</ul>
    <h4 class="mt-5 text-sm font-bold">Data counts</h4>
    <ul class="mt-2 space-y-1.5 text-sm text-slate-500">
    @foreach($counts as $k => $v)<li class="flex justify-between"><span>{{ $k }}</span><span class="font-medium text-slate-800">{{ number_format($v) }}</span></li>@endforeach</ul>
    <h4 class="mt-5 text-sm font-bold">Backup</h4>
    <p class="mt-1.5 text-sm leading-relaxed text-slate-500">{{ $backupInfo }}</p>
  </div>
  <div class="card h-fit p-5 sm:p-6"><h3 class="section-title">Platform settings</h3>
    <form method="POST" action="{{ route('admin.settings.update') }}" class="mt-3 space-y-3">@csrf @method('PUT')
      <label class="block text-sm font-medium">Platform name
        <input name="platform_name" value="{{ $settings['platform_name'] }}" required class="input mt-1"></label>
      <label class="block text-sm font-medium">Support email
        <input name="support_email" type="email" value="{{ $settings['support_email'] }}" required class="input mt-1"></label>
      <label class="flex items-start gap-2.5 rounded-lg border {{ $settings['maintenance_mode'] ? 'border-rose-200 bg-rose-50' : 'border-slate-200' }} p-3 text-sm">
        <input type="checkbox" name="maintenance_mode" value="1" @checked($settings['maintenance_mode']) class="mt-0.5 rounded border-slate-300 text-rose-600">
        <span><strong>Maintenance mode</strong>
        <span class="block text-slate-500">Tenants and visitors see a maintenance page. Super admin can still log in here to switch it off.</span></span></label>
      <button class="btn-primary w-full">Save Settings</button>
    </form></div>
</div>
@endsection

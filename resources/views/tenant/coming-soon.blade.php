@extends('layouts.tenant')
@section('title', $module['name'])
@section('heading', $module['name'])
@section('content')
<div class="card p-8 sm:p-10 text-center max-w-2xl mx-auto mt-6">
    <div class="mx-auto h-14 w-14 rounded-xl bg-indigo-50 text-indigo-700 ring-1 ring-inset ring-indigo-600/20 grid place-items-center text-lg font-bold">
        {{ $module['no'] }}
    </div>
    <p class="mt-5 text-xs font-semibold uppercase tracking-widest text-indigo-600">{{ $module['group'] }} · Module {{ $module['no'] }} of 65</p>
    <h2 class="page-title !text-2xl mt-2">{{ $module['name'] }} is coming soon</h2>
    <p class="text-slate-500 mt-3 max-w-md mx-auto">
        Phase 1 (Platform) is live. This module is planned in the next phase of JM Company ERP —
        your data and workspace are already ready for it.
    </p>
    <a href="{{ route('tenant.dashboard', $tenant) }}" class="btn-primary mt-7 min-h-[44px]">@include('partials.icon', ['name' => 'home', 'class' => 'h-4 w-4']) Back to Dashboard</a>
</div>
@endsection

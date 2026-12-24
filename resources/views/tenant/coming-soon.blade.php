@extends('layouts.tenant')
@section('title', $module['name'])
@section('heading', $module['name'])
@section('content')
<div class="card p-10 sm:p-16 text-center max-w-2xl mx-auto mt-6">
    <div class="mx-auto h-20 w-20 rounded-3xl brand-gradient text-white grid place-items-center text-2xl font-extrabold shadow-xl shadow-indigo-200">
        {{ $module['no'] }}
    </div>
    <p class="mt-5 text-xs font-bold uppercase tracking-widest text-indigo-500">{{ $module['group'] }} · Module {{ $module['no'] }} of 65</p>
    <h2 class="text-3xl font-extrabold mt-2">{{ $module['name'] }} is coming soon</h2>
    <p class="text-slate-500 mt-3 max-w-md mx-auto">
        Phase 1 (Platform) is live. This module is planned in the next phase of JM Company ERP —
        your data and workspace are already ready for it.
    </p>
    <a href="{{ route('tenant.dashboard', $tenant) }}" class="btn-primary mt-7">← Back to Dashboard</a>
</div>
@endsection

@extends('layouts.app')
@section('title', 'Workspace Suspended')
@section('content')
<div class="min-h-screen grid place-items-center p-6 bg-slate-50">
    <div class="card p-8 text-center max-w-md w-full">
        <img src="{{ asset('images/logo-mark.png') }}" class="h-14 w-14 rounded-xl object-contain bg-white p-0.5 mx-auto ring-1 ring-slate-200" alt="">
        <h1 class="page-title !text-2xl mt-5">{{ $tenant->name }} is suspended</h1>
        <p class="text-sm text-slate-500 mt-2">This workspace has been paused by the JM Company admin.
            Please contact support to reactivate it.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button class="btn-primary min-h-[44px]">Logout</button>
        </form>
    </div>
</div>
@endsection

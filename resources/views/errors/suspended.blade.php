@extends('layouts.app')
@section('title', 'Workspace Suspended')
@section('content')
<div class="min-h-screen grid place-items-center p-6 bg-slate-50">
    <div class="card p-10 text-center max-w-md">
        <img src="{{ asset('images/logo.webp') }}" class="h-16 w-16 rounded-2xl object-cover mx-auto" alt="">
        <h1 class="text-2xl font-extrabold mt-5">{{ $tenant->name }} is suspended</h1>
        <p class="text-slate-500 mt-2">This workspace has been paused by the JM Company admin.
            Please contact support to reactivate it.</p>
        <form method="POST" action="{{ route('logout') }}" class="mt-6">
            @csrf
            <button class="btn-primary">Logout</button>
        </form>
    </div>
</div>
@endsection

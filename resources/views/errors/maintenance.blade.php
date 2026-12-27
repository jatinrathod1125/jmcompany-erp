@extends('layouts.app')
@section('title','Maintenance')
@section('content')
<div class="grid min-h-screen place-items-center px-4"><div class="card max-w-md p-8 text-center">
<h1 class="page-title">We will be right back</h1>
<p class="mt-2 text-sm text-slate-500">JM Company is under scheduled maintenance. Your data is safe.</p>
<p class="mt-4 text-sm">Support: <a class="font-semibold text-indigo-600" href="mailto:{{ $supportEmail }}">{{ $supportEmail }}</a></p>
</div></div>
@endsection

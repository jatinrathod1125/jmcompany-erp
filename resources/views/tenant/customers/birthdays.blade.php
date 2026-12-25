@extends('layouts.tenant')
@section('title', 'Birthday Reminders')
@section('heading', 'Birthday Reminders')
@section('content')
<p class="mb-5 text-sm text-slate-500">Next 30 days ma birthday hoy eva customer — WhatsApp wish + offer moklo, customer khush!</p>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($upcoming as $c)
        <div class="card p-5 {{ $c->days_left === 0 ? 'ring-2 ring-indigo-600' : '' }}">
            <span class="grid h-10 w-10 place-items-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/10">@include('partials.icon', ['name' => 'gift', 'class' => 'h-5 w-5'])</span>
            <p class="section-title mt-3">{{ $c->name }}</p>
            <p class="text-sm text-slate-500">{{ $c->next_birthday->format('l, d M') }} · {{ $c->group_name }}</p>
            <span class="{{ $c->days_left === 0 ? 'badge-indigo' : 'badge-slate' }} mt-3">
                {{ $c->days_left === 0 ? 'Aaje j chhe!' : $c->days_left . ' divas baki' }}</span>
            @if($c->phone)
                <a target="_blank" class="btn-secondary mt-4 min-h-[44px] w-full"
                   href="https://wa.me/91{{ preg_replace('/\D/', '', $c->phone) }}?text={{ urlencode('Happy Birthday ' . $c->name . '! ' . $tenant->name . ' tarafthi special offer tamara mate. Aaje visit karo ane birthday treat enjoy karo!') }}">@include('partials.icon', ['name' => 'phone', 'class' => 'h-4 w-4']) WhatsApp Wish</a>
            @endif
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Next 30 days ma koi birthday nathi. Customer ma birthday date add karo.</div>
    @endforelse
</div>
@endsection

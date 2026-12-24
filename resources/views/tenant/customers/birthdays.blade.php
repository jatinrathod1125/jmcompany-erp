@extends('layouts.tenant')
@section('title', 'Birthday Reminders')
@section('heading', '🎂 Birthday Reminders')
@section('content')
<p class="text-slate-500 mb-5">Next 30 days ma birthday hoy eva customer — WhatsApp wish + offer moklo, customer khush!</p>
<div class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4">
    @forelse($upcoming as $c)
        <div class="relative overflow-hidden rounded-3xl text-white p-6 shadow-lg {{ $c->days_left === 0 ? 'ring-4 ring-amber-300' : '' }}"
             style="background:linear-gradient(135deg,#db2777,#9333ea 60%,#4f46e5)">
            <p class="text-4xl">🎂</p>
            <p class="text-xl font-extrabold mt-2">{{ $c->name }}</p>
            <p class="text-white/80 text-sm">{{ $c->next_birthday->format('l, d M') }} · {{ $c->group_name }}</p>
            <span class="inline-block mt-3 bg-white/20 rounded-full px-3 py-1 text-sm font-bold">
                {{ $c->days_left === 0 ? '🎉 Aaje j chhe!' : $c->days_left . ' divas baki' }}</span>
            @if($c->phone)
                <a target="_blank" class="block mt-4 bg-white text-pink-600 font-extrabold text-center rounded-xl py-2.5 hover:bg-pink-50"
                   href="https://wa.me/91{{ preg_replace('/\D/', '', $c->phone) }}?text={{ urlencode('Happy Birthday ' . $c->name . '! 🎂 ' . $tenant->name . ' tarafthi special offer tamara mate. Aaje visit karo ane birthday treat enjoy karo!') }}">💬 WhatsApp Wish</a>
            @endif
        </div>
    @empty
        <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-3">Next 30 days ma koi birthday nathi. Customer ma birthday date add karo.</div>
    @endforelse
</div>
@endsection

@extends('layouts.tenant')
@section('title', 'Offer Campaigns')
@section('heading', '📣 Offer Campaigns')
@section('content')

<div class="grid lg:grid-cols-3 gap-5 items-start">
    <form method="POST" action="{{ route('tenant.campaigns.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="font-extrabold text-lg">New campaign</h3>
        <label class="label mt-4">Title</label>
        <input name="title" required class="input" placeholder="e.g. Weekend Cake Offer">
        <div class="grid grid-cols-2 gap-3 mt-3">
            <div><label class="label">Coupon</label>
                <select name="coupon_code" class="input"><option value="">No coupon</option>
                    @foreach($coupons as $coupon)<option>{{ $coupon->code }}</option>@endforeach</select></div>
            <div><label class="label">Send to</label>
                <select name="group_name" class="input"><option value="">All customers</option>
                    @foreach($groups as $g)<option>{{ $g }}</option>@endforeach</select></div>
        </div>
        <label class="label mt-3">WhatsApp message</label>
        <textarea name="message" required rows="4" class="input" placeholder="Hello {name}! {{ $tenant->name }} ma weekend offer — code {coupon} thi discount melvo 🎉"></textarea>
        <button class="btn-primary w-full mt-4">Create Campaign</button>
    </form>

    <div class="lg:col-span-2 space-y-4">
        @forelse($campaigns as $campaign)
            <div class="card p-5">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div><p class="font-extrabold text-lg">{{ $campaign->title }}</p>
                    <p class="text-sm text-slate-500">{{ $campaign->created_at->format('d M Y') }} ·
                        {{ $campaign->group_name ?? 'All customers' }} · {{ $campaign->recipients }} recipients
                        @if($campaign->coupon_code) · 🎟️ {{ $campaign->coupon_code }} @endif</p></div>
                    <span class="text-xs font-bold uppercase bg-emerald-50 text-emerald-600 rounded-full px-3 py-1">{{ $campaign->status }}</span>
                </div>
                <p class="mt-3 rounded-2xl bg-[#e7ffdb] border border-emerald-100 p-4 text-sm">{{ $campaign->message }}</p>
                <div class="flex flex-wrap gap-2 mt-4">
                    @foreach($customers->filter(fn ($c) => !$campaign->group_name || $c->group_name === $campaign->group_name)->take(12) as $c)
                        @php $msg = str_replace(['{name}', '{coupon}'], [$c->name, $campaign->coupon_code ?? ''], $campaign->message); @endphp
                        <a target="_blank" class="btn-ghost !py-1.5 !px-3 text-sm"
                           href="https://wa.me/91{{ preg_replace('/\D/', '', $c->phone) }}?text={{ urlencode($msg) }}">💬 {{ $c->name }}</a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card p-10 text-center text-slate-500">No campaigns yet — pehli offer moklo!</div>
        @endforelse
    </div>
</div>
@endsection

<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ $tenant->name }} — Book Appointment</title><link rel="icon" href="{{ asset('images/logo-mark.png') }}">
@vite(['resources/css/app.css','resources/js/app.js']) @include('partials.tenant-theme')
<script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script></head>
<body class="tenant-themed bg-slate-50 font-sans text-slate-800" x-data="booking()">
<header class="relative"><img src="{{ \App\Support\ProductImages::cover('salon') }}" class="h-64 w-full object-cover" alt="{{ $tenant->name }}">
<div class="absolute inset-0 bg-gradient-to-t from-slate-950/85 to-transparent"></div>
<div class="absolute inset-x-0 bottom-0 mx-auto max-w-6xl px-4 pb-6 text-white sm:px-6">

@if($tenant->logo)<img src="{{ $tenant->logo_url }}" class="mb-3 h-14 w-auto rounded-lg bg-white object-contain p-1" alt="">
@endif
<h1 class="text-3xl font-bold">{{ $tenant->name }}</h1><p class="mt-1 text-slate-200">Salon · {{ $tenant->city }} · Open 10 AM–8 PM</p>
<span class="badge-green mt-3 !bg-emerald-500/20 !text-emerald-100">Book appointment · pay at salon</span></div></header>
<main class="mx-auto max-w-6xl px-4 py-8 sm:px-6">

@if(session('success'))<div class="card mb-6 border-emerald-200 bg-emerald-50 p-4 font-medium text-emerald-800">{{ session('success') }}</div>
@endif

@if(session('error'))<div class="card mb-6 border-rose-200 bg-rose-50 p-4 font-medium text-rose-800">{{ session('error') }}</div>
@endif
<div class="grid gap-8 lg:grid-cols-[1fr_380px]">
<section>
<h2 class="text-xl font-bold">Services</h2>

@foreach($categories as $category)<h3 class="mt-7 font-bold text-slate-900">{{ $category->name }}</h3>
<div class="mt-3 grid gap-3 sm:grid-cols-2">
@foreach($category->products as $service)
<button type="button" x-on:click="choose({{ $service->id }})" class="card flex gap-3 p-3 text-left transition hover:shadow-md" :class="productId==={{ $service->id }}?'ring-2 ring-indigo-600':''">
<img src="{{ $service->image_url }}" class="h-20 w-20 shrink-0 rounded-lg object-cover" alt="">
<span class="min-w-0"><b class="block">{{ $service->name }}</b><span class="line-clamp-2 text-[13px] text-slate-500">{{ $service->description }}</span>
<span class="mt-1 block text-sm"><b>₹{{ number_format($service->price) }}</b> · {{ $service->duration_minutes ?: 60 }} min</span></span></button>

@endforeach</div>
@endforeach

@if($packages->isNotEmpty())<h2 class="mt-10 text-xl font-bold">Packages & memberships</h2>
<div class="mt-3 grid gap-3 sm:grid-cols-2">
@foreach($packages as $package)<article class="card p-5">
<b>{{ $package->name }}</b><p class="mt-1 text-sm text-slate-500">{{ $package->description }}</p>
<p class="mt-3 text-2xl font-bold">₹{{ number_format($package->price) }}</p>
<p class="text-sm text-slate-500">{{ $package->sessions }} sessions · valid {{ $package->validity_days }} days</p>

@if($package->services)<p class="mt-2 text-[13px]">{{ implode(' · ',$package->services) }}</p>
@endif
<a class="btn-secondary mt-4" href="https://wa.me/{{ $whatsapp }}?text={{ urlencode('Hello '.$tenant->name.', I want package '.$package->name) }}" target="_blank">Ask on WhatsApp</a>
</article>
@endforeach</div>
@endif
</section>
<aside class="card h-fit p-5 lg:sticky lg:top-5"><h2 class="text-lg font-bold">Book appointment</h2>
<form method="POST" action="{{ route('public.salon.book',$tenant) }}" class="mt-4 grid gap-3">@csrf
<label class="text-sm font-medium">Service<select name="product_id" x-model.number="productId" x-on:change="loadSlots()" required class="input mt-1">
<option value="">Choose service</option>
@foreach($categories as $c)
@foreach($c->products as $s)<option value="{{ $s->id }}">{{ $s->name }} — ₹{{ number_format($s->price) }} ({{ $s->duration_minutes?:60 }} min)</option>
@endforeach
@endforeach</select></label>
<label class="text-sm font-medium">Stylist<select name="staff_id" x-model.number="staffId" x-on:change="loadSlots()" required class="input mt-1">
<option value="">Choose stylist</option>
@foreach($stylists as $stylist)<option value="{{ $stylist->id }}">{{ $stylist->name }}</option>
@endforeach</select></label>
<label class="text-sm font-medium">Date<input type="date" name="date" x-model="date" x-on:change="loadSlots()" min="{{ today()->toDateString() }}" max="{{ today()->addDays(30)->toDateString() }}" required class="input mt-1"></label>
<div><p class="text-sm font-medium">Available time <span x-show="duration" class="text-slate-400" x-text="'('+duration+' min)'"></span></p>
<p x-show="loading" class="mt-2 text-sm text-slate-500">Checking slots…</p>
<p x-show="!loading && productId && staffId && date && slots.length===0" class="mt-2 text-sm text-rose-600">No slots available. Try another stylist/date.</p>
<div class="mt-2 flex flex-wrap gap-2"><template x-for="slot in slots" :key="slot.value">
<button type="button" x-on:click="time=slot.value" class="rounded-lg px-3 py-2 text-sm font-semibold ring-1 ring-slate-300" :class="time===slot.value?'bg-indigo-600 text-white ring-indigo-600':'bg-white'" x-text="slot.label"></button></template></div>
<input type="hidden" name="time" :value="time"></div>
<input name="customer_name" required placeholder="Your name" class="input" value="{{ old('customer_name') }}">
<input name="phone" required placeholder="Mobile number" class="input" value="{{ old('phone') }}">
<textarea name="notes" placeholder="Notes (optional)" class="input"></textarea>
<button class="btn-primary w-full" :disabled="!time">Request Appointment</button>
<p class="text-center text-xs text-slate-400">No advance payment. Salon confirms your slot.</p></form></aside>
</div><p class="mt-12 text-center text-xs text-slate-400">Powered by JM Company ERP</p></main>
<script>function booking(){return{productId:'',staffId:'',date:'{{ today()->toDateString() }}',time:'',slots:[],duration:0,loading:false,
choose(id){this.productId=id;this.loadSlots();window.scrollTo({top:0,behavior:'smooth'})},
async loadSlots(){this.time='';this.slots=[];if(!this.productId||!this.staffId||!this.date)return;this.loading=true;
try{let r=await fetch('{{ route('public.salon.slots',$tenant) }}?product_id='+this.productId+'&staff_id='+this.staffId+'&date='+this.date);let d=await r.json();this.slots=d.slots||[];this.duration=d.duration||0}catch(e){}this.loading=false}}}</script>
</body></html>

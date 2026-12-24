@extends('layouts.tenant')
@section('title', 'Kitchen Display')
@section('heading', 'Kitchen Display')
@section('content')

<div class="mb-5 flex flex-wrap items-center gap-3">
    <p class="flex items-center gap-1.5 text-sm text-slate-500">
        <span class="relative flex h-2 w-2">
            <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-60"></span>
            <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
        </span>
        Live order flow — page refreshes every 30 seconds.
    </p>
    <a href="{{ route('tenant.kots', $tenant) }}" class="btn-secondary ml-auto !py-2">
        @include('partials.icon', ['name' => 'receipt', 'class' => 'h-4 w-4']) All KOTs
    </a>
</div>

<div class="grid items-start gap-5 md:grid-cols-3">
    @foreach(['pending' => ['New orders', 'bg-amber-500', 'border-l-amber-400', 'badge-amber', 'preparing', 'Start cooking'],
              'preparing' => ['Preparing', 'bg-indigo-500', 'border-l-indigo-500', 'badge-indigo', 'ready', 'Mark ready'],
              'ready' => ['Ready to serve', 'bg-emerald-500', 'border-l-emerald-500', 'badge-green', 'served', 'Mark served']] as $status => [$title, $dot, $accent, $badge, $next, $btn])
        <section class="rounded-xl bg-slate-100/70 p-3 ring-1 ring-inset ring-slate-200/70">
            <h3 class="flex items-center gap-2 px-1 pb-3 pt-1 text-sm font-bold uppercase tracking-wide text-slate-700">
                <span class="h-2.5 w-2.5 rounded-full {{ $dot }}"></span>
                {{ $title }}
                <span class="{{ $badge }} ml-auto">{{ $columns[$status]->count() }}</span>
            </h3>
            <div class="space-y-3">
                @forelse($columns[$status] as $order)
                    <article class="card border-l-4 {{ $accent }} p-4">
                        <div class="flex items-center gap-2">
                            <p class="font-bold text-slate-900">{{ $order->order_no }}</p>
                            <span class="badge-slate capitalize">{{ str_replace('_', '-', $order->type) }}</span>
                            <span class="ml-auto inline-flex shrink-0 items-center gap-1 text-xs font-medium text-slate-500">
                                @include('partials.icon', ['name' => 'clock', 'class' => 'h-3.5 w-3.5']) {{ $order->created_at->diffForHumans() }}
                            </span>
                        </div>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ $order->kot_no }}
                            @if($order->table) · {{ $order->table->name }} @endif
                            @if($order->customer_name) · {{ $order->customer_name }} @endif
                        </p>

                        <ul class="mt-3 divide-y divide-slate-100 border-y border-slate-100">
                            @foreach($order->items as $item)
                                <li class="flex items-start gap-2.5 py-2 text-sm">
                                    <span class="grid h-6 min-w-[24px] shrink-0 place-items-center rounded-md bg-slate-100 px-1 text-xs font-bold text-slate-700">{{ $item->qty }}×</span>
                                    <span class="min-w-0">
                                        <span class="font-semibold leading-snug text-slate-800">{{ $item->name }}</span>
                                        @if($item->variant_name)<span class="text-xs font-medium text-indigo-600">({{ $item->variant_name }})</span>@endif
                                        @if($item->addons)
                                            <span class="block text-xs text-slate-500">+ {{ collect($item->addons)->pluck('name')->join(', ') }}</span>
                                        @endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        @if($order->notes)
                            <p class="mt-3 rounded-lg bg-amber-50 px-3 py-2 text-xs font-medium leading-relaxed text-amber-800 ring-1 ring-inset ring-amber-600/20">
                                {{ $order->notes }}
                            </p>
                        @endif

                        <div class="mt-4 flex gap-2">
                            <form method="POST" action="{{ route('tenant.kitchen.status', [$tenant, $order]) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="btn-primary w-full !py-2 text-sm">
                                    {{ $btn }} @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])
                                </button>
                            </form>
                            <a href="{{ route('tenant.kot.show', [$tenant, $order]) }}" target="_blank"
                               class="btn-secondary !px-3 !py-2 text-sm" title="Print KOT" aria-label="Print KOT">
                                @include('partials.icon', ['name' => 'document', 'class' => 'h-4 w-4'])
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="rounded-xl border border-dashed border-slate-300 bg-white/60 px-4 py-8 text-center text-sm text-slate-400">
                        Nothing here right now
                    </p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
@endsection

@push('scripts')
<script>setTimeout(() => location.reload(), 30000);</script>
@endpush

@extends('layouts.tenant')
@section('title', 'Kitchen Display')
@section('heading', '👨‍🍳 Kitchen Display')
@section('content')

<div class="flex items-center gap-3 mb-5">
    <p class="text-sm text-slate-500">Live order flow — page refreshes every 30 seconds.</p>
    <a href="{{ route('tenant.kots', $tenant) }}" class="btn-ghost !py-2 ml-auto">All KOTs</a>
</div>

<div class="grid md:grid-cols-3 gap-5 items-start">
    @foreach(['pending' => ['🆕 New Orders', 'border-amber-300 bg-amber-50', 'preparing', 'Start Cooking →'],
              'preparing' => ['🔥 Preparing', 'border-indigo-300 bg-indigo-50', 'ready', 'Mark Ready →'],
              'ready' => ['✅ Ready to Serve', 'border-emerald-300 bg-emerald-50', 'served', 'Served ✓']] as $status => [$title, $style, $next, $btn])
        <section>
            <h3 class="font-extrabold mb-3">{{ $title }}
                <span class="text-xs font-bold bg-white border rounded-full px-2 py-0.5">{{ $columns[$status]->count() }}</span></h3>
            <div class="space-y-3">
                @forelse($columns[$status] as $order)
                    <article class="rounded-3xl border-2 p-4 bg-white shadow-sm {{ $style }}">
                        <div class="flex items-center gap-2">
                            <p class="font-extrabold">{{ $order->order_no }}</p>
                            <span class="text-[11px] font-bold rounded-full bg-white border px-2 py-0.5 capitalize">{{ str_replace('_', '-', $order->type) }}</span>
                            <span class="ml-auto text-xs font-bold text-slate-500">{{ $order->created_at->diffForHumans() }}</span>
                        </div>
                        <p class="text-xs text-slate-500 mt-0.5">{{ $order->kot_no }}
                            @if($order->table) · {{ $order->table->name }} @endif
                            @if($order->customer_name) · {{ $order->customer_name }} @endif</p>
                        <ul class="mt-3 space-y-1.5 text-sm font-semibold">
                            @foreach($order->items as $item)
                                <li>{{ $item->qty }} × {{ $item->name }}
                                    @if($item->variant_name)<span class="text-cyan-600 text-xs">({{ $item->variant_name }})</span>@endif
                                    @if($item->addons)
                                        <span class="block text-xs text-slate-500 font-normal">+ {{ collect($item->addons)->pluck('name')->join(', ') }}</span>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if($order->notes)<p class="text-xs text-amber-700 font-semibold mt-2">📝 {{ $order->notes }}</p>@endif
                        <div class="flex gap-2 mt-4">
                            <form method="POST" action="{{ route('tenant.kitchen.status', [$tenant, $order]) }}" class="flex-1">
                                @csrf
                                <input type="hidden" name="status" value="{{ $next }}">
                                <button class="btn-primary w-full !py-2 text-sm">{{ $btn }}</button>
                            </form>
                            <a href="{{ route('tenant.kot.show', [$tenant, $order]) }}" target="_blank" class="btn-ghost !py-2 !px-3 text-sm">🖨️</a>
                        </div>
                    </article>
                @empty
                    <p class="rounded-3xl border-2 border-dashed border-slate-200 p-6 text-center text-sm text-slate-400">Nothing here</p>
                @endforelse
            </div>
        </section>
    @endforeach
</div>
@endsection

@push('scripts')
<script>setTimeout(() => location.reload(), 30000);</script>
@endpush

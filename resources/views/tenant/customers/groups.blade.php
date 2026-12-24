@extends('layouts.tenant')
@section('title', 'Customer Groups')
@section('heading', '🏷️ Customer Groups')
@section('content')

<div class="grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
    @forelse($groups as $g)
        <a href="{{ route('tenant.customers.index', [$tenant, 'group' => $g->group_name]) }}"
           class="card p-6 hover:shadow-lg hover:-translate-y-0.5 transition">
            <p class="text-3xl">{{ ['VIP' => '👑', 'Wholesale' => '📦', 'Student' => '🎓'][$g->group_name] ?? '👥' }}</p>
            <p class="text-xl font-extrabold mt-2">{{ $g->group_name }}</p>
            <p class="text-sm text-slate-500 mt-1">{{ $g->customers }} customers · ₹{{ number_format($g->spent) }} spent<br>⭐ {{ number_format($g->points) }} points</p>
        </a>
    @empty
        <div class="card p-10 text-center text-slate-500 sm:col-span-2 xl:col-span-4">No groups yet.</div>
    @endforelse
</div>

<form method="POST" action="{{ route('tenant.customer-groups.assign', $tenant) }}" class="card p-5 mt-5">
    @csrf
    <h3 class="font-extrabold text-lg">Move customer to group</h3>
    <div class="grid sm:grid-cols-4 gap-3 mt-4">
        <select name="customer_id" required class="input sm:col-span-2">
            <option value="">Select customer</option>
            @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} · {{ $c->group_name }}</option>@endforeach
        </select>
        <input name="group_name" required class="input" list="group-list" placeholder="Group (VIP, Wholesale...)">
        <datalist id="group-list"><option value="Regular"><option value="VIP"><option value="Wholesale"><option value="Student"></datalist>
        <input name="tags" class="input" placeholder="Tags: weekly, cake-lover">
    </div>
    <button class="btn-primary mt-4">Save Group</button>
    <a href="{{ route('tenant.campaigns', $tenant) }}" class="btn-ghost ml-2">📣 Group ne offer moklo</a>
</form>
@endsection

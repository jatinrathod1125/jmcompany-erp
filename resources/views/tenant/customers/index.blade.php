@extends('layouts.tenant')
@section('title', 'Customers')
@section('heading', 'Customers')
@section('content')

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
    @foreach([['Total Customers', $stats['total']], ['Loyalty Points', number_format($stats['points'])], ['Total Due', '₹'.number_format($stats['due'])]] as [$label, $value])
        <div class="card p-5"><p class="kpi-label">{{ $label }}</p>
        <p class="kpi-value">{{ $value }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-5 mt-5 items-start">
    <form method="POST" action="{{ route('tenant.customers.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="section-title">Add customer</h3>
        <label class="label mt-4">Name</label><input name="name" required class="input">
        <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
            <div><label class="label">Phone</label><input name="phone" class="input" placeholder="98XXXXXXXX"></div>
            <div><label class="label">Group</label>
                <select name="group_name" class="input"><option>Regular</option><option>VIP</option><option>Wholesale</option><option>Student</option></select></div>
            <div><label class="label">Birthday</label><input name="birthday" type="date" class="input"></div>
            <div><label class="label">Tags</label><input name="tags" class="input" placeholder="cake-lover, weekly"></div>
        </div>
        <label class="label mt-3">Email</label><input name="email" type="email" class="input">
        <label class="label mt-3">Address</label><input name="address" class="input">
        <button class="btn-primary mt-4 min-h-[44px] w-full">Save Customer</button>
    </form>

    <div class="card lg:col-span-2 overflow-hidden">
        <form method="GET" class="flex flex-wrap gap-2 p-4 border-b border-slate-100">
            <input name="search" value="{{ request('search') }}" class="input flex-1 min-w-[160px]" placeholder="Name / phone search">
            <select name="group" class="input !w-full sm:!w-40" onchange="this.form.submit()">
                <option value="">All groups</option>
                @foreach($groups as $g)<option @selected(request('group') === $g)>{{ $g }}</option>@endforeach
            </select>
            <button class="btn-secondary min-h-[44px]">@include('partials.icon', ['name' => 'search', 'class' => 'h-4 w-4']) Search</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]">
            <thead><tr>
                <th class="th">Customer</th><th class="th">Group</th><th class="th text-right">Orders</th>
                <th class="th text-right">Spent</th><th class="th text-right">Points</th><th class="th text-right">History</th></tr></thead>
            <tbody>
            @forelse($customers as $c)
                <tr class="hover:bg-slate-50">
                    <td class="td"><div class="flex items-center gap-3">
                        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-full bg-indigo-50 text-sm font-bold text-indigo-700 ring-1 ring-inset ring-indigo-600/15">{{ strtoupper(substr($c->name, 0, 1)) }}</span>
                        <span><span class="block font-semibold text-slate-900">{{ $c->name }}</span><span class="text-xs text-slate-400">{{ $c->phone ?? '—' }}</span></span></div></td>
                    <td class="td"><span class="badge-indigo">{{ $c->group_name }}</span></td>
                    <td class="td text-right">{{ $c->total_orders }}</td>
                    <td class="td text-right font-semibold text-slate-900">₹{{ number_format($c->total_spent) }}</td>
                    <td class="td text-right"><span class="badge-amber">{{ $c->loyalty_points }} pts</span></td>
                    <td class="td text-right"><a class="inline-flex min-h-[44px] items-center gap-1 font-semibold text-indigo-600 hover:underline" href="{{ route('tenant.customers.show', [$tenant, $c]) }}">View @include('partials.icon', ['name' => 'arrow', 'class' => 'h-4 w-4'])</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="td py-10 text-center text-slate-500">No customers yet.</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $customers->links() }}</div>
    </div>
</div>
@endsection

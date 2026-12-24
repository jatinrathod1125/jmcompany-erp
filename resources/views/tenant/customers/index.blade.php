@extends('layouts.tenant')
@section('title', 'Customers')
@section('heading', '👥 Customers')
@section('content')

<div class="grid grid-cols-3 gap-4">
    @foreach([['Total Customers', $stats['total']], ['Loyalty Points', number_format($stats['points'])], ['Total Due', '₹'.number_format($stats['due'])]] as [$label, $value])
        <div class="card p-5"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">{{ $label }}</p>
        <p class="text-2xl sm:text-3xl font-extrabold mt-1.5">{{ $value }}</p></div>
    @endforeach
</div>

<div class="grid lg:grid-cols-3 gap-5 mt-5 items-start">
    <form method="POST" action="{{ route('tenant.customers.store', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="font-extrabold text-lg">Add customer</h3>
        <label class="label mt-4">Name</label><input name="name" required class="input">
        <div class="grid grid-cols-2 gap-3 mt-3">
            <div><label class="label">Phone</label><input name="phone" class="input" placeholder="98XXXXXXXX"></div>
            <div><label class="label">Group</label>
                <select name="group_name" class="input"><option>Regular</option><option>VIP</option><option>Wholesale</option><option>Student</option></select></div>
            <div><label class="label">Birthday</label><input name="birthday" type="date" class="input"></div>
            <div><label class="label">Tags</label><input name="tags" class="input" placeholder="cake-lover, weekly"></div>
        </div>
        <label class="label mt-3">Email</label><input name="email" type="email" class="input">
        <label class="label mt-3">Address</label><input name="address" class="input">
        <button class="btn-primary w-full mt-4">Save Customer</button>
    </form>

    <div class="card lg:col-span-2 overflow-hidden">
        <form method="GET" class="flex flex-wrap gap-2 p-4 border-b border-slate-100">
            <input name="search" value="{{ request('search') }}" class="input flex-1 min-w-[160px]" placeholder="🔍 Name / phone search">
            <select name="group" class="input !w-40" onchange="this.form.submit()">
                <option value="">All groups</option>
                @foreach($groups as $g)<option @selected(request('group') === $g)>{{ $g }}</option>@endforeach
            </select>
            <button class="btn-ghost">Search</button>
        </form>
        <div class="overflow-x-auto"><table class="w-full text-sm min-w-[640px]">
            <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b border-slate-100">
                <th class="px-5 py-3">Customer</th><th class="px-3 py-3">Group</th><th class="px-3 py-3 text-right">Orders</th>
                <th class="px-3 py-3 text-right">Spent</th><th class="px-3 py-3 text-right">Points</th><th class="px-5 py-3 text-right">History</th></tr></thead>
            <tbody>
            @forelse($customers as $c)
                <tr class="border-b border-slate-50 hover:bg-slate-50">
                    <td class="px-5 py-3"><div class="flex items-center gap-3">
                        <span class="h-10 w-10 rounded-xl brand-gradient text-white grid place-items-center font-extrabold shrink-0">{{ strtoupper(substr($c->name, 0, 1)) }}</span>
                        <span><span class="font-bold block">{{ $c->name }}</span><span class="text-xs text-slate-400">{{ $c->phone ?? '—' }}</span></span></div></td>
                    <td class="px-3 py-3"><span class="text-xs font-bold bg-indigo-50 text-indigo-600 rounded-full px-2.5 py-1">{{ $c->group_name }}</span></td>
                    <td class="px-3 py-3 text-right">{{ $c->total_orders }}</td>
                    <td class="px-3 py-3 text-right font-bold">₹{{ number_format($c->total_spent) }}</td>
                    <td class="px-3 py-3 text-right font-bold text-amber-600">⭐ {{ $c->loyalty_points }}</td>
                    <td class="px-5 py-3 text-right"><a class="font-bold text-indigo-600 hover:underline" href="{{ route('tenant.customers.show', [$tenant, $c]) }}">View →</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="px-5 py-10 text-center text-slate-500">No customers yet.</td></tr>
            @endforelse
            </tbody></table></div>
        <div class="p-4">{{ $customers->links() }}</div>
    </div>
</div>
@endsection

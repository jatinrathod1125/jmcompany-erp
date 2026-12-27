@extends('layouts.admin')
@section('title','Leads')
@section('heading','Leads / Demo Requests')
@section('admin-content')

<div class="mb-5 flex flex-wrap gap-2">
  <a href="{{ route('admin.leads') }}" class="btn-secondary !py-1.5">All</a>
  @foreach(\App\Models\Lead::STATUSES as $s)
    <a href="{{ route('admin.leads',['status'=>$s]) }}" class="btn-secondary !py-1.5 capitalize">{{ str_replace('_',' ',$s) }} ({{ $counts[$s] ?? 0 }})</a>
  @endforeach
</div>
<div class="card p-5 sm:p-6"><div class="overflow-x-auto"><table class="w-full min-w-[820px] text-sm">
  <thead><tr><th class="th">Lead</th><th class="th">Business</th><th class="th">Contact</th><th class="th">Message</th><th class="th">When</th><th class="th">Status</th></tr></thead>
  <tbody>@forelse($leads as $lead)<tr class="hover:bg-slate-50">
    <td class="td font-semibold">{{ $lead->name }}</td>
    <td class="td">{{ $lead->business_name }}<span class="block capitalize text-[12px] text-slate-400">{{ $lead->business_type }} · {{ $lead->city }}</span></td>
    <td class="td"><a class="text-indigo-600" href="tel:{{ $lead->phone }}">{{ $lead->phone }}</a>
      @if($lead->email)<span class="block text-[12px] text-slate-400">{{ $lead->email }}</span>@endif
      <a class="text-[12px] font-semibold text-emerald-600" target="_blank" href="https://wa.me/91{{ preg_replace('/\D/','',$lead->phone) }}">WhatsApp</a></td>
    <td class="td max-w-[260px] text-slate-500">{{ $lead->message }}</td>
    <td class="td whitespace-nowrap text-slate-500">{{ $lead->created_at->diffForHumans() }}</td>
    <td class="td"><form method="POST" action="{{ route('admin.leads.status',$lead) }}">@csrf
      <select name="status" onchange="this.form.submit()" class="input !w-auto !py-1.5 capitalize">
        @foreach(\App\Models\Lead::STATUSES as $s)<option value="{{ $s }}" @selected($lead->status===$s)>{{ str_replace('_',' ',$s) }}</option>@endforeach
      </select></form></td></tr>
  @empty<tr><td colspan="6" class="td py-10 text-center text-slate-400">No leads yet. Landing demo form feeds this list.</td></tr>@endforelse</tbody></table></div>
  <div class="mt-4">{{ $leads->links() }}</div></div>
@endsection

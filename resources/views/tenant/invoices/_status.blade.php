@php $colors = ['paid'=>'bg-emerald-50 text-emerald-600','partial'=>'bg-amber-50 text-amber-600','unpaid'=>'bg-rose-50 text-rose-600','refunded'=>'bg-slate-100 text-slate-500']; @endphp
<span class="text-xs font-bold uppercase rounded-full px-2.5 py-1 {{ $colors[$status] ?? 'bg-slate-100' }}">{{ $status }}</span>

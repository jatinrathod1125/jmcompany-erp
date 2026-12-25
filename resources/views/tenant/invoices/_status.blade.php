@php $colors = ['paid'=>'badge-green','partial'=>'badge-amber','unpaid'=>'badge-red','refunded'=>'badge-slate']; @endphp
<span class="{{ $colors[$status] ?? 'badge-slate' }} uppercase">{{ $status }}</span>

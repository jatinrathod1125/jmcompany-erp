{{-- date range filter shared by all reports (55-60) --}}
<form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="text-xs font-bold uppercase text-slate-400">From</label>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="input mt-1">
    </div>
    <div>
        <label class="text-xs font-bold uppercase text-slate-400">To</label>
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="input mt-1">
    </div>
    <button class="btn-primary">Apply</button>
    <div class="flex gap-2 ml-auto">
        @foreach([7 => '7 days', 30 => '30 days', 90 => '90 days'] as $days => $label)
            <a href="?from={{ now()->subDays($days - 1)->toDateString() }}&to={{ now()->toDateString() }}"
               class="btn-ghost !px-3 !py-1.5 text-sm">{{ $label }}</a>
        @endforeach
    </div>
</form>

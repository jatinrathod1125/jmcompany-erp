{{-- date range filter shared by all reports (55-60) --}}
<form method="GET" class="card p-4 flex flex-wrap items-end gap-3">
    <div>
        <label class="label">From</label>
        <input type="date" name="from" value="{{ $from->toDateString() }}" class="input min-h-[44px]">
    </div>
    <div>
        <label class="label">To</label>
        <input type="date" name="to" value="{{ $to->toDateString() }}" class="input min-h-[44px]">
    </div>
    <button class="btn-primary min-h-[44px]">Apply</button>
    @error('from') <p class="w-full text-[13px] text-rose-600">{{ $message }}</p> @enderror
    @error('to') <p class="w-full text-[13px] text-rose-600">{{ $message }}</p> @enderror
    <div class="flex gap-2 ml-auto">
        @foreach([7 => '7 days', 30 => '30 days', 90 => '90 days'] as $days => $label)
            <a href="?from={{ now()->subDays($days - 1)->toDateString() }}&to={{ now()->toDateString() }}"
               class="btn-ghost !px-3 !py-1.5 text-sm min-h-[44px]">{{ $label }}</a>
        @endforeach
    </div>
</form>

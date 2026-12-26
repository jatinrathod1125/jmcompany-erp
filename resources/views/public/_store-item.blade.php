<article class="card flex flex-col overflow-hidden transition hover:shadow-md"
         x-show="!search || '{{ strtolower(addslashes($product->name)) }}'.includes(search.toLowerCase())">
    <div class="relative">
        <img loading="lazy" decoding="async" src="{{ $product->image_url }}" alt="{{ $product->name }}"
             class="aspect-[4/3] w-full bg-slate-100 object-cover">
        <span class="absolute left-2.5 top-2.5 grid h-4 w-4 place-items-center rounded-[4px] border-2 bg-white {{ $product->food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600' }}"
              title="{{ $product->food_type === 'veg' ? 'Veg' : 'Non-veg' }}">
            <span class="h-1.5 w-1.5 rounded-full {{ $product->food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
        </span>
        @if($product->is_featured)
            <span class="badge-amber absolute right-2.5 top-2.5 !bg-white/95">
                @include('partials.icon', ['name' => 'star', 'class' => 'h-3 w-3']) Popular
            </span>
        @endif
    </div>
    <div class="flex flex-1 flex-col p-4">
        <h3 class="font-semibold leading-snug text-slate-900">{{ $product->name }}</h3>
        @if($product->description)
            <p class="mt-1 line-clamp-2 text-[13px] leading-relaxed text-slate-500">{{ $product->description }}</p>
        @endif
        @if($product->variants->isNotEmpty())
            <p class="mt-1.5 text-xs text-slate-400">{{ $product->variants->map(fn($v) => $v->name . ' ₹' . number_format($v->price))->join(' · ') }}</p>
        @endif
        <div class="mt-auto flex items-center justify-between pt-3.5">
            <p class="text-[15px] font-bold text-slate-900">₹{{ number_format($product->price) }}</p>
            <div x-show="qtyOf({{ $product->id }}) === 0">
                <button @click="add({{ $product->id }}, @js($product->name), {{ (float) $product->price }}, @js($product->image_url))"
                        class="btn-primary !px-4 !py-1.5 !text-[13px]">
                    @include('partials.icon', ['name' => 'plus', 'class' => 'h-3.5 w-3.5']) Add
                </button>
            </div>
            <div x-show="qtyOf({{ $product->id }}) > 0" x-cloak
                 class="inline-flex items-center rounded-lg bg-indigo-600 text-white shadow-sm">
                <button @click="dec({{ $product->id }})" class="grid h-8 w-8 place-items-center rounded-l-lg hover:bg-indigo-700" aria-label="Remove one">−</button>
                <span class="w-6 text-center text-sm font-bold" x-text="qtyOf({{ $product->id }})"></span>
                <button @click="add({{ $product->id }}, @js($product->name), {{ (float) $product->price }}, @js($product->image_url))"
                        class="grid h-8 w-8 place-items-center rounded-r-lg hover:bg-indigo-700" aria-label="Add one">+</button>
            </div>
        </div>
    </div>
</article>

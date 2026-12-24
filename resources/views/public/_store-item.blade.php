<article class="bg-white rounded-2xl border border-slate-100 shadow-sm p-4 flex gap-4"
         x-show="!search || '{{ strtolower(addslashes($product->name)) }}'.includes(search.toLowerCase())">
    @if($product->image)
        <img src="{{ $product->image_url }}" class="h-20 w-20 rounded-xl object-cover shrink-0">
    @endif
    <div class="flex-1 min-w-0">
        <div class="flex items-start gap-2">
            <span class="mt-1 h-4 w-4 shrink-0 rounded border-2 grid place-items-center {{ $product->food_type === 'veg' ? 'border-emerald-600' : 'border-rose-600' }}">
                <span class="h-2 w-2 rounded-full {{ $product->food_type === 'veg' ? 'bg-emerald-600' : 'bg-rose-600' }}"></span>
            </span>
            <h3 class="font-bold flex-1">{{ $product->name }}
                @if($product->is_featured)<span class="text-xs bg-amber-100 text-amber-700 rounded-full px-2 py-0.5 font-bold">★ Popular</span>@endif
            </h3>
        </div>
        @if($product->description)<p class="text-sm text-slate-500 mt-1 line-clamp-2">{{ $product->description }}</p>@endif
        @if($product->variants->isNotEmpty())
            <p class="text-xs text-slate-500 mt-1">{{ $product->variants->map(fn($v) => $v->name . ' ₹' . number_format($v->price))->join(' · ') }}</p>
        @endif
        <div class="flex items-center justify-between mt-3">
            <p class="font-extrabold text-indigo-600">₹{{ number_format($product->price) }}</p>
            <button @click="add({{ $product->id }}, @js($product->name), {{ (float) $product->price }})"
                    class="brand-gradient text-white text-sm font-bold rounded-xl px-4 py-2">
                Add <span x-show="qtyOf({{ $product->id }}) > 0" x-text="'· ' + qtyOf({{ $product->id }})"></span>
            </button>
        </div>
    </div>
</article>

<div class="overflow-x-auto"><table class="w-full min-w-[420px] text-sm">
    <thead><tr>
        <th class="th">Item</th><th class="th text-center">Qty</th><th class="th text-right">Rate</th><th class="th text-right">Amount</th></tr></thead>
    <tbody>
        @foreach([['Chocolate Truffle Cake', 1, 550], ['Veg Puff', 2, 25], ['Cold Coffee', 1, 120]] as [$name, $qty, $price])
            <tr><td class="td font-semibold text-slate-900">{{ $name }}</td>
            <td class="td text-center">{{ $qty }}</td><td class="td text-right">₹{{ $price }}</td>
            <td class="td text-right font-semibold text-slate-900">₹{{ number_format($qty * $price) }}</td></tr>
        @endforeach
    </tbody>
</table></div>
<div class="mt-4 ml-auto w-full max-w-52 space-y-1.5 text-sm">
    <p class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-bold">₹720</span></p>
    <p class="flex justify-between" x-show="show_gst"><span class="text-slate-500">GST 5%</span><span class="font-bold">₹36</span></p>
    <p class="flex justify-between border-t pt-2 text-base"><span class="font-bold">Total</span>
       <span class="font-bold" :style="`color:${color}`">₹756</span></p>
</div>

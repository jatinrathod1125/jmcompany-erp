<table class="w-full text-sm">
    <thead><tr class="text-left text-xs uppercase tracking-wide text-slate-400 border-b">
        <th class="py-2">Item</th><th class="py-2 text-center">Qty</th><th class="py-2 text-right">Rate</th><th class="py-2 text-right">Amount</th></tr></thead>
    <tbody>
        @foreach([['Chocolate Truffle Cake', 1, 550], ['Veg Puff', 2, 25], ['Cold Coffee', 1, 120]] as [$name, $qty, $price])
            <tr class="border-b border-slate-50"><td class="py-2.5 font-semibold">{{ $name }}</td>
            <td class="py-2.5 text-center">{{ $qty }}</td><td class="py-2.5 text-right">₹{{ $price }}</td>
            <td class="py-2.5 text-right font-bold">₹{{ number_format($qty * $price) }}</td></tr>
        @endforeach
    </tbody>
</table>
<div class="mt-4 ml-auto w-52 space-y-1.5 text-sm">
    <p class="flex justify-between"><span class="text-slate-500">Subtotal</span><span class="font-bold">₹720</span></p>
    <p class="flex justify-between" x-show="show_gst"><span class="text-slate-500">GST 5%</span><span class="font-bold">₹36</span></p>
    <p class="flex justify-between border-t pt-2 text-base"><span class="font-extrabold">Total</span>
       <span class="font-extrabold" :style="`color:${color}`">₹756</span></p>
</div>

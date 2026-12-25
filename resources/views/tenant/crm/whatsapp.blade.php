@extends('layouts.tenant')
@section('title', 'WhatsApp Messages')
@section('heading', 'WhatsApp Messages')
@section('content')

@php
    $customerList = $customers->map(fn ($c) => ['name' => $c->name, 'phone' => preg_replace('/\D/', '', $c->phone ?? '')])->values();
    $templateList = collect($templates)->map(fn ($msg, $name) => ['name' => $name, 'message' => $msg])->values();
@endphp

<div class="grid lg:grid-cols-3 gap-5 items-start" x-data="wa()">
    <div class="card p-5 lg:col-span-2">
        <h3 class="section-title">Send message</h3>
        <div class="grid sm:grid-cols-2 gap-3 mt-4">
            <div><label class="label">Customer</label>
                <select x-model="customerIndex" class="input">
                    <option value="">Select customer</option>
                    <template x-for="(c, i) in customers" :key="i"><option :value="i" x-text="c.name + ' · ' + c.phone"></option></template>
                </select></div>
            <div><label class="label">Template</label>
                <select x-model="templateIndex" @change="useTemplate()" class="input">
                    <template x-for="(t, i) in templates" :key="i"><option :value="i" x-text="t.name"></option></template>
                </select></div>
        </div>
        <label class="label mt-4">Message <span class="text-slate-400 font-normal">({name}, {business}, {due}, {coupon} auto fill)</span></label>
        <textarea x-model="message" rows="4" class="input"></textarea>
        <div class="mt-4 whitespace-pre-line rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700" x-text="preview || 'Preview ahi dekhase...'"></div>
        <a :href="link" target="_blank" class="btn-primary mt-4 min-h-[44px] w-full"
           :class="!link && 'opacity-40 pointer-events-none'">@include('partials.icon', ['name' => 'phone', 'class' => 'h-4 w-4']) Open WhatsApp &amp; Send</a>
    </div>

    <form method="POST" action="{{ route('tenant.whatsapp.save', $tenant) }}" class="card p-5">
        @csrf
        <h3 class="section-title">Save template</h3>
        <label class="label mt-4">Template name</label>
        <input name="name" required class="input" placeholder="e.g. Festival Offer">
        <label class="label mt-3">Message</label>
        <textarea name="message" required rows="4" class="input" placeholder="Hello {name}, {business} ma special offer chhe!"></textarea>
        <button class="btn-primary mt-4 min-h-[44px] w-full">Save Template</button>
        <div class="mt-5 space-y-2">
            @foreach($templates as $name => $msg)
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-3 text-sm">
                    <p class="font-semibold text-slate-900">{{ $name }}</p><p class="text-slate-500 mt-0.5">{{ $msg }}</p></div>
            @endforeach
        </div>
    </form>
</div>
@endsection
@push('scripts')<script>
const waCustomers = @json($customerList);
const waTemplates = @json($templateList);
const waBusiness = @json($tenant->name);
function wa() {
    const customers = waCustomers, templates = waTemplates, business = waBusiness;
    return {
        customers, templates, customerIndex: '', templateIndex: 0,
        message: templates[0]?.message || '',
        useTemplate() { this.message = this.templates[this.templateIndex]?.message || ''; },
        get customer() { return this.customers[this.customerIndex]; },
        get preview() {
            return this.message
                .replaceAll('{name}', this.customer?.name || 'Customer')
                .replaceAll('{business}', business)
                .replaceAll('{due}', '500').replaceAll('{coupon}', 'WELCOME10');
        },
        get link() {
            if (!this.customer?.phone) return '';
            return 'https://wa.me/91' + this.customer.phone + '?text=' + encodeURIComponent(this.preview);
        },
    };
}
</script>@endpush

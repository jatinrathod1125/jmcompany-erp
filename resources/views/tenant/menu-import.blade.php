@extends('layouts.tenant')
@section('title', 'AI Menu Import')
@section('heading', 'AI Menu Import')
@section('content')

<div class="card mb-5 p-5 sm:p-6">
    <div class="flex items-start gap-3">
        <span class="grid h-10 w-10 shrink-0 place-items-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/10">@include('partials.icon', ['name' => 'sparkles', 'class' => 'h-5 w-5'])</span>
        <div>
    <h2 class="section-title">Menu photo upload karo, products ready</h2>
    <p class="mt-1 max-w-2xl text-sm text-slate-500">
        Upload your printed menu photo or PDF — AI reads item names, categories and prices.
        You review everything in a grid before saving, nothing is added blindly.
    </p>
    @if($activeProvider)
        <span class="badge-green mt-3">{{ $activeProvider['label'] }} connected · {{ $activeProvider['model'] }}</span>
    @else
        <span class="badge-amber mt-3">Smart parser mode — add a free AI key below for photo reading</span>
    @endif
        </div>
    </div>
</div>

<div class="card mb-5 p-5 sm:p-6">
    <h3 class="section-title">Free AI providers</h3>
    <p class="mt-1 text-sm text-slate-500">
        Photo reading uses the first key found, in this order. Keys live in server env vars only —
        never in code. After adding a key, redeploy / restart the app.
    </p>
    <div class="mt-4 grid gap-3 md:grid-cols-3">
        @foreach($providers as $provider)
            <div class="rounded-xl border {{ $provider['configured'] ? 'border-emerald-200 bg-emerald-50/50' : 'border-slate-200 bg-slate-50' }} p-4">
                <div class="flex items-center gap-2">
                    <p class="text-sm font-semibold text-slate-900">{{ $provider['label'] }}</p>
                    <span class="{{ $provider['configured'] ? 'badge-green' : 'badge-slate' }} ml-auto">
                        {{ $provider['configured'] ? 'Connected' : 'Not set' }}
                    </span>
                </div>
                <p class="mt-1.5 text-[13px] text-slate-500">{{ $provider['free_note'] }}</p>
                <p class="mt-2 font-mono text-[12px] text-slate-600">{{ $provider['env'] }}=your-free-key</p>
                <p class="font-mono text-[12px] text-slate-400">{{ $provider['model_env'] }}={{ $provider['model'] }}</p>
                <a href="{{ $provider['signup_url'] }}" target="_blank" rel="noopener"
                   class="mt-2.5 inline-flex min-h-[44px] items-center gap-1 text-[13px] font-semibold text-indigo-600 hover:text-indigo-800">
                    Get free key @include('partials.icon', ['name' => 'arrow', 'class' => 'h-3.5 w-3.5'])
                </a>
            </div>
        @endforeach
    </div>
    <p class="mt-3 text-[13px] text-slate-500">
        No key? Paste menu text or use the sample — the smart parser still works.
        PDF menus need Gemini; Groq / OpenRouter read photos.
    </p>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('tenant.menu-import.parse', $tenant) }}"
      class="grid lg:grid-cols-2 gap-5">
    @csrf
    <div class="card p-5 sm:p-6">
        <h3 class="section-title">1. Upload menu photo / PDF</h3>
        <label id="drop-zone" class="mt-4 grid min-h-[44px] cursor-pointer place-items-center rounded-xl border-2 border-dashed border-slate-300 bg-white px-6 py-10 text-center transition hover:border-indigo-400 hover:bg-slate-50">
            <span class="grid h-12 w-12 place-items-center rounded-lg bg-indigo-50 text-indigo-600 ring-1 ring-inset ring-indigo-600/10">@include('partials.icon', ['name' => 'document', 'class' => 'h-6 w-6'])</span>
            <span class="mt-3 text-sm font-semibold text-slate-900">Tap to choose photo or PDF</span>
            <span class="text-sm text-slate-500">JPG, PNG, PDF up to 8 MB</span>
            <span id="file-name" class="text-sm font-semibold text-indigo-600 mt-2"></span>
            <input type="file" name="menu_file" accept="image/*,.pdf,.txt" class="hidden"
                   onchange="document.getElementById('file-name').textContent = this.files[0]?.name || ''">
        </label>
        <img id="menu-preview" class="mx-auto mt-4 hidden max-h-56 rounded-xl border border-slate-200">
    </div>

    <div class="card p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2">
            <h3 class="section-title">2. Or paste menu text</h3>
            <button type="button" id="sample-btn" class="btn-ghost min-h-[44px] text-sm">Try sample menu</button>
        </div>
        <textarea name="menu_text" id="menu-text" rows="11" class="input mt-4 font-mono !text-sm"
                  placeholder="CAKES&#10;Chocolate Cake 500g .... 450&#10;Veg Puff .... 25"></textarea>
        <button class="btn-primary mt-4 min-h-[44px] w-full !py-3">@include('partials.icon', ['name' => 'sparkles', 'class' => 'h-4 w-4']) Read Menu with AI</button>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $('#sample-btn').on('click', function () {
        $('#menu-text').val(@json($sample));
        Swal.fire({ icon: 'success', title: 'Sample menu loaded', text: 'Now tap "Read Menu with AI"', timer: 1600, showConfirmButton: false });
    });
    $('input[name=menu_file]').on('change', function () {
        const file = this.files[0];
        if (file && file.type.startsWith('image/')) {
            $('#menu-preview').attr('src', URL.createObjectURL(file)).removeClass('hidden');
        }
    });
</script>
@endpush

@extends('layouts.tenant')
@section('title', 'AI Menu Import')
@section('heading', '✨ AI Menu Import')
@section('content')

<div class="rounded-3xl text-white p-6 sm:p-8 mb-5"
     style="background: radial-gradient(500px 220px at 90% 0%, rgba(6,182,212,.55), transparent 60%), linear-gradient(120deg,#312e81,#1d4ed8 60%,#0e7490)">
    <h2 class="text-2xl font-extrabold">Menu photo upload karo, products ready</h2>
    <p class="text-slate-200 mt-2 max-w-2xl text-sm sm:text-base">
        Upload your printed menu photo or PDF — AI reads item names, categories and prices.
        You review everything in a grid before saving, nothing is added blindly.
    </p>
    <span class="inline-block mt-4 text-xs font-bold rounded-full px-3 py-1 {{ $hasGemini ? 'bg-emerald-400/20 text-emerald-200' : 'bg-amber-400/20 text-amber-200' }}">
        {{ $hasGemini ? '● Gemini AI connected' : '● Smart parser mode — add GEMINI_API_KEY in .env for photo AI' }}
    </span>
</div>

<form method="POST" enctype="multipart/form-data" action="{{ route('tenant.menu-import.parse', $tenant) }}"
      class="grid lg:grid-cols-2 gap-5">
    @csrf
    <div class="card p-5 sm:p-6">
        <h3 class="font-extrabold">1. Upload menu photo / PDF</h3>
        <label id="drop-zone" class="mt-4 grid place-items-center rounded-3xl border-2 border-dashed border-indigo-200 bg-indigo-50/50 px-6 py-10 text-center cursor-pointer hover:border-indigo-400 transition">
            <span class="text-5xl">📸</span>
            <span class="font-bold mt-3">Tap to choose photo or PDF</span>
            <span class="text-sm text-slate-500">JPG, PNG, PDF up to 8 MB</span>
            <span id="file-name" class="text-sm font-semibold text-indigo-600 mt-2"></span>
            <input type="file" name="menu_file" accept="image/*,.pdf,.txt" class="hidden"
                   onchange="document.getElementById('file-name').textContent = this.files[0]?.name || ''">
        </label>
        <img id="menu-preview" class="hidden mt-4 max-h-56 mx-auto rounded-2xl">
    </div>

    <div class="card p-5 sm:p-6">
        <div class="flex items-center justify-between gap-2">
            <h3 class="font-extrabold">2. Or paste menu text</h3>
            <button type="button" id="sample-btn" class="text-sm font-bold text-indigo-600">Try sample menu</button>
        </div>
        <textarea name="menu_text" id="menu-text" rows="11" class="input mt-4 font-mono !text-sm"
                  placeholder="CAKES&#10;Chocolate Cake 500g .... 450&#10;Veg Puff .... 25"></textarea>
        <button class="btn-primary w-full mt-4 !py-3 text-base">✨ Read Menu with AI</button>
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

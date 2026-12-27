<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="@yield('meta_description', 'JM Company — smart business ERP for bakery, cafe, restaurant, salon, kirana and pharmacy. Billing, inventory, CRM, GST invoices and reports in one dashboard.')">
    <title>@yield('title', 'JM Company') — Smart Business ERP</title>
    <link rel="icon" href="{{ asset('images/logo-mark.png') }}">
    <link rel="preconnect" href="https://images.unsplash.com">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    @stack('head')
</head>
<body class="font-sans bg-slate-50 text-slate-900 antialiased">
    @if(session('success'))
        <div id="flash-data" data-type="success" data-message="{{ session('success') }}"></div>
    @elseif(session('error'))
        <div id="flash-data" data-type="error" data-message="{{ session('error') }}"></div>
    @endif

    @yield('content')
    @stack('scripts')
</body>
</html>

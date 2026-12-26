{{-- Tenant theme colour -> CSS variables. Pair with class="tenant-themed"
     on <body>; the overrides live in resources/css/app.css. The value is
     validated hex (Tenant::themeColor), never raw user input. --}}
<style>body.tenant-themed{ {!! $tenant->themeCssVars() !!} }</style>

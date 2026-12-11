<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Sign in' }} · 48Source</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Onest:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/extra.css') }}?v={{ filemtime(public_path('css/extra.css')) }}">
    <script>window.I18N = @json(\App\Support\Translator::forScripts())</script>
    <meta name="user-tz" content="{{ \App\Support\UserTime::tz() }}" data-auto="{{ 1 }}">
    <script>(function(){try{var m=document.querySelector('meta[name=user-tz]'),z=Intl.DateTimeFormat().resolvedOptions().timeZone;if(!m||!z||m.dataset.auto!=='1'||z===m.content||sessionStorage.getItem('tz48')===z)return;sessionStorage.setItem('tz48',z);fetch('{{ route('prefs.timezone') }}',{method:'POST',headers:{'X-CSRF-TOKEN':document.querySelector('meta[name=csrf-token]').content,'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify({timezone:z})}).then(function(r){if(r.ok)location.reload()})}catch(e){}})();</script>
    <script src="{{ asset('js/ui.js') }}?v={{ filemtime(public_path('js/ui.js')) }}" defer data-navigate-once></script>
</head>
<body>
<div class="login">
    <main class="login-form" style="max-width:520px">
        <div style="margin-bottom:8px"><div class="row"><a href="{{ route('home') }}" class="row" style="text-decoration:none;color:inherit" aria-label="48Source, main page"><span class="mark" aria-hidden="true">48</span><span style="font-size:18px;font-weight:600;letter-spacing:-.01em">48Source</span></a></div><x-attribution /></div>
        {{ $slot }}
    </main>
    <aside class="login-side">
        <div><h2>Every request, quotation and award on one accountable record.</h2></div>
        <div class="ledger" aria-hidden="true">
            <div><span>RFQ</span><b style="flex:1">Ask several suppliers for prices</b><span class="a">Compare</span></div>
            <div><span>Award</span><b style="flex:1">Choose with a recorded reason</b><span>Order</span></div>
            <div><span>PO</span><b style="flex:1">Follow it to delivery</b><span>Invoice</span></div>
        </div>
    </aside>
</div>
<div id="toasts" aria-live="polite" @if (session('toast')) data-flash="{{ session('toast') }}" @endif></div>
@foreach (['down', 'cal', 'check', 'left', 'right', 'alert'] as $i)<template id="ic-{{ $i }}"><x-icon :name="$i" /></template>@endforeach
</body>
</html>

<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ __('Access is paused') }}</title>
<style>
body{margin:0;font-family:ui-sans-serif,system-ui,-apple-system,'Segoe UI',Roboto,sans-serif;background:radial-gradient(700px 360px at 50% -5%,rgba(238,132,119,.10),transparent 65%),#0b1012;color:#e7ecec;min-height:100vh;display:grid;place-items:center;padding:24px}
.box{max-width:420px;text-align:center}
.pad{width:60px;height:60px;border-radius:16px;background:rgba(238,132,119,.14);color:#ee8477;display:grid;place-items:center;margin:0 auto 18px}
h1{font-size:21px;margin:0 0 10px;letter-spacing:-.01em}
p{color:#a7b3b7;margin:0 0 8px;line-height:1.55}
.who{margin-top:18px;display:inline-flex;gap:8px;align-items:center;background:#141b1e;border:1px solid #243034;border-radius:999px;padding:8px 14px;font-size:13px}
.r{margin-top:14px;font-size:12.5px;color:#74838b}
svg{width:26px;height:26px;stroke:currentColor;fill:none;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
</style>
</head>
<body>
<div class="box">
  <div class="pad"><svg viewBox="0 0 24 24"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg></div>
  <h1>{{ __('Access is paused') }}</h1>
  <p>{{ __('This 48Source workspace is paused by the vendor. Your data is safe. Please contact the vendor to continue.') }}</p>
  <div class="who"><svg viewBox="0 0 24 24" style="width:15px"><path d="M4 6h16v12H4z"/><path d="m4 7 8 6 8-6"/></svg>hello@48team.space</div>
  @if ($reason ?? '')<div class="r">{{ __('Reason') }}: {{ $reason }}</div>@endif
</div>
</body>
</html>

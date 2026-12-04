@php
    $shots = ['dash' => asset('img/landing/dashboard.jpg'), 'rfq' => asset('img/landing/request.jpg'), 'compare' => asset('img/landing/compare.jpg'), 'order' => asset('img/landing/order.jpg'), 'invoices' => asset('img/landing/invoices.jpg'), 'budgets' => asset('img/landing/budgets.jpg'), 'supplier' => asset('img/landing/supplier.jpg'), 'approvals' => asset('img/landing/approvals.jpg'), 'market' => asset('img/landing/marketplace.jpg'), 'handbook' => asset('img/landing/handbook.jpg'), 'stock' => asset('img/landing/stock.jpg'), 'catalogue' => asset('img/landing/catalogue.jpg'), 'reqs' => asset('img/landing/requisitions.jpg'), 'monitoring' => asset('img/landing/monitoring.jpg'), 'contracts' => asset('img/landing/contract.jpg'), 's360' => asset('img/landing/supplier-360.jpg'), 'payruns' => asset('img/landing/payment-runs.jpg'), 'rbuyer' => asset('img/landing/role-buyer.jpg'), 'rsupplier' => asset('img/landing/role-supplier.jpg'), 'rseller' => asset('img/landing/role-seller.jpg'), 'len' => asset('img/landing/language-en.jpg'), 'laz' => asset('img/landing/language-az.jpg'), 'lru' => asset('img/landing/language-ru.jpg')];
    $reel = [['approvals', 'Approvals', 'one inbox for a second signature'], ['marketplace', 'Marketplace', 'offers from several stores side by side'], ['catalogue', 'Catalogue', 'contract items, ready to order'], ['handbook', 'Handbook', 'processes and pages for each role'], ['stock', 'Stock control', 'levels, movements, counts'], ['requisitions', 'Requisitions', 'internal requests with approval'], ['contract', 'Contract', 'price list, releases, documents'], ['supplier-360', 'Supplier 360', 'risk and documents in one list'], ['monitoring', 'RFQ monitoring', 'every request against its deadline']];
    foreach ($reel as $r) { $shots[$r[0]] = asset('img/landing/'.$r[0].'.jpg'); }
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="description" content="48Source is procurement software: requests for quotation, comparison, contracts, purchase orders, receipts, invoices and payments. In English, Azerbaijani and Russian.">
<title>48Source - procurement software</title>
<link rel="canonical" href="{{ route('home') }}">
<meta property="og:type" content="website">
<meta property="og:site_name" content="48Source">
<meta property="og:title" content="48Source - procurement software">
<meta property="og:description" content="Ask suppliers for prices, compare, order, receive, check the invoice and pay. One system for the buyer and the supplier.">
<meta property="og:url" content="{{ route('home') }}">
<meta property="og:image" content="{{ asset('img/landing/dashboard.jpg') }}">
<meta name="twitter:card" content="summary_large_image">
<link rel="icon" href="{{ asset('favicon.ico') }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600..800&family=Onest:wght@400;500;600;700&family=Jost:wght@500;700&display=swap" rel="stylesheet">
<style>@verbatim
:root{--ink:#12151C;--grey:#5B6372;--light:#8A91A0;--line:#E2E5EB;--line2:#C5CAD6;--wash:#F4F5F8;--bg:#E6E9F0;--lime:#C4F53C;--lime-d:#9FD215;--lime-s:#F3FCD6;--blue:#2A45F5;--blue-s:#E7EAFF;--ok:#0B7F57;--ok-s:#DDF5EA;--warn:#8F5A00;--warn-s:#FDF0D2;--bad:#C93126;--bad-s:#FCE6E3;
  --font:'Onest',system-ui,-apple-system,'Segoe UI',sans-serif;--display:'Bricolage Grotesque','Onest',system-ui,sans-serif;--e:cubic-bezier(.2,.8,.2,1)}
*,*::before,*::after{box-sizing:border-box}
html{-webkit-text-size-adjust:100%;scroll-behavior:smooth;scroll-padding-top:84px}
body{margin:0;background:#fff;color:var(--ink);font:400 17px/1.6 var(--font);-webkit-font-smoothing:antialiased;overflow-x:hidden}
a{color:inherit}
img{display:block;max-width:100%;height:auto}
h1,h2,h3,p,ul,ol,dl,dd,figure{margin:0;padding:0}
ul,ol{list-style:none}
button{font:inherit;color:inherit;cursor:pointer}
:focus-visible{outline:2px solid var(--blue);outline-offset:3px;border-radius:6px}
.w{max-width:1160px;margin:0 auto;padding:0 28px}
.num{font-variant-numeric:tabular-nums}

/* reading progress and header */
.prog{position:fixed;inset:0 0 auto;height:3px;z-index:60;background:var(--lime-d);transform-origin:left;transform:scaleX(0)}
header{position:sticky;top:0;z-index:50;background:rgba(255,255,255,.9);backdrop-filter:blur(10px);border-bottom:1px solid transparent;transition:transform .35s var(--e),border-color .2s}
header.line{border-bottom-color:var(--line)}
header.away{transform:translateY(-100%)}
header .w{display:flex;align-items:center;gap:26px;height:66px;font-size:15px}
.logo{display:flex;align-items:center;gap:9px;font:700 19px/1 var(--display);letter-spacing:-.02em;text-decoration:none}
.logo span{display:grid;place-items:center;width:30px;height:30px;border-radius:9px;background:var(--lime);font-size:14px;letter-spacing:-.04em;transition:transform .4s var(--e)}
.logo:hover span{transform:rotate(-8deg) scale(1.08)}
nav{display:flex;gap:22px;flex:1}
nav a,.signin{text-decoration:none;color:var(--grey);position:relative;padding:4px 0}
nav a::after{content:'';position:absolute;left:0;right:0;bottom:-2px;height:2px;background:var(--lime-d);transform:scaleX(0);transform-origin:left;transition:transform .25s var(--e)}
nav a:hover,.signin:hover,nav a.here{color:var(--ink)}
nav a:hover::after,nav a.here::after{transform:scaleX(1)}
.lang{display:flex;gap:10px;font-size:13.5px;color:var(--light)}
.lang a{text-decoration:none}.lang a[aria-current=true]{color:var(--ink);font-weight:600}
.btn{display:inline-flex;align-items:center;gap:8px;white-space:nowrap;padding:11px 20px;border-radius:999px;background:var(--lime);border:1px solid var(--lime-d);font-weight:600;font-size:15px;text-decoration:none;line-height:1.2;transition:transform .15s var(--e),background .15s,box-shadow .2s}
.btn:hover{background:#B6EA2A;transform:translateY(-2px);box-shadow:0 8px 18px -8px rgba(120,160,10,.7)}
.btn:active{transform:translateY(0) scale(.97)}
.btn.line{background:#fff;border-color:var(--line2)}
.btn.line:hover{border-color:var(--ink);background:#fff;box-shadow:none}
.btn.ink{background:var(--ink);border-color:var(--ink);color:#fff}
.btn.ink:hover{background:#2A303C;box-shadow:none}
.btn[disabled]{opacity:.45;pointer-events:none}
.btn.sm{padding:8px 15px;font-size:14px}

/* things that come in when scrolled to */
.rv{opacity:0;transform:translateY(22px);transition:opacity .7s var(--e),transform .7s var(--e);transition-delay:calc(var(--i,0) * 70ms)}
.rv.in{opacity:1;transform:none}

/* hero */
.hero{padding:70px 0 0}
h1{font:700 clamp(36px,5.2vw,66px)/1.02 var(--display);letter-spacing:-.035em;max-width:14em}
h1 span{display:inline-block;opacity:0;transform:translateY(.5em);animation:up .8s var(--e) forwards;animation-delay:calc(var(--n) * 60ms)}
@keyframes up{to{opacity:1;transform:none}}
.hero p{font-size:19px;color:var(--grey);max-width:34em;margin:22px 0 28px}
.cta{display:flex;flex-wrap:wrap;gap:10px 18px;align-items:center}
.cta small{font-size:15px;color:var(--grey)}
.fade{opacity:0;animation:up .8s var(--e) .55s forwards;transform:translateY(12px)}
.shot{position:relative;border:1px solid #CDD2DC;border-radius:12px;overflow:hidden;background:var(--bg);box-shadow:0 30px 70px -34px rgba(18,21,28,.45)}
.stage{perspective:1800px;margin-top:56px}
.stage .shot{transform-origin:50% 0;will-change:transform}
figcaption{font-size:14px;color:var(--light);margin-top:14px}
.dot{position:absolute;width:26px;height:26px;margin:-13px 0 0 -13px;border-radius:50%;border:0;background:var(--lime);box-shadow:0 0 0 2px #12151C;display:grid;place-items:center;font:700 12px/1 var(--font);z-index:2;transition:transform .2s var(--e)}
.dot::before{content:'';position:absolute;inset:-2px;border-radius:50%;border:2px solid var(--lime-d);animation:ring 2.2s ease-out infinite}
@keyframes ring{from{transform:scale(1);opacity:.9}to{transform:scale(2.4);opacity:0}}
.dot:hover,.dot[aria-expanded=true]{transform:scale(1.15)}
.tip{position:absolute;z-index:3;width:250px;background:var(--ink);color:#fff;border-radius:12px;padding:12px 14px;font-size:14px;line-height:1.45;transform:translate(-50%,14px) scale(.96);opacity:0;pointer-events:none;transition:opacity .2s,transform .25s var(--e)}
.tip b{display:block;color:var(--lime);font-weight:600;margin-bottom:2px}
.tip.on{opacity:1;transform:translate(-50%,22px) scale(1)}

/* figures */
.figs{display:grid;grid-template-columns:repeat(4,1fr);margin-top:72px;border-top:1px solid var(--line);border-bottom:1px solid var(--line)}
.figs div{padding:26px 0 24px 26px;border-left:1px solid var(--line)}
.figs div:first-child{border-left:0;padding-left:0}
.figs b{display:block;font:700 44px/1 var(--display);letter-spacing:-.04em}
.figs span{font-size:15px;color:var(--grey)}

section{padding:104px 0 0}
h2{font:700 clamp(28px,3.4vw,42px)/1.08 var(--display);letter-spacing:-.03em;max-width:18em}
.sub{color:var(--grey);max-width:38em;margin-top:14px}

/* walk-through */
.walk{display:grid;grid-template-columns:310px minmax(0,1fr);gap:44px;margin-top:44px;align-items:start}
.walk ol{counter-reset:n;border-top:1px solid var(--line)}
.walk li{counter-increment:n;border-bottom:1px solid var(--line);position:relative}
.walk li button{display:block;width:100%;text-align:left;background:none;border:0;padding:16px 0}
.walk b{display:block;font:600 18px/1.25 var(--display);letter-spacing:-.01em;color:var(--grey);transition:color .2s}
.walk b::before{content:counter(n) ". ";color:var(--light)}
.walk li div{display:grid;grid-template-rows:0fr;transition:grid-template-rows .45s var(--e)}
.walk li div span{overflow:hidden;font-size:15px;line-height:1.5;color:var(--grey)}
.walk li.on div{grid-template-rows:1fr}
.walk li.on div span{padding-top:6px}
.walk li.on b,.walk li button:hover b{color:var(--ink)}
.walk li::after{content:'';position:absolute;left:0;bottom:-1px;height:2px;width:100%;background:var(--ink);transform:scaleX(0);transform-origin:left}
.walk li.on.run::after{animation:bar var(--dur) linear forwards}
@keyframes bar{to{transform:scaleX(1)}}
.frames{position:relative}
.frames img{transition:opacity .5s var(--e),transform .7s var(--e)}
.frames img.b{position:absolute;inset:0;opacity:0;transform:scale(1.02)}
.frames.swap img.a{opacity:0;transform:scale(.985)}
.frames.swap img.b{opacity:1;transform:none}
.box{position:absolute;border:2.5px solid var(--lime-d);border-radius:10px;box-shadow:0 0 0 4000px rgba(18,21,28,.28);opacity:0;transition:all .7s var(--e);pointer-events:none}
.box.on{opacity:1}
.box em{position:absolute;left:-2px;bottom:calc(100% + 8px);background:var(--ink);color:#fff;font:500 13.5px/1.3 var(--font);font-style:normal;padding:7px 11px;border-radius:8px;white-space:nowrap}
.box.low em{bottom:auto;top:calc(100% + 8px)}
.ctl{display:flex;gap:14px;align-items:center;margin-top:14px;font-size:14px;color:var(--light)}
.ctl button{background:none;border:0;padding:0;color:var(--grey);text-decoration:underline;text-underline-offset:3px}

/* try it */
.try{margin-top:44px;border:1px solid var(--line);border-radius:16px;overflow:hidden}
.try-t{display:flex;background:var(--wash);border-bottom:1px solid var(--line);overflow-x:auto}
.try-t button{flex:1;min-width:170px;padding:16px 20px;border:0;border-right:1px solid var(--line);background:none;text-align:left;position:relative;transition:background .2s}
.try-t button:last-child{border-right:0}
.try-t b{display:block;font:600 16px/1.3 var(--display)}
.try-t span{font-size:13.5px;color:var(--light)}
.try-t button[aria-selected=true]{background:#fff}
.try-t button::after{content:'';position:absolute;left:0;right:0;bottom:-1px;height:3px;background:var(--lime-d);transform:scaleX(0);transition:transform .3s var(--e)}
.try-t button[aria-selected=true]::after{transform:scaleX(1)}
.demo{display:none;grid-template-columns:minmax(0,.8fr) minmax(0,1.2fr);gap:44px;padding:34px}
.demo.on{display:grid;animation:in .45s var(--e)}
@keyframes in{from{opacity:0;transform:translateY(10px)}}
.demo h3{font:600 23px/1.2 var(--display);letter-spacing:-.02em;margin-bottom:10px}
.demo>div:first-child p{color:var(--grey);font-size:16px}
.demo>div:first-child p+p{margin-top:10px}
.pad{background:var(--bg);border-radius:14px;padding:18px}
.card{background:#fff;border:1px solid var(--line);border-radius:12px;overflow:hidden}
.card+.card{margin-top:12px}
.t{width:100%;border-collapse:collapse;font-size:14.5px}
.t th{font-weight:500;font-size:12.5px;color:var(--light);text-align:left;padding:10px 14px;border-bottom:1px solid var(--line)}
.t td{padding:11px 14px;border-bottom:1px solid var(--line)}
.t tr:last-child td{border-bottom:0}
.t .r{text-align:right}
.t tbody tr{transition:background .2s}
.pick tbody tr{cursor:pointer}
.pick tbody tr:hover{background:var(--wash)}
.pick tr.sel{background:var(--lime-s)}
.radio{display:inline-block;width:16px;height:16px;border-radius:50%;border:1.5px solid var(--line2);vertical-align:-3px;margin-right:8px;transition:all .2s}
.sel .radio{border:5px solid var(--ink)}
.bdg{display:inline-flex;align-items:center;gap:6px;padding:2px 9px;border-radius:999px;font-size:12.5px;font-weight:600;background:var(--wash);color:var(--grey);white-space:nowrap}
.bdg.ok{background:var(--ok-s);color:var(--ok)}.bdg.warn{background:var(--warn-s);color:var(--warn)}.bdg.bad{background:var(--bad-s);color:var(--bad)}.bdg.info{background:var(--blue-s);color:var(--blue)}
.price{display:inline-block;min-width:6.5em;text-align:right;transition:filter .5s,opacity .5s}
.price.hid{filter:blur(7px);opacity:.55;user-select:none}
.row{display:flex;align-items:center;gap:12px;flex-wrap:wrap}
.bar-row{padding:14px 16px}
.msg{padding:12px 16px;font-size:14.5px;border-top:1px solid var(--line);transition:background .3s,color .3s}
.msg.ok{background:var(--ok-s);color:var(--ok)}.msg.warn{background:var(--warn-s);color:var(--warn)}.msg.bad{background:var(--bad-s);color:var(--bad)}
.fld{display:block;font-size:13.5px;font-weight:500;color:var(--grey)}
.fld output{float:right;color:var(--ink);font-weight:600}
input[type=range]{width:100%;accent-color:var(--ink);margin:6px 0 0}
.seg{display:inline-flex;background:var(--wash);border-radius:999px;padding:3px}
.seg button{border:0;background:none;padding:7px 14px;border-radius:999px;font-size:14px;font-weight:500;color:var(--grey);transition:all .2s}
.seg button[aria-pressed=true]{background:var(--ink);color:#fff}
.meter{height:12px;border-radius:12px;background:var(--wash);overflow:hidden;position:relative}
.meter i{position:absolute;inset:0 auto 0 0;background:var(--ink);border-radius:12px;transition:width .5s var(--e),background .3s}
.meter u{position:absolute;inset:0 auto 0 0;background:var(--lime-d);transition:left .5s var(--e),width .5s var(--e),background .3s}
.reason{display:grid;grid-template-rows:0fr;transition:grid-template-rows .4s var(--e)}
.reason.on{grid-template-rows:1fr}
.reason>div{overflow:hidden}
textarea,.txt{display:block;width:100%;font:400 15px/1.4 var(--font);color:var(--ink);padding:10px 12px;border:1px solid var(--line2);border-radius:8px;background:#fff;transition:border-color .15s,box-shadow .15s}
textarea:focus,.txt:focus{outline:0;border-color:var(--ink);box-shadow:0 0 0 3px #EAF9BE}
select.txt{appearance:auto}
.clock{font:700 26px/1 var(--display);letter-spacing:-.02em;font-variant-numeric:tabular-nums}

/* pairs */
.pair{display:grid;grid-template-columns:1fr 1fr;gap:32px;margin-top:44px}
.pair h3{font:600 21px/1.25 var(--display);letter-spacing:-.015em;margin:20px 0 6px}
.pair p{color:var(--grey);font-size:16px}
.zoom{cursor:zoom-in}
.zoom img{transition:transform .8s var(--e)}
.zoom:hover img{transform:scale(1.035)}

/* contents */
.toc{display:grid;grid-template-columns:repeat(5,minmax(0,1fr));gap:28px;margin-top:44px}
.toc h3{font:600 16px/1.3 var(--font);padding:12px 0;border-top:2px solid var(--ink)}
.toc li{font-size:15px;color:var(--grey);padding:6px 0;border-top:1px solid var(--line);transition:color .2s,padding .25s var(--e)}
.toc li:hover{color:var(--ink);padding-left:6px}

/* roles */
.roles{display:grid;grid-template-columns:300px minmax(0,1fr);gap:44px;margin-top:44px;align-items:start}
.roles ul{border-top:1px solid var(--line)}
.roles li button{display:block;width:100%;text-align:left;background:none;border:0;border-bottom:1px solid var(--line);padding:18px 0 18px 16px;position:relative}
.roles li button::before{content:'';position:absolute;left:0;top:14px;bottom:14px;width:3px;border-radius:3px;background:var(--lime-d);transform:scaleY(0);transition:transform .3s var(--e)}
.roles li button[aria-selected=true]::before{transform:scaleY(1)}
.roles b{font:600 19px/1.3 var(--display);color:var(--grey);transition:color .2s}
.roles button[aria-selected=true] b,.roles button:hover b{color:var(--ink)}
.roles p{display:grid;grid-template-rows:0fr;transition:grid-template-rows .45s var(--e);font-size:15px;line-height:1.5;color:var(--grey)}
.roles p span{overflow:hidden}
.roles button[aria-selected=true] p{grid-template-rows:1fr}
.roles button[aria-selected=true] p span{padding-top:6px}

/* gallery */
.reel{margin-top:44px;overflow:hidden;mask-image:linear-gradient(90deg,transparent,#000 6%,#000 94%,transparent)}
.reel-in{display:flex;gap:22px;width:max-content;animation:reel 70s linear infinite}
.reel:hover .reel-in{animation-play-state:paused}
@keyframes reel{to{transform:translateX(calc(-50% - 11px))}}
.reel button{border:0;background:none;padding:0;width:440px;text-align:left}
.reel .shot{box-shadow:none;transition:transform .35s var(--e),box-shadow .35s}
.reel button:hover .shot{transform:translateY(-6px);box-shadow:0 22px 40px -22px rgba(18,21,28,.5)}
.reel span{display:block;font-size:14.5px;color:var(--grey);margin-top:10px}
.reel span b{color:var(--ink);font-weight:600}.reel span i{font-style:normal}.reel span i::before{content:' · '}
.lb{position:fixed;inset:0;z-index:80;background:rgba(18,21,28,.86);display:grid;place-items:center;padding:4vh 4vw;opacity:0;pointer-events:none;transition:opacity .3s}
.lb.on{opacity:1;pointer-events:auto}
.lb img{max-height:88vh;width:auto;border-radius:10px;transform:scale(.92);transition:transform .4s var(--e)}
.lb.on img{transform:none}
.lb p{position:absolute;bottom:2vh;left:0;right:0;text-align:center;color:#fff;font-size:15px}
.lb button{position:absolute;top:18px;right:22px;background:none;border:0;color:#fff;font-size:15px;text-decoration:underline}

/* rules */
.band{background:var(--ink);color:#fff;margin-top:104px;padding:88px 0}
.band section{padding:0}
.band .sub{color:#A9B1C2}
.rules{display:grid;grid-template-columns:1fr 1fr;gap:0 56px;margin-top:36px}
.rules div{padding:20px 0;border-top:1px solid rgba(255,255,255,.14);position:relative}
.rules div::before{content:'';position:absolute;left:0;top:-1px;height:1px;width:100%;background:var(--lime);transform:scaleX(0);transform-origin:left;transition:transform 1s var(--e);transition-delay:calc(var(--i,0) * 90ms)}
.rules div.in::before{transform:scaleX(1)}
.rules dt{font:600 18px/1.3 var(--display);color:var(--lime)}
.rules dd{color:#C9CFDC;font-size:16px}

/* language */
.lsw{display:flex;align-items:center;gap:16px;margin-top:30px}
.lsw .seg button{padding:8px 18px}

/* questions */
.qa{display:grid;grid-template-columns:1fr 1fr;gap:36px 56px;margin-top:40px}
.qa h3{font:600 18px/1.3 var(--display);letter-spacing:-.01em;margin-bottom:6px}
.qa p{color:var(--grey);font-size:16px}

/* contact */
.contact{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:64px;border-top:2px solid var(--ink);padding-top:48px;margin-top:104px}
form{display:grid;grid-template-columns:1fr 1fr;gap:16px}
label{display:block;font-size:14px;font-weight:500}
label.full{grid-column:1/-1}
form input,form textarea{margin-top:6px}
.err{display:none;color:var(--bad);font-size:13.5px;font-weight:400;margin-top:4px}
.badf input{border-color:var(--bad)}.badf .err{display:block}
.fine{font-size:13.5px;color:var(--light);font-weight:400;margin:0}.hp{position:absolute;left:-9999px;width:1px;height:1px;overflow:hidden}.fail{display:none;grid-column:1/-1;color:var(--bad);font-weight:500}
.done{display:none;grid-column:1/-1;color:var(--ok);font-weight:500;animation:in .4s var(--e)}

footer{margin-top:104px;background:var(--wash);border-top:1px solid var(--line);padding:64px 0 28px;font-size:15px;color:var(--grey)}
.f-top{display:grid;grid-template-columns:minmax(0,1.7fr) minmax(0,1fr) minmax(0,1fr);gap:48px}
.f-brand p{max-width:26em;margin:14px 0 18px}
.f-lang{font-size:14px;gap:16px}
.f-lang a:hover{color:var(--ink)}
.f-col{display:block}.f-col a::after{display:none}
.f-col h3{font:600 14px/1 var(--font);color:var(--light);margin-bottom:14px}
.f-col a{display:block;width:fit-content;text-decoration:none;padding:5px 0;color:var(--ink);background:linear-gradient(var(--lime-d),var(--lime-d)) 0 100%/0 2px no-repeat;transition:background-size .3s var(--e)}
.f-col a:hover{background-size:100% 2px}
.team{position:relative;overflow:hidden;display:grid;grid-template-columns:auto minmax(0,1fr) auto;gap:32px;align-items:center;margin-top:52px;padding:30px 30px 26px;border-radius:4px;background:#F5F3EE;border:1.5px solid #131313;color:#131313;text-decoration:none;font-family:Jost,var(--font);transition:transform .3s var(--e),box-shadow .3s,border-color .3s}
.team::before{content:'';position:absolute;inset:0 0 auto;height:5px;background:linear-gradient(90deg,#E56411 0 16.66%,#E7CE00 0 33.33%,#7375FF 0 50%,#5EC580 0 66.66%,#E96C97 0 83.33%,#6FC6DA 0)}
.team:hover{transform:translate(-3px,-3px);box-shadow:6px 6px 0 #131313}
.team-logo{display:block;height:44px;width:auto}
.team-l{padding-right:32px;border-right:1.5px solid #131313}
.team-t b{display:block;font-weight:700;font-size:19px;line-height:1.3}
.team-t>span{font-size:16.5px;color:#4B4840;font-weight:500}
.team-go{display:inline-flex;align-items:center;gap:8px;font-weight:700;font-size:16px;white-space:nowrap;background:#131313;color:#F5F3EE;padding:10px 16px}
.team-go svg{transition:transform .3s var(--e)}
.team:hover .team-go svg{transform:translate(3px,-3px)}
.f-end{display:flex;flex-wrap:wrap;gap:8px 26px;align-items:center;margin-top:30px;padding-top:22px;border-top:1px solid var(--line);font-size:14px}
.f-end>span:first-child{margin-right:auto}
.f-up{display:inline-flex;align-items:center;gap:6px;text-decoration:none;color:var(--ink);font-weight:500}
.f-up svg{transition:transform .3s var(--e)}
.f-up:hover svg{transform:translateY(-3px)}

@media (max-width:960px){
  nav{display:none}header .w{gap:16px}.lang{margin-left:auto}
  .hero{padding-top:44px}section{padding-top:72px}.band{margin-top:72px;padding:60px 0}
  .walk,.roles,.demo{grid-template-columns:1fr;gap:24px}.demo{padding:22px}
  .toc{grid-template-columns:1fr 1fr}
  .figs{grid-template-columns:1fr 1fr}.figs div:nth-child(3){border-left:0;padding-left:0}.figs div:nth-child(n+3){border-top:1px solid var(--line)}
  .f-top{grid-template-columns:1fr 1fr;gap:32px}.f-brand{grid-column:1/-1}.team{grid-template-columns:1fr;gap:16px;padding:26px 22px 22px}.team-go{width:fit-content}.team-l{border-right:0;padding-right:0}
  .pair,.rules,.qa,.contact{grid-template-columns:1fr}.contact{gap:28px;margin-top:72px}
  .dot,.tip{display:none}.stage{perspective:none}.box em{display:none}
  .reel button{width:300px}
}
@media (max-width:560px){header .btn{display:none}.w{padding:0 18px}body{font-size:16px}form{grid-template-columns:1fr}.shot{border-radius:8px}.figs b{font-size:34px}.figs div{padding-left:16px}.pad{padding:10px}.t th,.t td{padding:9px 8px}}
@media (prefers-reduced-motion:reduce){
  html{scroll-behavior:auto}
  *,*::before,*::after{animation:none!important;transition:none!important}
  .rv,h1 span,.fade{opacity:1;transform:none}.rules div::before{transform:scaleX(1)}.stage .shot{transform:none!important}
}
@endverbatim</style>
</head>
@php $here = app()->getLocale(); @endphp
<body>
<div class="prog" id="prog"></div>

<header id="hdr"><div class="w">
  <a class="logo" href="{{ route('home') }}"><span aria-hidden="true">48</span><asis-48>48Source</asis-48></a>
  <nav aria-label="Sections"><a href="#walk">How it works</a><a href="#try">Try it</a><a href="#inside">What is in it</a><a href="#who">Who uses it</a><a href="#questions">Questions</a></nav>
  <div class="lang" aria-label="Language">@foreach (['en' => 'EN', 'az' => 'AZ', 'ru' => 'RU'] as $code => $short)<a href="{{ route('home', ['lang' => $code]) }}" hreflang="{{ $code }}" aria-current="{{ $here === $code ? 'true' : 'false' }}"><asis-48>{{ $short }}</asis-48></a>@endforeach</div>
  @auth<a class="signin" href="{{ route('dashboard') }}">Open workspace</a>@else<a class="signin" href="{{ route('login') }}">Sign in</a>@endauth
  <a class="btn" href="#contact">Ask for a demo</a>
</div></header>

<main id="top">
<div class="hero"><div class="w">
  <h1 id="h1">Procurement software for companies that buy every day.</h1>
  <p class="fade">Ask suppliers for prices, compare the answers, place the order, receive the goods, check the invoice and pay. One system for the buyer and the supplier, in English, Azerbaijani and Russian.</p>
  <div class="cta fade"><a class="btn" href="#contact">Ask for a demo</a><a class="btn line" href="#try">Try the rules yourself</a>@guest<small><span>Supplier?</span> <a href="{{ route('register') }}">Register here</a></small>@endguest</div>
  <figure class="stage fade"><div class="shot" id="heroshot"><img src="{{ asset('img/landing/dashboard.jpg') }}" width="1400" height="875" alt="The 48Source dashboard: open requests, requests ready to compare, orders to issue and spend over six months.">
    <button class="dot" style="left:46%;top:4.2%" aria-label="About the search box">1<span hidden><b>Search everything</b>Requests, orders, suppliers and invoices from one box. Ctrl K opens it from any page.</span></button>
    <button class="dot" style="left:41%;top:41%" aria-label="About the figures strip">2<span hidden><b>What needs you today</b>35 requests are closed and have quotations. One click opens the comparison.</span></button>
    <button class="dot" style="left:25.5%;top:66%" aria-label="About the status chart">3<span hidden><b>The whole pipeline</b>Every request by status. Click a slice to see the list behind it.</span></button>
    <button class="dot" style="left:72%;top:60%" aria-label="About the spend chart">4<span hidden><b>Awarded spend</b>Six months of orders, month by month, from the same records the buyers work in.</span></button>
    <button class="dot" style="left:15.4%;top:45%" aria-label="About approvals">5<span hidden><b>Approvals</b>Orders, contracts and invoices waiting for a second person, in one inbox.</span></button>
    <div class="tip" id="tip" role="status"></div>
  </div><figcaption>The dashboard. Point at the numbered dots. Every screen on this page is the product itself, shown with test data.</figcaption></figure>

  <div class="figs">
    <div class="rv"><b class="num" data-count="6">6</b><span>roles, each with its own menu</span></div>
    <div class="rv" style="--i:1"><b class="num" data-count="3">3</b><span>languages, chosen per person</span></div>
    <div class="rv" style="--i:2"><b class="num" data-count="70" data-suffix="+">70+</b><span>screens, from request to payment</span></div>
    <div class="rv" style="--i:3"><b class="num" data-count="280" data-suffix="+">280+</b><span>automated checks before each release</span></div>
  </div>
</div></div>

<section id="walk"><div class="w">
  <h2 class="rv">One purchase, from the request to the payment</h2>
  <p class="sub rv">Each step uses what the step before it already knows, so nothing is typed twice. It plays by itself. Click a step to stop on it.</p>
  <div class="walk rv">
    <div><ol id="steps">
      <li class="on"><em hidden>Every document that follows from this request</em><button data-i="rfq"><b>Ask for prices</b><div><span>List the items, set a deadline, invite suppliers. Bids can be sealed until the deadline.</span></div></button></li>
      <li><em hidden>Best value overall, lowest price marked per line</em><button data-i="compare"><b>Compare</b><div><span>All quotations in one table, the lowest price on each line marked, with a score for the whole offer.</span></div></button></li>
      <li><em hidden>Ordered, received, invoiced and paid, on one row</em><button data-i="order"><b>Order and receive</b><div><span>The award becomes a purchase order. The supplier acknowledges it, you record what arrives, line by line.</span></div></button></li>
      <li><em hidden>Matched against order and receipt</em><button data-i="invoices"><b>Check the invoice</b><div><span>Each invoice is compared with the order and with what was received before anyone can approve it.</span></div></button></li>
      <li><em hidden>Draft, approved, paid: a second person signs each run</em><button data-i="payruns"><b>Pay</b><div><span>Approved invoices that are due go into a payment run. A second person approves it and the bank file is exported.</span></div></button></li>
    </ol><div class="ctl"><button id="playbtn" type="button">Pause</button><span id="stepno">Step 1 of 5</span></div></div>
    <figure><div class="shot frames" id="frames"><img class="a" src="{{ asset('img/landing/request.jpg') }}" width="1400" height="875" alt="A request for quotation in 48Source"><img class="b" width="1400" height="875" alt=""><div class="box" id="box"><em></em></div></div></figure>
  </div>
</div></section>

<section id="try"><div class="w">
  <h2 class="rv">Try the rules yourself</h2>
  <p class="sub rv">These are small working copies of four rules from the system. Move things and see what it lets you do.</p>
  <div class="try rv">
    <div class="try-t" role="tablist">
      <button role="tab" aria-selected="true" data-d="0"><b>Sealed bids and the award</b><span>Who sees prices, and when</span></button>
      <button role="tab" aria-selected="false" data-d="1"><b>Three-way match</b><span>Order, receipt, invoice</span></button>
      <button role="tab" aria-selected="false" data-d="2"><b>Budget check</b><span>Show, warn or refuse</span></button>
      <button role="tab" aria-selected="false" data-d="3"><b>Second person</b><span>Who may approve</span></button>
    </div>

    <div class="demo on">
      <div><h3>Nobody sees a price before the deadline</h3><p>Three suppliers have quoted. Until the deadline passes, the buyer sees that a quotation exists and nothing more.</p><p>Then pick a winner. Pick anyone but the lowest and the system asks you why.</p></div>
      <div class="pad">
        <div class="card"><div class="bar-row row"><div><div style="font-size:13px;color:var(--light)">Deadline in</div><div class="clock" id="clock">00:08</div></div><span class="bdg info" id="sealst">Sealed</span><span style="margin-left:auto"></span><button class="btn sm ink" id="sealgo" type="button">Let the deadline pass</button></div></div>
        <div class="card"><table class="t pick" id="bids"><thead><tr><th>Supplier</th><th class="r">Delivery</th><th class="r">Total, AZN</th></tr></thead><tbody>
          <tr data-n="Xəzər Metal" data-v="137920"><td><i class="radio"></i>Xəzər Metal</td><td class="r">14 days</td><td class="r num"><span class="price hid">137,920.00</span></td></tr>
          <tr data-n="Abşeron Polad" data-v="137080"><td><i class="radio"></i>Abşeron Polad</td><td class="r">21 days</td><td class="r num"><span class="price hid">137,080.00</span></td></tr>
          <tr data-n="Gəncə Armatur" data-v="141960"><td><i class="radio"></i>Gəncə Armatur</td><td class="r">10 days</td><td class="r num"><span class="price hid">141,960.00</span></td></tr>
        </tbody></table>
        <div class="reason" id="why"><div><div style="padding:14px 16px;border-top:1px solid var(--line)"><label class="fld">Why not the lowest quotation?<textarea id="whytxt" rows="2" placeholder="The site needs the steel within two weeks"></textarea></label></div></div></div>
        <div class="msg" id="bidmsg">Prices are hidden. Click a row: nothing happens yet.</div></div>
        <div class="row" style="margin-top:12px"><button class="btn sm" id="award" type="button" disabled>Award</button><button class="btn sm line" id="bidreset" type="button">Start again</button></div>
      </div>
    </div>

    <div class="demo">
      <div><h3>The invoice has to agree with the order and the receipt</h3><p>120 t of rebar were ordered at 660.00 a tonne. Move the sliders: how much was accepted at the gate, and what the supplier put on the invoice.</p><p>A matching invoice is approved in one click. Any difference needs a written reason, or goes back to the supplier.</p></div>
      <div class="pad">
        <div class="card"><div class="bar-row" style="display:grid;gap:14px">
          <label class="fld">Accepted at the gate, t<output id="m-ro">58.6</output><input type="range" id="m-r" min="0" max="120" step="0.2" value="58.6"></label>
          <label class="fld">Quantity on the invoice, t<output id="m-qo">60.0</output><input type="range" id="m-q" min="0" max="120" step="0.2" value="60"></label>
          <label class="fld">Price on the invoice, AZN per t<output id="m-po">660.00</output><input type="range" id="m-p" min="640" max="690" step="0.5" value="660"></label></div></div>
        <div class="card"><table class="t"><thead><tr><th></th><th class="r">Order</th><th class="r">Received</th><th class="r">Invoice</th><th></th></tr></thead><tbody>
          <tr><td>Quantity, t</td><td class="r num">120.0</td><td class="r num" id="m-c1">58.6</td><td class="r num" id="m-c2">60.0</td><td id="m-v1"></td></tr>
          <tr><td>Price per t</td><td class="r num">660.00</td><td class="r">-</td><td class="r num" id="m-c3">660.00</td><td id="m-v2"></td></tr>
          <tr><td><b>Amount</b></td><td class="r">-</td><td class="r num" id="m-c4"></td><td class="r num" id="m-c5"></td><td id="m-v3"></td></tr></tbody></table>
          <div class="msg" id="m-msg"></div></div>
        <div class="row" style="margin-top:12px"><button class="btn sm" id="m-fit" type="button">Make the invoice match</button></div>
      </div>
    </div>

    <div class="demo">
      <div><h3>A budget that is checked before the order goes out</h3><p>The steel budget for the year is 500,000 AZN and 430,000 is already committed. Change the size of the new order.</p><p>An administrator decides what happens at the limit. Switch between the three settings.</p></div>
      <div class="pad">
        <div class="card"><div class="bar-row" style="display:grid;gap:14px">
          <div class="row"><span class="fld" style="margin-right:auto">When an order would go over</span><div class="seg" id="b-mode"><button aria-pressed="false" data-m="show">Only show</button><button aria-pressed="true" data-m="warn">Warn</button><button aria-pressed="false" data-m="block">Refuse</button></div></div>
          <label class="fld">New order, AZN<output id="b-o">45,000</output><input type="range" id="b-a" min="0" max="150000" step="1000" value="45000"></label>
          <div><div class="meter"><i id="b-used" style="width:86%"></i><u id="b-new"></u></div><div class="row" style="justify-content:space-between;font-size:13px;color:var(--light);margin-top:6px"><span>430,000 committed</span><span id="b-left"></span><span>500,000 budget</span></div></div></div>
          <div class="msg" id="b-msg"></div></div>
        <div class="row" style="margin-top:12px"><button class="btn sm" id="b-go" type="button">Issue the order</button><span id="b-res" style="font-size:14.5px;color:var(--grey)"></span></div>
      </div>
    </div>

    <div class="demo">
      <div><h3>Nobody approves their own work</h3><p>Leyla put a payment run of 84,310.00 AZN together. Choose who tries to approve it.</p><p>The same rule holds for requisitions, purchase orders and contracts, and for administrators too.</p></div>
      <div class="pad">
        <div class="card"><table class="t"><tbody><tr><td>Payment run</td><td class="r"><b>PR-2026-0031</b></td></tr><tr><td>Invoices</td><td class="r num">3 · 84,310.00 AZN</td></tr><tr><td>Created by</td><td class="r"><asis-48>Leyla Hartmann</asis-48></td></tr><tr><td>Status</td><td class="r"><span class="bdg warn" id="f-st">Waiting for approval</span></td></tr></tbody></table>
          <div class="bar-row" style="border-top:1px solid var(--line)"><label class="fld">Signed in as<select class="txt" id="f-who" style="margin-top:6px"><option>Leyla Hartmann (created the run)</option><option>Rashad Aliyev (finance)</option><option>Nargiz Mammadova (administrator)</option></select></label></div>
          <div class="msg" id="f-msg">Choose a person and try to approve.</div></div>
        <div class="row" style="margin-top:12px"><button class="btn sm" id="f-go" type="button">Approve the run</button><button class="btn sm line" id="f-re" type="button">Start again</button></div>
      </div>
    </div>
  </div>
</div></section>

<section><div class="w">
  <h2 class="rv">Two things buyers ask about first</h2>
  <div class="pair">
    <div class="rv"><div class="shot zoom" data-lb="budgets"><img src="{{ asset('img/landing/budgets.jpg') }}" loading="lazy" width="1400" height="875" alt="Budgets by category with a control that warns or refuses when a budget would be exceeded"></div>
      <h3>Budgets, checked before the order goes out</h3><p>Per category, cost centre and project. You decide what happens when one would be exceeded: show it, warn, or refuse the order.</p></div>
    <div class="rv" style="--i:2"><div class="shot zoom" data-lb="supplier"><img src="{{ asset('img/landing/supplier.jpg') }}" loading="lazy" width="1400" height="875" alt="A supplier page with qualification steps, rating and risk"></div>
      <h3>A page for every supplier</h3><p>Qualification, documents with expiry dates, delivery and price figures from real orders, and a risk level with its reasons.</p></div>
  </div>
</div></section>

<section id="who"><div class="w">
  <h2 class="rv">Who uses it</h2>
  <p class="sub rv">A person's role decides the menu, the pages and the buttons. A supplier never sees another supplier's prices, files or messages. Pick a role to see what that person sees.</p>
  <div class="roles rv">
    <ul id="roles">
      <li><button aria-selected="true" data-i="rbuyer"><b>Buyer</b><p><span>Turns a requisition into a request, invites suppliers, compares and awards, follows the order, records receipts and checks invoices.</span></p></button></li>
      <li><button aria-selected="false" data-i="rsupplier"><b>Supplier</b><p><span>Accepts invitations, quotes per item, acknowledges orders and sends invoices from them. Sees only its own documents.</span></p></button></li>
      <li><button aria-selected="false" data-i="rseller"><b>Seller</b><p><span>Keeps a store on the marketplace: a price list with stock, confirms orders, hands picking and delivery to workers.</span></p></button></li>
      <li><button aria-selected="false" data-i="monitoring"><b>Administrator</b><p><span>Sets who may do what and who approves which amount. Watches every open request against its deadline.</span></p></button></li>
    </ul>
    <figure><div class="shot frames" id="rframes"><img class="a" src="{{ asset('img/landing/role-buyer.jpg') }}" loading="lazy" width="1400" height="875" alt="The buyer's dashboard"><img class="b" width="1400" height="875" alt=""></div></figure>
  </div>
</div></section>

<section id="inside"><div class="w">
  <h2 class="rv">What is in it</h2>
  <p class="sub rv">The full list. All of it shares the same suppliers, items and prices.</p>
  <div class="toc">
    <div class="rv"><h3>Sourcing</h3><ul><li>Requisitions</li><li>Requests for quotation</li><li>Information requests</li><li>Questions and answers</li><li>Comparison and scoring</li><li>Award scenarios</li><li>Reverse auction</li><li>Best and final round</li><li>Audit pack</li></ul></div>
    <div class="rv" style="--i:1"><h3>Contracts</h3><ul><li>Price lists and ceilings</li><li>Release orders</li><li>Catalogue ordering</li><li>Clauses and templates</li><li>Documents with versions</li><li>Amendments</li></ul></div>
    <div class="rv" style="--i:2"><h3>Orders</h3><ul><li>Purchase orders</li><li>Delivery schedules</li><li>Goods receipts</li><li>Service acceptance</li><li>Stock and counts</li><li>PDF documents</li></ul></div>
    <div class="rv" style="--i:3"><h3>Finance</h3><ul><li>Invoice matching</li><li>Credit notes</li><li>Payment runs</li><li>Budgets</li><li>Exchange rates</li><li>Approvals</li><li>Spend and savings reports</li><li>Accounting export and API</li></ul></div>
    <div class="rv" style="--i:4"><h3>Suppliers and market</h3><ul><li>Registration and qualification</li><li>Documents</li><li>Scorecards</li><li>Risk</li><li>Field assessments</li><li>Messages</li><li>Marketplace with stores</li></ul></div>
  </div>
</div></section>

<section><div class="w"><h2 class="rv">More screens</h2><p class="sub rv">Click one to see it full size.</p></div>
  <div class="reel rv"><div class="reel-in">
    @foreach ([0, 1] as $pass)@foreach ($reel as $r)<button type="button" data-lb="{{ $r[0] }}" @if ($pass) aria-hidden="true" tabindex="-1" @endif><div class="shot"><img src="{{ asset('img/landing/'.$r[0].'.jpg') }}" width="1400" height="875" alt="{{ $r[1] }}" loading="lazy"></div><span><b>{{ $r[1] }}</b><i>{{ $r[2] }}</i></span></button>@endforeach @endforeach
  </div></div>
</section>

<div class="band"><section><div class="w">
  <h2 class="rv">Rules the system keeps by itself</h2>
  <p class="sub rv">They apply to everyone, including administrators, and cannot be switched off on a page.</p>
  <dl class="rules">
    <div class="rv"><dt>Sealed bids</dt><dd>No price is shown to the buying side before the deadline.</dd></div>
    <div class="rv" style="--i:1"><dt>Reason for the award</dt><dd>Choosing anyone but the lowest quotation needs a written reason.</dd></div>
    <div class="rv" style="--i:2"><dt>Second person</dt><dd>Nobody approves their own requisition, order or payment run.</dd></div>
    <div class="rv" style="--i:3"><dt>Three-way match</dt><dd>An invoice that differs from the order or the receipt is not paid without a reason.</dd></div>
    <div class="rv" style="--i:4"><dt>Activity log</dt><dd>Who did what, and when. It cannot be edited.</dd></div>
    <div class="rv" style="--i:5"><dt>Money</dt><dd>Stored in whole cents. A document is never converted to another currency.</dd></div>
  </dl>
</div></section></div>

<section><div class="w">
  <h2 class="rv">In the language each person reads</h2>
  <p class="sub rv">Everyone chooses their own. Pages, emails and notifications follow. Switch it here: this is the same page in the app.</p>
  <div class="lsw rv"><div class="seg" id="lsw"><button aria-pressed="true" data-i="len"><asis-48>English</asis-48></button><button aria-pressed="false" data-i="laz"><asis-48>Azərbaycanca</asis-48></button><button aria-pressed="false" data-i="lru"><asis-48>Русский</asis-48></button></div></div>
  <figure class="rv" style="margin-top:20px"><div class="shot frames" id="lframes"><img class="a" src="{{ asset('img/landing/language-en.jpg') }}" loading="lazy" width="1400" height="454" alt="The payment runs page in English"><img class="b" width="1400" height="454" alt=""></div></figure>
</div></section>

<section id="questions"><div class="w">
  <h2 class="rv">Questions</h2>
  <div class="qa">
    <div class="rv"><h3>Does it replace our accounting?</h3><p>No. 48Source covers buying, up to the approved invoice and the payment run. Accounting gets the documents by export or through an API and keeps the ledger. It works next to 1C and similar systems.</p></div>
    <div class="rv" style="--i:1"><h3>We already have suppliers. Do we start again?</h3><p>No. Suppliers are imported from Excel or CSV. New ones register themselves and are reviewed before they can be invited.</p></div>
    <div class="rv"><h3>Can we keep our approval rules?</h3><p>Yes. Steps are set per document type and amount, with a stand-in for someone who is away.</p></div>
    <div class="rv" style="--i:1"><h3>What does a supplier need?</h3><p>A browser and an email address. They see only their own requests, orders and invoices.</p></div>
    <div class="rv"><h3>We buy in several currencies.</h3><p>Each document keeps its currency. Exchange rates are used only to add totals and budgets together.</p></div>
    <div class="rv" style="--i:1"><h3>Can an auditor see why a supplier was chosen?</h3><p>Yes. One button puts the need, the invited suppliers, every quotation, the award and its reason, the orders, receipts and invoices into one file.</p></div>
    <div class="rv"><h3>Can people order small things without a tender?</h3><p>Yes. Items under a contract are ordered from the catalogue at the agreed price, and stores on the marketplace sell from stock.</p></div>
    <div class="rv" style="--i:1"><h3>Is there help for new users?</h3><p>Yes. A handbook written for each role, a guided tour of the menu, and a helper that answers questions from your own records.</p></div>
  </div>
</div></section>

<div class="w"><div class="contact rv" id="contact">
  <div><h2>Ask for a demo</h2><p class="sub">Tell us what your company buys. We will show you the system on a purchase like yours.</p></div>
  <form id="lead" method="post" action="{{ route('demo.store') }}" novalidate>
    @csrf
    <div class="hp" aria-hidden="true"><label>Website<input name="website" tabindex="-1" autocomplete="off"></label></div>
    <label>Name<input class="txt" name="name" autocomplete="name" maxlength="120" required><span class="err">Enter your name.</span></label>
    <label>Company<input class="txt" name="company" autocomplete="organization" maxlength="160" required><span class="err">Enter your company.</span></label>
    <label>Email<input class="txt" name="email" type="email" autocomplete="email" required><span class="err">Enter an email address.</span></label>
    <label>Phone<input class="txt" name="phone" type="tel" autocomplete="tel" maxlength="40"></label>
    <label class="full">What do you buy most?<textarea name="note" rows="3" maxlength="2000"></textarea></label>
    <div class="full"><button class="btn" type="submit">Send</button></div>
    <p class="full fine">We use what you send only to answer this request.</p>
    <p class="done" role="status"@if (session('demo_sent')) style="display:block"@endif>Sent. We will get back to you.</p>
    <p class="fail" role="alert"></p>
  </form>
</div></div>
</main>

<footer>
  <div class="w">
    <div class="f-top rv">
      <div class="f-brand">
        <a class="logo" href="{{ route('home') }}"><span aria-hidden="true">48</span><asis-48>48Source</asis-48></a>
        <p>Procurement software for buyers, suppliers and markets. Requests, contracts, orders, invoices and payments in one place.</p>
        <div class="lang f-lang">@foreach (['en' => 'English', 'az' => 'Azərbaycanca', 'ru' => 'Русский'] as $code => $name)<a href="{{ route('home', ['lang' => $code]) }}" hreflang="{{ $code }}" aria-current="{{ $here === $code ? 'true' : 'false' }}"><asis-48>{{ $name }}</asis-48></a>@endforeach</div>
      </div>
      <nav class="f-col" aria-label="Product"><h3>Product</h3><a href="#walk">How it works</a><a href="#try">Try the rules</a><a href="#inside">What is in it</a><a href="#who">Who uses it</a><a href="#questions">Questions</a></nav>
      <nav class="f-col" aria-label="Account"><h3>Account</h3>@auth<a href="{{ route('dashboard') }}">Open workspace</a>@else<a href="{{ route('login') }}">Sign in</a><a href="{{ route('register') }}">Register as a supplier</a>@endauth<a href="#contact">Ask for a demo</a>@auth<a href="{{ route('privacy') }}">Privacy</a>@endauth</nav>
    </div>

    <a class="team rv" href="https://48team.space" rel="noopener" aria-label="48team, the company behind 48Source. Opens 48team.space">
      <span class="team-l"><svg class="team-logo" viewBox="62 282 1006 226" role="img" aria-label="48team"><path fill="#E56411" d="M70 434 180 290v144z"/><path fill="#131313" d="M180 290h42v202h-42zM70 434h188v34H70z"/><circle fill="#E7CE00" cx="367" cy="347" r="58"/><circle fill="#7375FF" cx="367" cy="427" r="72"/><g fill="none" stroke="#131313" stroke-width="34"><path d="M521.5 318v174M472 384h98"/><path d="M696 456A45 45 0 1 1 704 430M616 431h90" stroke-width="30"/><circle cx="795" cy="430" r="45"/><path d="M839.5 368v124M912.5 368v124M912.5 418a33 33 0 0 1 66 0v74M978.5 418a33 33 0 0 1 66 0v74"/></g></svg></span>
      <span class="team-t"><b>48Source is made by 48team.</b><span><asis-48>software that earns its place.</asis-48> <span>Independent tools for teams that run things, built in Baku.</span></span></span>
      <span class="team-go"><asis-48>48team.space</asis-48><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M7 17 17 7M9 7h8v8"/></svg></span>
    </a>

    <div class="f-end">
      <span><asis-48>© {{ date('Y') }} 48team.</asis-48> <span>All rights reserved.</span></span>
      <span>Baku, Azerbaijan</span>
      <a href="#top" class="f-up">Back to top<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5M6 11l6-6 6 6"/></svg></a>
    </div>
  </div>
</footer>

<div id="tx" hidden><p data-k="step">Step {0} of {1}</p><p data-k="play">Play</p><p data-k="pause">Pause</p><p data-k="s_hidden">Prices are hidden. Click a row: nothing happens yet.</p><p data-k="s_open">The deadline has passed and the prices are open. Click a supplier to choose it.</p><p data-k="s_need">{0} is {1} AZN above the lowest quotation. Write the reason, at least a few words.</p><p data-k="s_low">{0} has the lowest total. No reason needed.</p><p data-k="s_sealed">Sealed. Not even an administrator can open a price before the deadline.</p><p data-k="s_done">Awarded to {0}. A purchase order for {1} AZN is drafted.</p><p data-k="s_done_r">Awarded to {0}. A purchase order for {1} AZN is drafted, and your reason is saved on the request for good.</p><p data-k="s_closed">Closed, prices open</p><p data-k="s_seal">Sealed</p><p data-k="s_award">Award</p><p data-k="s_awarded">Awarded</p><p data-k="m_ok">Matches</p><p data-k="m_notrec">{0} t not received</p><p data-k="m_pert">{0} per t</p><p data-k="m_over">{0} over</p><p data-k="m_under">{0} under</p><p data-k="m_msg_ok">Matches. The invoice can be approved for payment.</p><p data-k="m_msg_part">Matches. The invoice covers part of what was received; the rest can be invoiced later.</p><p data-k="m_msg_q">The invoice bills {0} t that was never accepted.</p><p data-k="m_msg_p">The price differs from the order.</p><p data-k="m_msg_end">It cannot be approved without a written reason.</p><p data-k="b_fit">The order fits the budget.</p><p data-k="b_show">Over budget by {0} AZN. This setting only shows it: nothing stops the order.</p><p data-k="b_warn">Over budget by {0} AZN. The buyer sees this warning and the budget owner is told. The order still goes out.</p><p data-k="b_block">Over budget by {0} AZN. The order is refused until the budget is raised.</p><p data-k="b_left">{0} left after this order</p><p data-k="b_issued">Issued.</p><p data-k="b_issued_w">Issued, with a warning on record.</p><p data-k="f_start">Choose a person and try to approve.</p><p data-k="f_ref">Refused. A payment run is approved by someone other than the person who created it.</p><p data-k="f_ok">Approved by {0}. The bank file can be exported now.</p><p data-k="f_wait">Waiting for approval</p><p data-k="f_appr">Approved</p><p data-k="sent">Sent. We will get back to you.</p><p data-k="fail">That did not go through. Check the fields and try again.</p></div>
<div class="lb" id="lb" role="dialog" aria-modal="true" aria-label="Screenshot"><button type="button" id="lbx">Close</button><img alt=""><p></p></div>

<script>
var IMG = @json($shots);
@verbatim
(function () {
  var $ = function (s, r) { return (r || document).querySelector(s); }, $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };
  var calm = matchMedia('(prefers-reduced-motion: reduce)').matches;
  var TX = {}; $$('#tx p').forEach(function (p) { TX[p.dataset.k] = p.textContent; });
  function T(k) { var a = arguments; return (TX[k] || k).replace(/\{(\d)\}/g, function (m, n) { return a[+n + 1]; }); }
  var fmt = function (n, d) { return n.toLocaleString('en-US', {minimumFractionDigits: d || 0, maximumFractionDigits: d || 0}); };

  // headline: words come up one after another
  var h1 = $('#h1'); h1.innerHTML = h1.textContent.split(' ').map(function (w, n) { return '<span style="--n:' + n + '">' + w + '</span>'; }).join(' ');

  // header, progress line, hero screenshot that lies back and stands up as you scroll
  var hdr = $('#hdr'), prog = $('#prog'), hero = $('#heroshot'), last = 0, tick = false;
  function onScroll() {
    var y = scrollY, max = document.documentElement.scrollHeight - innerHeight;
    prog.style.transform = 'scaleX(' + (max > 0 ? y / max : 0) + ')';
    hdr.classList.toggle('line', y > 10); hdr.classList.toggle('away', y > 500 && y > last); last = y;
    if (!calm && innerWidth > 960) { var r = hero.getBoundingClientRect(), p = Math.max(0, Math.min(1, (r.top - 90) / (innerHeight * .55))); hero.style.transform = 'rotateX(' + (p * 14).toFixed(2) + 'deg) scale(' + (1 - p * .05).toFixed(3) + ')'; }
    tick = false;
  }
  addEventListener('scroll', function () { if (!tick) { tick = true; requestAnimationFrame(onScroll); } }, {passive: true}); onScroll();

  // dots on the dashboard
  var tip = $('#tip'), dots = $$('.dot');
  function tipOn(d) { tip.innerHTML = d.querySelector('span').innerHTML; var x = parseFloat(d.style.left); tip.style.left = Math.min(86, Math.max(14, x)) + '%'; tip.style.top = d.style.top; tip.classList.add('on'); dots.forEach(function (o) { o.setAttribute('aria-expanded', o === d); }); }
  function tipOff() { tip.classList.remove('on'); dots.forEach(function (o) { o.setAttribute('aria-expanded', false); }); }
  dots.forEach(function (d) { d.addEventListener('mouseenter', function () { tipOn(d); }); d.addEventListener('focus', function () { tipOn(d); }); d.addEventListener('mouseleave', tipOff); d.addEventListener('blur', tipOff); d.addEventListener('click', function () { tipOn(d); }); });

  // reveal on scroll, count up
  var io = 'IntersectionObserver' in window && !calm ? new IntersectionObserver(function (es) { es.forEach(function (e) { if (!e.isIntersecting) return; e.target.classList.add('in'); io.unobserve(e.target);
    var c = e.target.querySelector('[data-count]'); if (c) { var to = +c.dataset.count, s = c.dataset.suffix || '', t0 = performance.now(); (function f(t) { var p = Math.min(1, (t - t0) / 1100), v = Math.round(to * (1 - Math.pow(1 - p, 3))); c.textContent = v + s; if (p < 1) requestAnimationFrame(f); })(t0); } }); }, {threshold: .15, rootMargin: '0px 0px -40px'}) : null;
  $$('.rv').forEach(function (e) { io ? io.observe(e) : e.classList.add('in'); });

  // a pair of stacked images that cross-fade
  function fader(frames) { var a = $('img.a', frames), b = $('img.b', frames), busy; return function (key, alt) { clearTimeout(busy); b.src = IMG[key]; frames.classList.add('swap'); busy = setTimeout(function () { a.src = IMG[key]; if (alt) a.alt = alt; frames.classList.remove('swap'); }, calm ? 0 : 520); }; }

  // walk-through with a marked area on each screen
  var FOCUS = {rfq: [18, 29.5, 79.5, 18, ''], compare: [36.2, 47, 18.2, 51, '', 1], order: [18, 58.5, 79.5, 14, ''], invoices: [56, 54, 13.5, 44, '', 1], payruns: [18, 42, 79.5, 21, '']};
  var steps = $$('#steps li'), box = $('#box'), wf = fader($('#frames')), cur = 0, playing = !calm, timer, DUR = 6500, started = false;
  function focus(k) { var f = FOCUS[k]; box.classList.remove('on'); setTimeout(function () { box.style.cssText = 'left:' + f[0] + '%;top:' + f[1] + '%;width:' + f[2] + '%;height:' + f[3] + '%'; box.classList.toggle('low', !f[5] && f[1] < 20); box.firstChild.textContent = steps[cur].querySelector('em').textContent; box.classList.add('on'); }, calm ? 0 : 620); }
  function step(i, user) { cur = i; steps.forEach(function (s, n) { s.classList.toggle('on', n === i); s.classList.remove('run'); s.style.setProperty('--dur', DUR + 'ms'); });
    var k = $('button', steps[i]).dataset.i; if (user !== 'first') wf(k); focus(k); $('#stepno').textContent = T('step', i + 1, steps.length);
    clearTimeout(timer); if (playing) { void steps[i].offsetWidth; steps[i].classList.add('run'); timer = setTimeout(function () { step((cur + 1) % steps.length); }, DUR); } }
  steps.forEach(function (s, n) { $('button', s).addEventListener('click', function () { started = true; playing = false; $('#playbtn').textContent = T('play'); step(n, true); }); });
  $('#playbtn').addEventListener('click', function () { started = true; playing = !playing; this.textContent = T(playing ? 'pause' : 'play'); step(cur, 'first'); });
  if (calm) $('#playbtn').textContent = T('play');
  if ('IntersectionObserver' in window) new IntersectionObserver(function (e, o) { if (e[0].isIntersecting && !started) { started = true; step(0, 'first'); o.disconnect(); } }, {threshold: .35}).observe($('#frames')); else step(0, 'first');

  // roles and languages
  var rf = fader($('#rframes')), rb = $$('#roles button'); rb.forEach(function (b) { b.addEventListener('click', function () { rb.forEach(function (x) { x.setAttribute('aria-selected', x === b); }); rf(b.dataset.i); }); });
  var lf = fader($('#lframes')), lb = $$('#lsw button'); lb.forEach(function (b) { b.addEventListener('click', function () { lb.forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); lf(b.dataset.i); }); });

  // gallery reel and the full-size view
  var box2 = $('#lb'), opener;
  function lbOpen(el) { opener = el; $('img', box2).src = IMG[el.dataset.lb] || $('img', el).src; $('p', box2).textContent = ($('b', el) || $('h3', el.parentNode) || {}).textContent || ''; box2.classList.add('on'); $('#lbx').focus(); }
  function lbClose() { box2.classList.remove('on'); if (opener) opener.focus(); }
  document.addEventListener('click', function (e) { var t = e.target.closest('[data-lb]'); if (t) lbOpen(t); else if (e.target === box2 || e.target.id === 'lbx') lbClose(); });
  document.addEventListener('keydown', function (e) { if (e.key === 'Escape') lbClose(); });
  $$('.zoom').forEach(function (z) { z.tabIndex = 0; z.setAttribute('role', 'button'); z.addEventListener('keydown', function (e) { if (e.key === 'Enter') lbOpen(z); }); });

  // demos
  var tabs = $$('.try-t button'), demos = $$('.demo'); tabs.forEach(function (t) { t.addEventListener('click', function () { tabs.forEach(function (x) { x.setAttribute('aria-selected', x === t); }); demos.forEach(function (d, n) { d.classList.toggle('on', n === +t.dataset.d); }); }); });
  function msg(el, kind, text) { el.className = 'msg ' + kind; el.textContent = text; }

  // 1. sealed bids and award
  var rows = $$('#bids tbody tr'), open = false, pick = null, ck, left = 8, low = Math.min.apply(null, rows.map(function (r) { return +r.dataset.v; }));
  function bidState() { var why = $('#why'), need = open && pick && +pick.dataset.v !== low, txt = $('#whytxt').value.trim(); why.classList.toggle('on', !!need);
    $('#award').disabled = !open || !pick || (need && txt.length < 10);
    if (!open) msg($('#bidmsg'), '', T('s_hidden')); else if (!pick) msg($('#bidmsg'), '', T('s_open'));
    else if (need) msg($('#bidmsg'), 'warn', T('s_need', pick.dataset.n, fmt(pick.dataset.v - low, 2))); else msg($('#bidmsg'), 'ok', T('s_low', pick.dataset.n)); }
  function reveal() { if (open) return; open = true; clearInterval(ck); $('#clock').textContent = '00:00'; $('#sealst').className = 'bdg ok'; $('#sealst').textContent = T('s_closed'); $('#sealgo').disabled = true; rows.forEach(function (r, n) { setTimeout(function () { $('.price', r).classList.remove('hid'); }, calm ? 0 : n * 220); }); bidState(); }
  function bidReset() { open = false; pick = null; left = 8; clearInterval(ck); rows.forEach(function (r) { r.classList.remove('sel'); $('.price', r).classList.add('hid'); }); $('#whytxt').value = ''; $('#clock').textContent = '00:08'; $('#sealst').className = 'bdg info'; $('#sealst').textContent = T('s_seal'); $('#sealgo').disabled = false; $('#award').textContent = T('s_award'); bidState(); }
  $('#sealgo').addEventListener('click', function () { this.disabled = true; ck = setInterval(function () { left--; $('#clock').textContent = '00:0' + Math.max(0, left); if (left <= 0) reveal(); }, calm ? 1 : 350); });
  rows.forEach(function (r) { r.addEventListener('click', function () { if (!open) { msg($('#bidmsg'), 'bad', T('s_sealed')); return; } pick = r; rows.forEach(function (x) { x.classList.toggle('sel', x === r); }); bidState(); }); });
  $('#whytxt').addEventListener('input', bidState); $('#bidreset').addEventListener('click', bidReset);
  $('#award').addEventListener('click', function () { var need = +pick.dataset.v !== low; msg($('#bidmsg'), 'ok', T(need ? 's_done_r' : 's_done', pick.dataset.n, fmt(+pick.dataset.v, 2))); this.disabled = true; this.textContent = T('s_awarded'); });

  // 2. three-way match
  function match() { var r = +$('#m-r').value, q = +$('#m-q').value, p = +$('#m-p').value, okQ = q <= r + 1e-9, okP = Math.abs(p - 660) < 1e-9, tag = function (ok, t) { return '<span class="bdg ' + (ok ? 'ok' : 'bad') + '">' + t + '</span>'; };
    $('#m-ro').textContent = $('#m-c1').textContent = r.toFixed(1); $('#m-qo').textContent = $('#m-c2').textContent = q.toFixed(1); $('#m-po').textContent = $('#m-c3').textContent = p.toFixed(2);
    $('#m-c4').textContent = fmt(r * 660, 2); $('#m-c5').textContent = fmt(q * p, 2);
    $('#m-v1').innerHTML = tag(okQ, okQ ? T('m_ok') : T('m_notrec', (q - r).toFixed(1))); $('#m-v2').innerHTML = tag(okP, okP ? T('m_ok') : T('m_pert', (p > 660 ? '+' : '') + (p - 660).toFixed(2)));
    var over = q * p - Math.min(q, r) * 660; $('#m-v3').innerHTML = tag(okQ && okP, okQ && okP ? T('m_ok') : (over >= 0 ? T('m_over', fmt(over, 2)) : T('m_under', fmt(-over, 2))));
    if (okQ && okP) msg($('#m-msg'), 'ok', T(q < r - 1e-9 ? 'm_msg_part' : 'm_msg_ok'));
    else msg($('#m-msg'), 'bad', (okQ ? '' : T('m_msg_q', (q - r).toFixed(1)) + ' ') + (okP ? '' : T('m_msg_p') + ' ') + T('m_msg_end')); }
  ['m-r', 'm-q', 'm-p'].forEach(function (i) { $('#' + i).addEventListener('input', match); }); $('#m-fit').addEventListener('click', function () { $('#m-q').value = $('#m-r').value; $('#m-p').value = 660; match(); }); match();

  // 3. budget
  var mode = 'warn';
  function budget() { var a = +$('#b-a').value, left = 70000 - a, over = left < 0; $('#b-o').textContent = fmt(a); $('#b-new').style.left = '86%'; $('#b-new').style.width = Math.min(14, a / 5000) + '%'; $('#b-new').style.background = over ? 'var(--bad)' : 'var(--lime-d)';
    $('#b-left').textContent = over ? T('m_over', fmt(-left)) : T('b_left', fmt(left)); $('#b-left').style.color = over ? 'var(--bad)' : ''; $('#b-res').textContent = '';
    if (!over) msg($('#b-msg'), 'ok', T('b_fit')); else if (mode === 'show') msg($('#b-msg'), '', T('b_show', fmt(-left)));
    else if (mode === 'warn') msg($('#b-msg'), 'warn', T('b_warn', fmt(-left))); else msg($('#b-msg'), 'bad', T('b_block', fmt(-left)));
    $('#b-go').disabled = over && mode === 'block'; }
  $('#b-a').addEventListener('input', budget); $$('#b-mode button').forEach(function (b) { b.addEventListener('click', function () { mode = b.dataset.m; $$('#b-mode button').forEach(function (x) { x.setAttribute('aria-pressed', x === b); }); budget(); }); });
  $('#b-go').addEventListener('click', function () { $('#b-res').textContent = T(+$('#b-a').value > 70000 && mode === 'warn' ? 'b_issued_w' : 'b_issued'); }); budget();

  // 4. second person
  $('#f-go').addEventListener('click', function () { var i = $('#f-who').selectedIndex; if (i === 0) { msg($('#f-msg'), 'bad', T('f_ref')); return; }
    msg($('#f-msg'), 'ok', T('f_ok', $('#f-who').options[$('#f-who').selectedIndex].text.split(' (')[0])); $('#f-st').className = 'bdg ok'; $('#f-st').textContent = T('f_appr'); this.disabled = true; });
  $('#f-re').addEventListener('click', function () { msg($('#f-msg'), '', T('f_start')); $('#f-st').className = 'bdg warn'; $('#f-st').textContent = T('f_wait'); $('#f-go').disabled = false; $('#f-who').selectedIndex = 0; });

  // menu shows where you are
  var links = $$('header nav a'); if ('IntersectionObserver' in window) { var so = new IntersectionObserver(function (es) { es.forEach(function (e) { if (e.isIntersecting) links.forEach(function (l) { l.classList.toggle('here', l.getAttribute('href') === '#' + e.target.id); }); }); }, {rootMargin: '-45% 0px -50% 0px'}); links.forEach(function (l) { var s = $(l.getAttribute('href')); if (s) so.observe(s); }); }

  var form = $('#lead'); form.addEventListener('submit', function (e) { e.preventDefault(); var ok = true, fail = $('.fail', form), btn = $('button', form);
    $$('[required]', form).forEach(function (i) { var bad = !i.value.trim() || (i.type === 'email' && !/.+@.+\..+/.test(i.value)); i.parentNode.classList.toggle('badf', bad); if (bad && ok) { i.focus(); ok = false; } });
    if (!ok) return; fail.style.display = 'none'; btn.disabled = true;
    fetch(form.action, {method: 'POST', headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'}, body: new FormData(form)})
      .then(function (r) { if (!r.ok) throw r; $('.done', form).style.display = 'block'; form.reset(); })
      .catch(function () { fail.textContent = T('fail'); fail.style.display = 'block'; btn.disabled = false; }); });
})();
@endverbatim
</script>
</body>
</html>

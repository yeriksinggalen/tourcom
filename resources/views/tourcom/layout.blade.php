<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="theme-color" content="#103d39"><title>@yield('title','Ringkasan') · TourCom</title><link rel="stylesheet" href="{{ asset('tourcom/studio.css').'?v='.filemtime(public_path('tourcom/studio.css')) }}"></head>
<body>
<a class="skip" href="#main">Langsung ke isi</a>
<div class="frame"><aside class="side" id="navigation"><a class="brand" href="{{ url('/') }}"><span class="mark" aria-hidden="true">T</span>TourCom</a>
<div class="wslabel">WORKSPACE</div><form action="{{url('/workspace')}}" method="post" class="space">@csrf
<label class="sr" for="workspace">Pilih workspace</label><select id="workspace" name="workspace" onchange="this.form.submit()">@foreach($spaces as $s)<option value="{{$s->id}}" @selected($s->id===$ws->item->id)>{{$s->name}}</option>@endforeach</select><noscript><button>Ganti</button></noscript></form>
<nav aria-label="Navigasi workspace"><a class="navitem {{ request()->is('/')?'chosen':'' }}" href="{{url('/')}}"><span class="dot"></span>Ringkasan</a>
@foreach(\App\TourCom\Catalog::GROUPS as $group=>$modules)
@if(collect($modules)->contains(fn($m)=>$ws->read($m)))<div class="navlabel">{{$group}}</div>
@foreach($modules as $m)@if($ws->read($m))<a class="navitem {{($module??'')===$m?'chosen':''}}" href="{{url('/modul/'.$m)}}" @if(($module??'')===$m) aria-current="page" @endif><span class="dot"></span>{{\App\TourCom\Catalog::TITLES[$m]}}</a>@endif @endforeach
@endif @endforeach</nav>
<div class="account"><span class="avatar">{{mb_strtoupper(mb_substr(auth()->user()->name,0,1))}}</span><div><a href="{{url('/akun')}}" title="Akun saya"><b>{{auth()->user()->name}}</b></a><small>{{implode(' · ',$ws->roles)}}</small></div><form method="post" action="{{url('/keluar')}}">@csrf<button title="Keluar dari akun" aria-label="Keluar dari akun" class="logout">↪</button></form></div>
</aside><div class="canvas"><header class="top"><div class="crumb"><button type="button" class="menubtn" aria-controls="navigation" aria-expanded="false" onclick="const opened=document.body.classList.toggle('nav-open'); this.setAttribute('aria-expanded',opened)">☰ Menu</button><span>TourCom</span><i>/</i><strong>@yield('title','Ringkasan')</strong></div><span class="mode"><b></b>{{$ws->item->mode==='simulation'?'Simulasi kelas':'Workspace operasional'}}</span></header>
<main id="main" class="main">@if(session('using_default_password') && !request()->is('akun'))<div role="status" class="warnbanner"><span>Anda masih memakai kata sandi bawaan (<code>123456789</code>). Segera perbarui demi keamanan akun.</span> <a class="textlink" href="{{url('/akun')}}">Ganti kata sandi →</a></div>@endif @if(session('ok'))<div role="status" class="notice">{{session('ok')}}</div>@endif @if($errors->any())<div role="alert" class="error"><strong>Periksa isian berikut.</strong><ul>@foreach($errors->all() as $err)<li>{{$err}}</li>@endforeach</ul></div>@endif @yield('content')</main>
<footer>TourCom <span>Komunikasi Digital Pariwisata · PAR 307</span></footer></div></div></body></html>

<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Masuk · TourCom</title><link rel="stylesheet" href="{{asset('tourcom/studio.css').'?v='.filemtime(public_path('tourcom/studio.css'))}}"></head>
<body class="authbody"><main class="login"><section class="cover"><a class="brand" href="{{url('/beranda')}}"><span class="mark" aria-hidden="true">T</span>TourCom</a><div><div class="overline light">PAR 307 · STUDIO KAMPANYE</div><h1>Komunikasi digital<br><em>pariwisata.</em></h1><p>Kelola kampanye destinasi, tinjau etika konten, dan ukur hasilnya bersama tim.</p></div><div class="coverlines" aria-hidden="true"></div></section><section class="logform"><div class="overline">WORKSPACE TOURCOM</div><h2>Masuk ke studio</h2><p class="muted">Gunakan akun yang terdaftar di workspace Anda.</p>
@if($errors->any())<div role="alert" class="error">{{$errors->first()}}</div>@endif
<form method="post" action="{{url('/masuk')}}">@csrf
<label for="email">Alamat email</label>
<input id="email" name="email" type="email" value="{{old('email')}}" autocomplete="username" required autofocus>
<label for="password">Kata sandi</label>
<input id="password" name="password" type="password" autocomplete="current-password" required>
<div class="rememberrow"><label class="remembercheck" for="remember"><input id="remember" name="remember" type="checkbox" value="1" {{old('remember')?'checked':''}}> Ingat saya di perangkat ini</label></div>
<button class="btn" type="submit">Masuk ke workspace <span>→</span></button>
</form>
<div class="loginhelp"><span>Belum punya akun?</span> Hubungi administrator workspace Anda untuk didaftarkan.</div>
<a class="loginback" href="{{url('/beranda')}}">← Kembali ke beranda</a>
</section></main></body></html>

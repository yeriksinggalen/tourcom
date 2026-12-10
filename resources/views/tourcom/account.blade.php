@extends('tourcom.layout')
@section('title','Akun saya')
@section('content')
<div class="heading"><div><div class="overline">{{$ws->item->name}}</div><h1>Akun saya</h1><p class="muted">{{auth()->user()->name}} · {{auth()->user()->email}}</p></div></div>
<section class="panel"><h2>Ganti kata sandi</h2><p class="muted">Gunakan minimal 8 karakter untuk kata sandi baru.</p><form method="post" class="recordform" action="{{url('/akun')}}">@csrf<div class="formgrid"><label>Kata sandi sekarang<input type="password" name="current_password" required autocomplete="current-password"></label><label>Kata sandi baru<input type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"></label><label>Ulangi kata sandi baru<input type="password" name="password_confirmation" required autocomplete="new-password"></label></div><div class="formactions"><button class="btn">Simpan kata sandi</button></div></form></section>
@endsection

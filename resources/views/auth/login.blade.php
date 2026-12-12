@extends('layouts.app')
@section('title', 'Masuk')
@section('content')
<section class="auth-shell"><div class="auth-card">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">e</span><span>electro<span class="brand-light">mart</span></span></a>
    <h1>Senang melihatmu lagi.</h1><p>Masuk untuk melihat pesanan dan melanjutkan belanja.</p>
    @if($errors->any())<div class="form-errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('login.store') }}" class="form-grid">@csrf
        <div class="form-field full"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus></div>
        <div class="form-field full"><label for="password">Kata sandi</label><input id="password" name="password" type="password" autocomplete="current-password" required></div>
        <div class="form-field full"><label><input type="checkbox" name="remember" value="1" style="width:auto"> Ingat saya</label></div>
        <button class="button button-dark" type="submit">Masuk ke akun <span>→</span></button>
    </form>
    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
</div></section>
@endsection

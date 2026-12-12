@extends('layouts.app')
@section('title', 'Buat Akun')
@section('content')
<section class="auth-shell"><div class="auth-card">
    <a class="brand" href="{{ route('home') }}"><span class="brand-mark">e</span><span>electro<span class="brand-light">mart</span></span></a>
    <h1>Mulai dari sini.</h1><p>Belanja gadget impianmu, atau buka toko dan jual perangkatmu.</p>
    @if($errors->any())<div class="form-errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form method="POST" action="{{ route('register.store') }}" class="form-grid">@csrf
        <div class="form-field full"><label for="name">Nama lengkap</label><input id="name" name="name" value="{{ old('name') }}" autocomplete="name" required></div>
        <div class="form-field full"><label for="email">Email</label><input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required></div>
        <div class="form-field full"><label for="role">Saya ingin</label><select name="role" id="role"><option value="buyer" @selected(old('role', request('role')) !== 'seller')>Belanja sebagai pembeli</option><option value="seller" @selected(old('role', request('role')) === 'seller')>Berjualan sebagai seller</option></select></div>
        <div class="form-field full" id="storeNameField"><label for="store_name">Nama toko</label><input id="store_name" name="store_name" value="{{ old('store_name') }}" placeholder="Contoh: Gadget Pilihan"><span class="form-help">Nama toko dapat diubah nanti.</span></div>
        <div class="form-field full"><label for="password">Kata sandi (minimal 8 karakter)</label><input id="password" name="password" type="password" autocomplete="new-password" required></div>
        <div class="form-field full"><label for="password_confirmation">Ulangi kata sandi</label><input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required></div>
        <button class="button button-dark" type="submit">Buat akun ElectroMart <span>→</span></button>
    </form>
    <p class="auth-switch">Sudah punya akun? <a href="{{ route('login') }}">Masuk</a></p>
</div></section>
@endsection
@push('scripts')
<script>
(() => {
    const role = document.getElementById('role');
    const field = document.getElementById('storeNameField');
    const input = document.getElementById('store_name');
    function update() { field.hidden = role.value !== 'seller'; input.required = role.value === 'seller'; }
    role.addEventListener('change', update);
    update();
})();
</script>
@endpush

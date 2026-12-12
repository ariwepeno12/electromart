@extends('layouts.app')
@section('title', 'Pengguna')
@section('content')
<section class="container page-wrap">
    <span class="eyebrow">KOMUNITAS ELECTROMART</span><h1 class="page-title">Pengguna marketplace.</h1><p class="page-subtitle">Tinjau akun pembeli, penjual, dan admin.</p>
    <nav class="side-nav" style="flex-direction:row;margin:17px 0"><a href="{{ route('admin.dashboard') }}">Ringkasan</a><a href="{{ route('admin.orders.index') }}">Transaksi</a><a href="{{ route('admin.categories.index') }}">Kategori</a><a class="active" href="{{ route('admin.users.index') }}">Pengguna</a></nav>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Pengguna</th><th>Email</th><th>Peran</th><th>Produk penjual</th><th>Saldo internal penjual</th><th>Bergabung</th></tr></thead><tbody>@foreach($users as $user)<tr><td><strong>{{ $user->name }}</strong></td><td>{{ $user->email }}</td><td><span class="status-pill">{{ str($user->role)->title() }}</span></td><td>{{ $user->products_count }}</td><td>Rp {{ number_format((float)$user->balance, 0, ',', '.') }}</td><td>{{ $user->created_at->format('d M Y') }}</td></tr>@endforeach</tbody></table></div><div class="pagination-wrap">{{ $users->links() }}</div>
</section>
@endsection

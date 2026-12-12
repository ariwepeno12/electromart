@extends('layouts.app')
@section('title', 'Kategori')
@section('content')
<section class="container page-wrap">
    <span class="eyebrow">KATALOG MARKETPLACE</span><h1 class="page-title">Kelola kategori.</h1><p class="page-subtitle">Atur kategori produk yang ditampilkan pada katalog.</p>
    <nav class="side-nav" style="flex-direction:row;margin:17px 0"><a href="{{ route('admin.dashboard') }}">Ringkasan</a><a href="{{ route('admin.orders.index') }}">Transaksi</a><a class="active" href="{{ route('admin.categories.index') }}">Kategori</a><a href="{{ route('admin.users.index') }}">Pengguna</a></nav>
    @if($errors->any())<div class="form-errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel form-grid" method="POST" action="{{ route('admin.categories.store') }}" style="margin-bottom:20px">@csrf
        <div class="form-field"><label for="name">Nama kategori</label><input id="name" name="name" required maxlength="100"></div>
        <div class="form-field"><label for="icon">Ikon / emoji</label><input id="icon" name="icon" maxlength="20" placeholder="💻"></div>
        <div class="form-field full"><label for="description">Deskripsi singkat (opsional)</label><input id="description" name="description" maxlength="500"></div>
        <div class="form-field full"><button class="button button-dark">+ Tambah kategori</button></div>
    </form>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Kategori</th><th>Slug</th><th>Produk terdaftar</th><th>Dibuat</th></tr></thead><tbody>@foreach($categories as $category)<tr><td>{{ $category->icon }} &nbsp; <strong>{{ $category->name }}</strong></td><td>{{ $category->slug }}</td><td>{{ $category->products_count }}</td><td>{{ $category->created_at->format('d M Y') }}</td></tr>@endforeach</tbody></table></div>
</section>
@endsection

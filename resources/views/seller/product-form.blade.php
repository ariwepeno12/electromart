@extends('layouts.app')
@section('title', $product->exists ? 'Ubah Produk' : 'Tambah Produk')
@section('content')
<section class="container page-wrap" style="max-width:850px">
    <div class="breadcrumb"><a href="{{ route('seller.dashboard') }}">Dashboard penjual</a><span>›</span><span>{{ $product->exists ? 'Ubah produk' : 'Tambah produk' }}</span></div>
    <span class="eyebrow">TOKO KAMU, PILIHANMU</span><h1 class="page-title">{{ $product->exists ? 'Perbarui produk.' : 'Jual perangkatmu.' }}</h1><p class="page-subtitle">Jelaskan kondisi produk secara jujur, terutama untuk barang preloved.</p>
    @if($errors->any())<div class="form-errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <form class="panel form-grid" style="margin-top:20px" method="POST" enctype="multipart/form-data" action="{{ $product->exists ? route('seller.products.update', $product) : route('seller.products.store') }}">@csrf @if($product->exists)@method('PUT')@endif
        <div class="form-field full"><label for="name">Nama produk</label><input id="name" name="name" value="{{ old('name', $product->name) }}" maxlength="180" required></div>
        <div class="form-field"><label for="category_id">Kategori</label><select id="category_id" name="category_id" required><option value="">Pilih kategori</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected(old('category_id', $product->category_id) == $category->id)>{{ $category->name }}</option>@endforeach</select></div>
        <div class="form-field"><label for="brand">Merek</label><input id="brand" name="brand" value="{{ old('brand', $product->brand) }}" maxlength="100"></div>
        <div class="form-field"><label for="condition">Kondisi barang</label><select id="condition" name="condition" required><option value="new" @selected(old('condition', $product->condition ?: 'new') === 'new')>Baru</option><option value="used" @selected(old('condition', $product->condition) === 'used')>Preloved / bekas</option></select></div>
        <div class="form-field"><label for="condition_grade">Kondisi spesifik</label><input id="condition_grade" name="condition_grade" value="{{ old('condition_grade', $product->condition_grade) }}" placeholder="Contoh: Bekas — sangat baik" maxlength="60"></div>
        <div class="form-field"><label for="price">Harga (Rp)</label><input id="price" name="price" type="number" min="1000" max="999999999" step="1000" value="{{ old('price', $product->price) }}" required></div>
        <div class="form-field"><label for="stock">Stok</label><input id="stock" name="stock" type="number" min="1" max="10000" value="{{ old('stock', $product->stock ?: 1) }}" required></div>
        <div class="form-field full"><label for="description">Deskripsi produk</label><textarea id="description" name="description" maxlength="5000" required>{{ old('description', $product->description) }}</textarea></div>
        <div class="form-field full"><label for="condition_notes">Catatan kondisi (disarankan untuk barang bekas)</label><textarea id="condition_notes" name="condition_notes" maxlength="1500">{{ old('condition_notes', $product->condition_notes) }}</textarea></div>
        <div class="form-field"><label for="warranty_info">Informasi garansi</label><input id="warranty_info" name="warranty_info" value="{{ old('warranty_info', $product->warranty_info) }}" maxlength="150"></div>
        <div class="form-field"><label for="image">Foto produk</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/webp"><span class="form-help">JPG, PNG, atau WebP. Maksimal 4 MB.</span></div>
        <div class="form-field full"><label for="specs">Spesifikasi (satu spesifikasi per baris)</label><textarea id="specs" name="specs" placeholder="RAM 16 GB&#10;SSD 512 GB">{{ old('specs', is_array($product->specs) ? implode("\n", $product->specs) : '') }}</textarea></div>
        <div class="form-field full" style="display:flex;flex-direction:row;gap:10px"><a class="button button-outline" href="{{ route('seller.dashboard') }}">Batal</a><button class="button button-dark" type="submit">{{ $product->exists ? 'Simpan perubahan' : 'Publikasikan produk' }} <span>→</span></button></div>
    </form>
</section>
@endsection

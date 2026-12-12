@extends('layouts.app')

@section('title', 'Temukan Teknologi Favoritmu')

@section('content')
<section class="hero">
    <div class="container hero-grid">
        <div class="hero-copy">
            <span class="eyebrow"><span class="eyebrow-dot"></span> MARKETPLACE ELEKTRONIK PILIHAN</span>
            <h1>Teknologi hebat.<br><span>Cerita baru.</span></h1>
            <p>Temukan gadget baru & preloved terkurasi dari penjual tepercaya. Lebih hemat, lebih bijak, tetap penuh gaya.</p>
            <div class="hero-actions"><a class="button button-lime" href="#koleksi">Jelajahi koleksi <span>↘</span></a><a class="hero-text-link" href="{{ route('register', ['role' => 'seller']) }}">Punya barang untuk dijual? <span>→</span></a></div>
            <div class="hero-proof"><div class="proof-avatars"><span>R</span><span>A</span><span>D</span><span>+</span></div><div><strong>Ribuan gadget, satu tempat</strong><small>Pilihan pembayaran online dan COD</small></div></div>
        </div>
        <div class="hero-visual">
            <div class="hero-visual-top"><span>THE EVERYDAY UPGRADE</span><span>01 — 04</span></div>
            <div class="hero-image-wrap"><img src="https://images.unsplash.com/photo-1496181133206-80ce9b88a853?auto=format&fit=crop&w=1200&q=90" alt="Laptop modern di atas meja kerja" fetchpriority="high"><div class="image-label"><span>CURATED TECH</span><b>Temukan yang cocok.</b></div></div>
            <div class="hero-float"><span class="float-spark">✳</span><div><strong>Preloved, re-loved.</strong><small>Barang berkualitas, harga bersahabat.</small></div><span class="float-arrow">↗</span></div>
            <div class="hero-stamp">BUY<br>BETTER<br>LIVE<br>SMARTER.</div>
        </div>
    </div>
</section>

<section class="container benefit-strip" aria-label="Keunggulan ElectroMart">
    <div><span>◈</span><strong>Barang terkurasi</strong><small>Detail kondisi transparan</small></div>
    <div><span>⌑</span><strong>Escrow protection</strong><small>Bayar aman, dana terlindungi</small></div>
    <div><span>↗</span><strong>Penjual tepercaya</strong><small>Transaksi diawasi admin</small></div>
    <div><span>⟲</span><strong>Teknologi berkelanjutan</strong><small>Perangkat layak pakai lagi</small></div>
</section>

<section class="container category-section">
    <div class="section-heading"><div><span class="eyebrow">JELAJAHI KATEGORI</span><h2>Ada yang kamu cari?</h2></div><a class="arrow-link" href="#koleksi">Semua kategori <span>→</span></a></div>
    <div class="category-grid">
        @foreach($categories as $category)
        <a class="category-card" href="{{ route('home', ['category' => $category->slug]) }}"><span class="category-icon">{{ $category->icon ?: '✳' }}</span><span><strong>{{ $category->name }}</strong><small>{{ $category->products_count }} produk</small></span><i>↗</i></a>
        @endforeach
    </div>
</section>

<section class="catalog-section" id="koleksi">
    <div class="container">
        <div class="section-heading catalog-heading"><div><span class="eyebrow">PILIHAN HARI INI</span><h2>Barang baik, <span>cerita baru.</span></h2><p>Setiap perangkat punya potensi untuk dicintai kembali.</p></div><a class="button button-outline" href="{{ route('home', ['condition' => 'used']) }}">Lihat preloved <span>↗</span></a></div>
        <div class="filter-row">
            <div class="filter-pills">
                <a class="{{ !request('condition') ? 'selected' : '' }}" href="{{ route('home', request()->except('condition', 'page')) }}">Semua</a>
                <a class="{{ request('condition') === 'new' ? 'selected' : '' }}" href="{{ route('home', array_merge(request()->except('page'), ['condition' => 'new'])) }}">Baru</a>
                <a class="{{ request('condition') === 'used' ? 'selected' : '' }}" href="{{ route('home', array_merge(request()->except('page'), ['condition' => 'used'])) }}">Preloved</a>
            </div>
            <form method="GET" action="{{ route('home') }}" class="sort-form">
                @foreach(request()->except('sort', 'page') as $key => $value)<input type="hidden" name="{{ $key }}" value="{{ $value }}">@endforeach
                <label for="sort">Urutkan</label><select name="sort" id="sort" onchange="this.form.submit()"><option value="">Terbaru</option><option value="price_asc" @selected(request('sort') === 'price_asc')>Harga terendah</option><option value="price_desc" @selected(request('sort') === 'price_desc')>Harga tertinggi</option></select>
            </form>
        </div>
        <div class="product-grid">
            @forelse($products as $product)
                @include('storefront.partials.product-card', ['product' => $product])
            @empty
                <div class="empty-state"><span>⌕</span><h3>Belum ada produk yang cocok</h3><p>Coba ubah kata pencarian atau pilih kategori lain.</p><a class="button button-dark" href="{{ route('home') }}">Lihat semua produk</a></div>
            @endforelse
        </div>
        <div class="pagination-wrap">{{ $products->links() }}</div>
    </div>
</section>
<section class="container seller-banner"><div class="seller-banner-icon">↗</div><div><span class="eyebrow">PUNYA GADGET YANG SUDAH JARANG DIPAKAI?</span><h2>Kasih kesempatan kedua untuk barang baik.</h2><p>Jual perangkatmu ke komunitas yang menghargai teknologi.</p></div><a class="button button-lime" href="{{ route('register', ['role' => 'seller']) }}">Mulai berjualan <span>→</span></a></section>
@endsection

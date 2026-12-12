@extends('layouts.app')
@section('title', $product->name)
@section('content')
<section class="container page-wrap">
    <div class="breadcrumb"><a href="{{ route('home') }}">Beranda</a><span>›</span><a href="{{ route('home', ['category' => $product->category->slug]) }}">{{ $product->category->name }}</a><span>›</span><span>{{ $product->name }}</span></div>
    <div class="detail-grid">
        <div class="detail-image">
            @if($product->image)<img src="{{ \Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->name }}">@else<span class="product-placeholder">{{ $product->category->icon ?: '✳' }}</span>@endif
            <span class="condition-badge {{ $product->condition === 'used' ? 'used' : 'new' }}">{{ $product->condition === 'used' ? 'PRELOVED' : 'BARU' }}</span>
        </div>
        <div class="detail-info">
            <div class="product-brand">{{ $product->brand ?: $product->category->name }} · {{ $product->category->name }}</div>
            <h1>{{ $product->name }}</h1>
            <div class="detail-condition">{{ $product->condition_grade ?: ($product->condition === 'used' ? 'Barang bekas terkurasi' : 'Produk baru') }}</div>
            <div class="detail-price">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</div>
            <div class="detail-condition">Stok tersedia: {{ $product->stock }} unit</div>
            <p class="detail-description">{{ $product->description }}</p>
            <div class="detail-facts">
                <div><span>Kondisi</span><strong>{{ $product->condition === 'used' ? 'Preloved · '.($product->condition_grade ?: 'terkurasi') : 'Baru' }}</strong></div>
                <div><span>Garansi</span><strong>{{ $product->warranty_info ?: 'Sesuai deskripsi produk' }}</strong></div>
                @if($product->condition_notes)<div class="form-field full"><span>Catatan kondisi</span><strong>{{ $product->condition_notes }}</strong></div>@endif
                @if($product->specs)<div class="form-field full"><span>Spesifikasi</span><strong>{{ implode(' · ', $product->specs) }}</strong></div>@endif
            </div>
            @auth
                @if($product->seller_id !== auth()->id())
                    <form method="POST" action="{{ route('cart.store', $product) }}" class="inline-form">@csrf
                        <input type="number" name="quantity" min="1" max="{{ min(99, $product->stock) }}" value="1" aria-label="Jumlah" style="width:65px;padding:10px;border:1px solid #dfe5df;border-radius:5px">
                        <button class="button button-dark" type="submit">Tambah ke keranjang <span>→</span></button>
                    </form>
                @else
                    <a class="button button-outline" href="{{ route('seller.dashboard') }}">Kelola produk saya</a>
                @endif
            @else
                <a class="button button-dark" href="{{ route('login') }}">Masuk untuk membeli <span>→</span></a>
            @endauth
            <div class="seller-mini"><span class="seller-mini-avatar">{{ strtoupper(substr($product->seller->store_name ?: $product->seller->name, 0, 1)) }}</span><div><strong>{{ $product->seller->store_name ?: $product->seller->name }}</strong><small>Penjual ElectroMart · {{ $product->seller->products()->where('is_active', true)->count() }} produk aktif</small></div></div>
        </div>
    </div>
    @if($related->isNotEmpty())<div class="section-heading" style="margin-top:54px"><div><span class="eyebrow">MUNGKIN KAMU SUKA</span><h2>Temukan yang lain.</h2></div></div><div class="product-grid">@foreach($related as $relatedProduct)@include('storefront.partials.product-card', ['product' => $relatedProduct])@endforeach</div>@endif
</section>
@endsection

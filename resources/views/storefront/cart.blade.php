@extends('layouts.app')
@section('title', 'Keranjang')
@section('content')
<section class="container page-wrap">
    <span class="eyebrow">BELANJA PILIHANMU</span><h1 class="page-title">Keranjang <span style="color:#84965a">({{ $items->sum('quantity') }})</span></h1><p class="page-subtitle">Periksa pilihanmu sebelum melanjutkan ke pembayaran.</p>
    @if($items->isEmpty())
        <div class="empty-state panel" style="margin-top:24px"><span>♧</span><h3>Keranjangmu masih kosong</h3><p>Yuk, temukan gadget yang bikin harimu lebih menyenangkan.</p><a class="button button-dark" href="{{ route('home') }}">Jelajahi produk</a></div>
    @else
        @php($subtotal = $items->sum(fn($item) => (float)$item->product->price * $item->quantity))
        <div class="cart-layout" style="margin-top:24px">
            <div class="panel">
                @foreach($items as $item)
                    <div class="cart-row">
                        <a class="cart-thumb" href="{{ route('products.show', $item->product) }}">@if($item->product->image)<img src="{{ \Illuminate\Support\Str::startsWith($item->product->image, ['http://', 'https://']) ? $item->product->image : \Illuminate\Support\Facades\Storage::url($item->product->image) }}" alt="">@endif</a>
                        <div><a class="cart-item-title" href="{{ route('products.show', $item->product) }}">{{ $item->product->name }}</a><div class="cart-item-meta">{{ $item->product->condition === 'used' ? 'Preloved' : 'Baru' }} · {{ $item->product->seller->store_name ?: $item->product->seller->name }}</div>
                            <form method="POST" action="{{ route('cart.update', $item) }}">@csrf @method('PATCH')<input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="{{ $item->product->stock }}" aria-label="Jumlah {{ $item->product->name }}"><button class="small-action">Perbarui</button></form>
                        </div>
                        <div class="cart-price">Rp {{ number_format((float)$item->product->price * $item->quantity, 0, ',', '.') }}<form method="POST" action="{{ route('cart.destroy', $item) }}">@csrf @method('DELETE')<button class="small-action text-danger" type="submit">Hapus</button></form></div>
                    </div>
                @endforeach
            </div>
            <aside class="panel summary-panel"><h3>Ringkasan belanja</h3><div class="summary-line"><span>Subtotal ({{ $items->sum('quantity') }} barang)</span><strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div><div class="summary-line"><span>Biaya layanan</span><span>Dihitung saat checkout</span></div><div class="summary-total"><span>Total sementara</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div><a class="button button-dark" href="{{ route('checkout.show') }}">Lanjut ke checkout <span>→</span></a><p class="summary-note">Pilih pembayaran online lewat Midtrans atau COD jika didukung penjual/kurir.</p></aside>
        </div>
    @endif
</section>
@endsection

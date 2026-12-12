@extends('layouts.app')
@section('title', 'Checkout')
@section('content')
<section class="container page-wrap">
    <div class="breadcrumb"><a href="{{ route('cart.index') }}">Keranjang</a><span>›</span><span>Checkout</span></div>
    <span class="eyebrow">SATU LANGKAH LAGI</span><h1 class="page-title">Alamat pengiriman.</h1><p class="page-subtitle">Pastikan alamat dan nomor teleponmu benar.</p>
    @if($errors->any())<div class="form-errors"><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    @php($subtotal = $items->sum(fn($item) => (float)$item->product->price * $item->quantity))
    <form method="POST" action="{{ route('checkout.store') }}" class="cart-layout" style="margin-top:24px">@csrf
        <div class="panel"><div class="form-grid">
            <div class="form-field full"><label for="shipping_name">Nama penerima</label><input id="shipping_name" name="shipping_name" value="{{ old('shipping_name', auth()->user()->name) }}" required></div>
            <div class="form-field full"><label for="shipping_phone">Nomor telepon</label><input id="shipping_phone" name="shipping_phone" value="{{ old('shipping_phone', auth()->user()->phone) }}" autocomplete="tel" required></div>
            <div class="form-field full"><label for="shipping_address">Alamat lengkap</label><textarea id="shipping_address" name="shipping_address" required>{{ old('shipping_address', auth()->user()->address) }}</textarea><span class="form-help">Cantumkan jalan, nomor rumah, kelurahan, kecamatan, kota, dan kode pos.</span></div>
            <div class="form-field full"><label for="notes">Catatan untuk penjual (opsional)</label><textarea id="notes" name="notes" style="min-height:60px">{{ old('notes') }}</textarea></div>
        </div></div>
        <aside class="panel summary-panel"><h3>Metode pembayaran</h3>
            <div class="payment-options" role="radiogroup" aria-label="Pilih metode pembayaran">
                @foreach($paymentMethods as $method => $label)
                    <label class="payment-option">
                        <input type="radio" name="payment_method" value="{{ $method }}" required @checked(old('payment_method', array_key_first($paymentMethods) ?? 'cod') === $method)>
                        <span>{{ $label }}</span>
                    </label>
                @endforeach
                <label class="payment-option">
                    <input type="radio" name="payment_method" value="cod" required @checked(old('payment_method', array_key_first($paymentMethods) ?? 'cod') === 'cod')>
                    <span>COD <small>Tunai saat diterima, jika didukung penjual/kurir</small></span>
                </label>
            </div>
            <h3 style="margin-top:22px">Pesanan kamu</h3>@foreach($items as $item)<div class="summary-line"><span>{{ $item->quantity }} × {{ $item->product->name }}</span><strong>Rp {{ number_format((float)$item->product->price * $item->quantity, 0, ',', '.') }}</strong></div>@endforeach
            @php($fee = round($subtotal * max(0, min(100, (float)config('services.payment.platform_fee_percent', 2.5))) / 100))
            <div class="summary-line"><span>Subtotal</span><strong>Rp {{ number_format($subtotal, 0, ',', '.') }}</strong></div><div class="summary-line"><span>Biaya layanan</span><strong>Rp {{ number_format($fee, 0, ',', '.') }}</strong></div><div class="summary-total"><span>Total pembayaran</span><span>Rp {{ number_format($subtotal + $fee, 0, ',', '.') }}</span></div><button class="button button-dark" type="submit">Buat pesanan <span>→</span></button><p class="summary-note">Pembayaran online diproses lewat Midtrans. COD hanya tersedia jika disepakati dengan penjual/kurir; admin mengonfirmasi pembayaran setelah setoran diterima.</p>
        </aside>
    </form>
</section>
@endsection

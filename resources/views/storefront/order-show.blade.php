@extends('layouts.app')
@section('title', 'Pesanan '.$order->order_number)
@section('content')
<section class="container page-wrap">
    <div class="breadcrumb"><a href="{{ route('orders.index') }}">Pesanan saya</a><span>›</span><span>{{ $order->order_number }}</span></div>
    <div class="section-heading"><div><span class="eyebrow">RINCIAN PESANAN</span><h1 class="page-title">{{ $order->order_number }}</h1><p class="page-subtitle">Dibuat {{ $order->created_at->format('d M Y, H:i') }}</p></div><span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></div>
    <div class="cart-layout">
        <div class="panel"><h3 style="margin-top:0;font:700 15px var(--display)">Barang pesanan</h3>
            @foreach($order->items as $item)<div class="cart-row"><div class="cart-thumb">@if($item->product?->image)<img src="{{ \Illuminate\Support\Str::startsWith($item->product->image, ['http://', 'https://']) ? $item->product->image : \Illuminate\Support\Facades\Storage::url($item->product->image) }}" alt="">@endif</div><div><strong class="cart-item-title">{{ $item->product_name }}</strong><div class="cart-item-meta">{{ $item->product_condition === 'used' ? 'Preloved' : 'Baru' }} · {{ $item->quantity }} unit · {{ $item->seller->store_name ?: $item->seller->name }}</div>@if($item->shipping_status === 'shipped')<div class="cart-item-meta">Dikirim · Resi {{ $item->tracking_number }}</div>@endif</div><div class="cart-price">Rp {{ number_format((float)$item->subtotal, 0, ',', '.') }}</div></div>@endforeach
            <h3 style="margin:22px 0 10px;font:700 14px var(--display)">Alamat pengiriman</h3><div style="font-size:11px"><strong>{{ $order->shipping_name }}</strong><br>{{ $order->shipping_phone }}<br>{{ $order->shipping_address }}</div>
        </div>
        <aside class="panel summary-panel"><h3>Ringkasan pembayaran</h3><div class="summary-line"><span>Subtotal produk</span><strong>Rp {{ number_format((float)$order->total_amount, 0, ',', '.') }}</strong></div><div class="summary-line"><span>Biaya layanan</span><strong>Rp {{ number_format((float)$order->admin_fee, 0, ',', '.') }}</strong></div><div class="summary-total"><span>Total</span><span>Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</span></div>
            @if($order->payment)<div class="summary-line"><span>Pembayaran</span><span>{{ $order->payment->gateway === 'cod' ? 'COD' : str($order->payment->payment_method)->replace('_', ' ')->title() }} · {{ $order->status === 'cancelled' ? 'Dibatalkan' : str($order->payment->status)->title() }}</span></div>@endif
            @if($order->payment?->gateway === 'cod' && $order->payment->status === 'pending')<p class="summary-note">Bayar tunai saat barang diterima sesuai kesepakatan dengan penjual/kurir. Pembayaran akan dikonfirmasi admin setelah setoran COD diterima.</p>@endif
            @if($order->status === 'pending_payment' && $order->payment?->status === 'pending')
                @if($order->payment->gateway === 'sandbox')<a class="button button-dark" href="{{ route('payments.sandbox', $order->payment) }}">Bayar (mode sandbox) <span>→</span></a>
                @elseif($order->payment->payment_url)<a class="button button-dark" href="{{ $order->payment->payment_url }}" target="_blank" rel="noopener noreferrer">Lanjutkan pembayaran <span>↗</span></a>@endif
                <form method="POST" action="{{ route('orders.cancel', $order) }}" style="margin-top:8px">@csrf<button class="button button-outline" type="submit" onclick="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.')">Batalkan pesanan</button></form>
            @endif
            @if($order->status === 'shipped' && $order->payment?->status === 'paid')<form method="POST" action="{{ route('orders.complete', $order) }}">@csrf<button class="button button-lime" type="submit">Pesanan sudah diterima <span>✓</span></button></form><p class="summary-note">Setelah konfirmasi, saldo internal penjual akan diperbarui.</p>
            @elseif($order->status === 'shipped' && $order->payment?->gateway === 'cod')<p class="summary-note">Menunggu admin mengonfirmasi pembayaran COD dari kurir sebelum pesanan dapat diselesaikan.</p>@endif
            @if($order->admin_notes)<p class="summary-note">Catatan admin: {{ $order->admin_notes }}</p>@endif
            <p class="summary-note">Jika ada masalah dengan pesanan, hubungi administrator sebelum mengonfirmasi penerimaan.</p>
        </aside>
    </div>
</section>
@endsection

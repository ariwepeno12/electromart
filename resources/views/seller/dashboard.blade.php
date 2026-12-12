@extends('layouts.app')
@section('title', 'Dashboard Penjual')
@section('content')
<section class="container page-wrap">
    <div class="section-heading"><div><span class="eyebrow">RUANG PENJUAL</span><h1 class="page-title">Halo, {{ auth()->user()->store_name ?: auth()->user()->name }}.</h1><p class="page-subtitle">Kelola produk, pengiriman, dan pendapatan tokomu.</p></div><div style="display:flex;gap:8px"><a class="button button-outline" href="{{ route('home') }}">Lihat toko</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-outline" type="submit">Keluar</button></form></div></div>
    <div class="stat-grid"><div class="stat-card"><span>Produk aktif</span><strong>{{ auth()->user()->products()->where('is_active', true)->count() }}</strong></div><div class="stat-card"><span>Total produk</span><strong>{{ auth()->user()->products()->count() }}</strong></div><div class="stat-card"><span>Saldo tersedia</span><strong style="font-size:15px">Rp {{ number_format((float)$balance, 0, ',', '.') }}</strong></div><div class="stat-card"><span>Pesanan terakhir</span><strong>{{ $orders->count() }}</strong></div></div>
    <div class="seller-layout">
        <nav class="side-nav"><a class="active" href="{{ route('seller.dashboard') }}">▦ &nbsp; Produk saya</a><a href="#pesanan">▤ &nbsp; Pesanan masuk</a><a href="{{ route('home') }}">⌂ &nbsp; Kunjungi marketplace</a></nav>
        <div class="seller-main">
            <div class="section-heading"><div><h2 style="margin:0;font:700 17px var(--display)">Produk saya</h2><p class="page-subtitle" style="margin-top:5px">Atur informasi dan stok produk yang kamu jual.</p></div><a class="button button-dark" href="{{ route('seller.products.create') }}">+ Tambah produk</a></div>
            <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Produk</th><th>Kondisi</th><th>Harga</th><th>Stok</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
                @forelse($products as $product)<tr><td><strong>{{ $product->name }}</strong><br><span style="color:#89938c">{{ $product->category->name }}</span></td><td>{{ $product->condition === 'used' ? 'Preloved' : 'Baru' }}</td><td>Rp {{ number_format((float)$product->price, 0, ',', '.') }}</td><td>{{ $product->stock }}</td><td><span class="status-pill">{{ $product->is_active ? 'Aktif' : 'Nonaktif' }}</span></td><td><div class="inline-form"><a class="small-action" href="{{ route('seller.products.edit', $product) }}">Ubah</a>@if($product->is_active)<form method="POST" action="{{ route('seller.products.destroy', $product) }}">@csrf @method('DELETE')<button class="small-action text-danger" type="submit" onclick="return confirm('Nonaktifkan produk ini?')">Nonaktifkan</button></form>@endif</div></td></tr>
                @empty<tr><td colspan="6" style="text-align:center;padding:25px;color:#89938c">Belum ada produk. Tambahkan produk pertamamu.</td></tr>@endforelse
            </tbody></table></div><div class="pagination-wrap">{{ $products->links() }}</div>
            <div id="pesanan" style="margin-top:35px"><div class="section-heading"><div><h2 style="margin:0;font:700 17px var(--display)">Pesanan masuk</h2><p class="page-subtitle" style="margin-top:5px">Kirim pesanan setelah pembayaran diverifikasi admin.</p></div><a class="arrow-link" href="{{ route('orders.index') }}">Pesanan pembeli ↗</a></div>
                <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Pesanan</th><th>Pembeli</th><th>Status</th><th>Barang toko</th><th>Pengiriman</th></tr></thead><tbody>
                    @forelse($orders as $order)@php($sellerItems = $order->items->where('seller_id', auth()->id()))<tr><td><a href="{{ route('orders.show', $order) }}"><strong>{{ $order->order_number }}</strong></a></td><td>{{ $order->buyer->name }}</td><td><span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td><td>{{ $sellerItems->count() }} item</td><td>
                        @if(in_array($order->status, ['verified_by_admin', 'processing'], true) && $sellerItems->contains('shipping_status', 'pending'))
                            <form class="inline-form" method="POST" action="{{ route('seller.orders.ship', $order) }}">@csrf<input name="tracking_number" placeholder="Nomor resi" required maxlength="100"><button class="button button-dark" type="submit">Tandai dikirim</button></form>
                        @elseif($sellerItems->every(fn($item) => $item->shipping_status === 'shipped'))
                            <span>{{ $sellerItems->first()?->tracking_number ?: 'Sudah dikirim' }}</span>
                        @else <span style="color:#89938c">Menunggu verifikasi admin</span>@endif
                    </td></tr>@empty<tr><td colspan="5" style="text-align:center;padding:25px;color:#89938c">Belum ada pesanan masuk.</td></tr>@endforelse
                </tbody></table></div>
            </div>
        </div>
    </div>
</section>
@endsection

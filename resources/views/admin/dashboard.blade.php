@extends('layouts.app')
@section('title', 'Admin')
@section('content')
<section class="container page-wrap">
    <div class="section-heading"><div><span class="eyebrow">PUSAT KENDALI ELECTROMART</span><h1 class="page-title">Dashboard admin.</h1><p class="page-subtitle">Pantau transaksi dan jaga marketplace tetap aman.</p></div><div style="display:flex;gap:8px"><a class="button button-outline" href="{{ route('home') }}">Lihat toko</a><form method="POST" action="{{ route('logout') }}">@csrf<button class="button button-outline" type="submit">Keluar</button></form></div></div>
    <nav class="side-nav" style="flex-direction:row;margin:17px 0"><a class="active" href="{{ route('admin.dashboard') }}">Ringkasan</a><a href="{{ route('admin.orders.index') }}">Transaksi</a><a href="{{ route('admin.categories.index') }}">Kategori</a><a href="{{ route('admin.users.index') }}">Pengguna</a></nav>
    <div class="stat-grid"><div class="stat-card"><span>Perlu verifikasi pembayaran</span><strong>{{ $pendingPayments }}</strong></div><div class="stat-card"><span>Total transaksi</span><strong>{{ $totalOrders }}</strong></div><div class="stat-card"><span>Pengguna terdaftar</span><strong>{{ $totalUsers }}</strong></div><div class="stat-card"><span>Produk aktif</span><strong>{{ $totalProducts }}</strong></div></div>
    <div class="panel" style="margin:15px 0 22px"><div class="summary-line"><span>Pendapatan biaya layanan dari pesanan selesai</span><strong>Rp {{ number_format((float)$revenue, 0, ',', '.') }}</strong></div><div class="form-help">Saldo penjual dicatat setelah pesanan selesai; transfer ke rekening penjual memerlukan proses payout terpisah.</div></div>
    <div class="section-heading"><div><h2 style="margin:0;font:700 17px var(--display)">Transaksi terbaru</h2></div><a class="arrow-link" href="{{ route('admin.orders.index') }}">Kelola semua transaksi →</a></div>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Nomor</th><th>Pembeli</th><th>Tanggal</th><th>Total</th><th>Pembayaran</th><th>Status</th><th></th></tr></thead><tbody>
    @forelse($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong></td><td>{{ $order->buyer->name }}</td><td>{{ $order->created_at->format('d M Y') }}</td><td>Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</td><td><span class="status-pill">{{ str($order->payment?->status ?? '—')->title() }}</span></td><td><span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td><td><a class="small-action" href="{{ route('admin.orders.index') }}">Kelola</a></td></tr>@empty<tr><td colspan="7">Belum ada transaksi.</td></tr>@endforelse
    </tbody></table></div>
</section>
@endsection

@extends('layouts.app')
@section('title', 'Pesanan Saya')
@section('content')
<section class="container page-wrap">
    <span class="eyebrow">PERJALANAN BELANJAMU</span><h1 class="page-title">Pesanan saya.</h1><p class="page-subtitle">Pantau pembayaran, pengiriman, dan status pesananmu.</p>
    @if($orders->isEmpty())<div class="empty-state panel" style="margin-top:24px"><span>▤</span><h3>Belum ada pesanan</h3><p>Produk favoritmu menunggu untuk ditemukan.</p><a class="button button-dark" href="{{ route('home') }}">Jelajahi produk</a></div>
    @else
        <div class="data-table-wrap" style="margin-top:22px"><table class="data-table"><thead><tr><th>Nomor pesanan</th><th>Tanggal</th><th>Total</th><th>Status</th><th>Pembayaran</th><th></th></tr></thead><tbody>
        @foreach($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong></td><td>{{ $order->created_at->format('d M Y') }}</td><td>Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</td><td><span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td><td>{{ $order->payment?->status ? str($order->payment->status)->title() : '—' }}</td><td><a class="small-action" href="{{ route('orders.show', $order) }}">Detail →</a></td></tr>@endforeach
        </tbody></table></div><div class="pagination-wrap">{{ $orders->links() }}</div>
    @endif
</section>
@endsection

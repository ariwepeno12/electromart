@extends('layouts.app')
@section('title', 'Kelola Transaksi')
@section('content')
<section class="container page-wrap">
    <span class="eyebrow">MODERASI MARKETPLACE</span><h1 class="page-title">Kelola transaksi.</h1><p class="page-subtitle">Verifikasi pembayaran online atau setujui pesanan COD sebelum barang dikirim.</p>
    <nav class="side-nav" style="flex-direction:row;margin:17px 0"><a href="{{ route('admin.dashboard') }}">Ringkasan</a><a class="active" href="{{ route('admin.orders.index') }}">Transaksi</a><a href="{{ route('admin.categories.index') }}">Kategori</a><a href="{{ route('admin.users.index') }}">Pengguna</a></nav>
    <div class="data-table-wrap"><table class="data-table"><thead><tr><th>Nomor / tanggal</th><th>Pembeli</th><th>Jumlah</th><th>Pembayaran</th><th>Status pesanan</th><th>Aksi admin</th></tr></thead><tbody>
    @forelse($orders as $order)<tr><td><strong>{{ $order->order_number }}</strong><br><span style="color:#89938c">{{ $order->created_at->format('d M Y') }}</span><br><a class="small-action" href="{{ route('orders.show', $order) }}">Detail →</a></td><td>{{ $order->buyer->name }}<br><span style="color:#89938c">{{ $order->buyer->email }}</span></td><td>Rp {{ number_format((float)$order->grand_total, 0, ',', '.') }}</td><td>{{ $order->status === 'cancelled' ? 'Dibatalkan' : str($order->payment?->status ?? '—')->title() }}<br><span style="color:#89938c">{{ $order->payment?->gateway === 'cod' ? 'COD' : $order->payment?->payment_method }}</span></td><td><span class="status-pill status-{{ $order->status }}">{{ str($order->status)->replace('_', ' ')->title() }}</span></td><td>
        @if($order->status === 'paid')<form class="inline-form" method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf<input type="hidden" name="action" value="verify"><input name="admin_notes" placeholder="Catatan opsional"><button class="button button-dark" type="submit">Verifikasi pembayaran</button></form>
        @elseif($order->status === 'pending_payment' && $order->payment?->gateway === 'cod')<form class="inline-form" method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf<input type="hidden" name="action" value="verify"><input name="admin_notes" placeholder="Catatan opsional"><button class="button button-dark" type="submit">Setujui pesanan COD</button></form>
        @elseif($order->status === 'verified_by_admin')<form class="inline-form" method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf<input type="hidden" name="action" value="process"><button class="button button-dark" type="submit">Siap dikirim</button></form>
        @elseif($order->status === 'shipped' && $order->payment?->gateway === 'cod' && $order->payment?->status === 'pending')<form class="inline-form" method="POST" action="{{ route('admin.orders.update', $order) }}">@csrf<input type="hidden" name="action" value="confirm_cod"><input name="admin_notes" placeholder="Bukti/setoran COD"><button class="button button-dark" type="submit">Konfirmasi COD diterima</button></form>
        @elseif($order->status === 'pending_payment')<span style="color:#89938c">Menunggu pembayaran</span>
        @elseif(in_array($order->status, ['completed','cancelled','refunded'], true))<span>—</span>
        @else<span>Penjual menangani</span>@endif
        @if(!in_array($order->status, ['shipped','completed','cancelled','refunded'], true) && $order->payment?->status !== 'paid')
            <form method="POST" action="{{ route('admin.orders.update', $order) }}" style="margin-top:5px">@csrf<input type="hidden" name="action" value="cancel"><button class="small-action text-danger" type="submit" onclick="return confirm('Batalkan pesanan dan kembalikan stok?')">Batalkan</button></form>
        @endif
    </td></tr>@empty<tr><td colspan="6" style="text-align:center;padding:25px;color:#89938c">Belum ada transaksi.</td></tr>@endforelse
    </tbody></table></div><div class="pagination-wrap">{{ $orders->links() }}</div>
</section>
@endsection

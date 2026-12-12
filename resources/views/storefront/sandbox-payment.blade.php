@extends('layouts.app')
@section('title', 'Pembayaran Sandbox')
@section('content')
<section class="auth-shell"><div class="auth-card">
    <span class="eyebrow">SIMULASI PAYMENT GATEWAY</span><h1>Pembayaran demo.</h1><p>Ini hanya lingkungan sandbox lokal—tidak ada uang sungguhan yang ditagihkan.</p>
    <div class="panel" style="padding:14px;background:#f8faf6"><div class="summary-line"><span>Nomor pesanan</span><strong>{{ $payment->order->order_number }}</strong></div><div class="summary-line"><span>Referensi</span><strong>{{ $payment->payment_reference }}</strong></div><div class="summary-total"><span>Total simulasi</span><span>Rp {{ number_format((float)$payment->amount, 0, ',', '.') }}</span></div></div>
    @if($payment->status === 'pending')
        <form method="POST" action="{{ route('payments.sandbox.confirm', $payment) }}" style="margin-top:17px">@csrf<button class="button button-dark" style="width:100%" type="submit">Simulasikan pembayaran berhasil <span>✓</span></button></form>
    @else
        <p class="flash" style="margin-top:15px">Status pembayaran: {{ str($payment->status)->title() }}</p><a class="button button-dark" style="width:100%" href="{{ route('orders.show', $payment->order) }}">Kembali ke pesanan</a>
    @endif
    <p class="auth-switch">Mode sandbox digunakan untuk pengembangan. Sambungkan Midtrans dari file .env sebelum produksi.</p>
</div></section>
@endsection

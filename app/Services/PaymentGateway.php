<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class PaymentGateway
{
    public function create(Order $order, string $method = 'bank_transfer'): Payment
    {
        $driver = config('services.payment.driver', 'sandbox');
        abort_unless(in_array($driver, ['sandbox', 'midtrans'], true), 503, 'Payment gateway tidak dikenali.');
        $isCod = $method === 'cod';
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_reference' => 'EM-'.Str::upper(Str::random(12)),
            'gateway' => $isCod ? 'cod' : $driver,
            'payment_method' => $method,
            'amount' => $order->grand_total,
            'status' => 'pending',
            'expired_at' => $isCod ? null : now()->addDay(),
        ]);

        if ($isCod) {
            return $payment;
        }

        if ($driver === 'sandbox') {
            $payment->update(['payment_url' => route('payments.sandbox', $payment)]);

            return $payment;
        }

        $serverKey = config('services.midtrans.server_key');
        abort_if(blank($serverKey), 503, 'Kunci server Midtrans belum dikonfigurasi.');

        $baseUrl = config('services.midtrans.is_production')
            ? 'https://app.midtrans.com'
            : 'https://app.sandbox.midtrans.com';

        $itemDetails = $order->items->map(fn ($item) => [
            'id' => (string) $item->product_id,
            'price' => (int) round((float) $item->price),
            'quantity' => $item->quantity,
            'name' => mb_substr($item->product_name, 0, 50),
        ])->values()->all();
        if ((float) $order->admin_fee > 0) {
            $itemDetails[] = [
                'id' => 'platform-fee',
                'price' => (int) round((float) $order->admin_fee),
                'quantity' => 1,
                'name' => 'Biaya layanan',
            ];
        }

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($baseUrl.'/snap/v1/transactions', [
                'transaction_details' => [
                    'order_id' => $payment->payment_reference,
                    'gross_amount' => (int) round((float) $order->grand_total),
                ],
                'customer_details' => [
                    'first_name' => $order->shipping_name,
                    'email' => $order->buyer->email,
                    'phone' => $order->shipping_phone,
                ],
                'item_details' => $itemDetails,
                'enabled_payments' => [$method],
                'callbacks' => ['finish' => route('orders.index')],
            ]);

        if (! $response->successful() || ! $response->json('token')) {
            report(new RuntimeException('Midtrans gagal membuat transaksi: HTTP '.$response->status()));
            abort(502, 'Payment Gateway tidak dapat membuat transaksi. Silakan coba kembali.');
        }

        $payment->update([
            'snap_token' => $response->json('token'),
            'payment_url' => $response->json('redirect_url'),
        ]);

        return $payment;
    }

    public function cancel(Payment $payment): void
    {
        if (in_array($payment->gateway, ['sandbox', 'cod'], true)) {
            return;
        }

        abort_unless($payment->gateway === 'midtrans', 503, 'Payment gateway tidak dikenali.');
        $serverKey = config('services.midtrans.server_key');
        abort_if(blank($serverKey), 503, 'Kunci server Midtrans belum dikonfigurasi.');
        $baseUrl = config('services.midtrans.is_production')
            ? 'https://api.midtrans.com'
            : 'https://api.sandbox.midtrans.com';

        $response = Http::withBasicAuth($serverKey, '')
            ->acceptJson()
            ->delete($baseUrl.'/v2/'.rawurlencode($payment->payment_reference).'/cancel');

        if (! $response->successful()) {
            report(new RuntimeException('Midtrans gagal membatalkan transaksi: HTTP '.$response->status()));
            abort(502, 'Payment Gateway belum dapat membatalkan transaksi ini.');
        }
    }
}

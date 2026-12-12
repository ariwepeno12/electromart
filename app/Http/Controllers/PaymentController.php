<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function sandbox(Request $request, Payment $payment): View
    {
        abort_unless(config('services.payment.driver') === 'sandbox', 404);
        abort_unless($payment->gateway === 'sandbox', 404);
        abort_unless($payment->order->buyer_id === $request->user()->id, 404);

        return view('storefront.sandbox-payment', compact('payment'));
    }

    public function confirmSandbox(Request $request, Payment $payment): RedirectResponse
    {
        abort_unless(config('services.payment.driver') === 'sandbox', 404);
        abort_unless($payment->gateway === 'sandbox', 404);
        abort_unless($payment->order->buyer_id === $request->user()->id, 404);

        DB::transaction(function () use ($payment) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                return;
            }
            $locked->update(['status' => 'paid', 'paid_at' => now()]);
            $locked->order()->update(['status' => 'paid']);
        });

        return redirect()->route('orders.show', $payment->order)->with('success', 'Pembayaran sandbox berhasil. Dana ditahan hingga pesanan diterima.');
    }

    public function webhook(Request $request): JsonResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'string'],
            'status_code' => ['required', 'string'],
            'gross_amount' => ['required', 'string'],
            'signature_key' => ['required', 'string'],
            'transaction_status' => ['required', 'string'],
            'fraud_status' => ['nullable', 'string'],
            'payment_type' => ['nullable', 'string'],
            'va_numbers' => ['nullable', 'array'],
        ]);

        $serverKey = config('services.midtrans.server_key');
        abort_if(blank($serverKey), 503, 'Kunci server Midtrans belum dikonfigurasi.');
        $expected = hash('sha512', $data['order_id'].$data['status_code'].$data['gross_amount'].$serverKey);
        abort_unless(hash_equals($expected, $data['signature_key']), 403, 'Tanda tangan notifikasi tidak valid.');

        $payment = Payment::where('payment_reference', $data['order_id'])->firstOrFail();
        abort_unless($payment->gateway === 'midtrans', 404);
        if (abs((float) $data['gross_amount'] - (float) $payment->amount) > 0.01) {
            abort(422, 'Nominal pembayaran tidak sesuai.');
        }

        DB::transaction(function () use ($payment, $data) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $order = $locked->order()->lockForUpdate()->firstOrFail();

            $paymentSucceeded = $data['transaction_status'] === 'settlement'
                || ($data['transaction_status'] === 'capture' && ($data['fraud_status'] ?? null) === 'accept');

            if ($paymentSucceeded && $locked->status === 'pending') {
                $locked->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => $data['payment_type'] ?? null,
                    'va_number' => data_get($data, 'va_numbers.0.va_number'),
                    'payload' => $data,
                ]);
                if ($order->status === 'pending_payment') {
                    $order->update(['status' => 'paid']);
                }
            } elseif (! $paymentSucceeded
                && in_array($data['transaction_status'], ['deny', 'cancel', 'expire'], true)
                && $locked->status === 'pending') {
                $locked->update(['status' => $data['transaction_status'] === 'expire' ? 'expired' : 'failed', 'payload' => $data]);
                if ($order->status === 'pending_payment') {
                    $order->update(['status' => 'cancelled']);
                    foreach ($order->items as $item) {
                        $item->product()->increment('stock', $item->quantity);
                    }
                }
            }
        });

        return response()->json(['status' => 'ok']);
    }
}

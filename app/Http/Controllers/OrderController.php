<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use App\Services\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $orders = Order::with('payment')->where('buyer_id', $request->user()->id)->latest()->paginate(12);

        return view('storefront.orders', compact('orders'));
    }

    public function show(Request $request, Order $order): View
    {
        abort_unless($order->buyer_id === $request->user()->id || $request->user()->isAdmin(), 404);
        $order->load(['items.seller', 'payment', 'buyer']);

        return view('storefront.order-show', compact('order'));
    }

    public function complete(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);

        DB::transaction(function () use ($order) {
            $locked = Order::with(['items', 'payment'])->whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'shipped', 422, 'Pesanan belum dapat diselesaikan.');
            abort_unless($locked->payment?->status === 'paid', 422, 'Pembayaran pesanan belum dikonfirmasi.');
            abort_if($locked->escrow_released_at, 422, 'Dana pesanan ini sudah dicairkan.');

            $feePercent = (float) config('services.payment.platform_fee_percent', 2.5);
            $total = (float) $locked->total_amount;
            foreach ($locked->items as $item) {
                $share = $total > 0 ? (float) $item->subtotal / $total : 0;
                $sellerPayout = (float) $item->subtotal - round((float) $locked->admin_fee * $share, 2);
                $item->seller()->increment('balance', max(0, $sellerPayout));
            }

            $locked->update(['status' => 'completed', 'escrow_released_at' => now()]);
        });

        return back()->with('success', 'Pesanan selesai. Dana escrow telah diteruskan ke penjual.');
    }

    public function cancel(Request $request, Order $order, PaymentGateway $gateway): RedirectResponse
    {
        abort_unless($order->buyer_id === $request->user()->id, 404);

        DB::transaction(function () use ($order, $gateway) {
            $payment = Payment::where('order_id', $order->id)->lockForUpdate()->firstOrFail();
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();

            abort_unless(
                $locked->status === 'pending_payment' && $payment->status === 'pending',
                422,
                'Pesanan hanya dapat dibatalkan sebelum pembayaran berhasil atau diproses.'
            );

            $gateway->cancel($payment);

            $payment->update(['status' => 'failed']);
            foreach ($locked->items()->with('product')->get() as $item) {
                $item->product?->increment('stock', $item->quantity);
            }
            $locked->update(['status' => 'cancelled']);
        });

        return redirect()->route('orders.show', $order)->with('success', 'Pesanan berhasil dibatalkan.');
    }
}

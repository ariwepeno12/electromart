<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Services\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Throwable;

class CheckoutController extends Controller
{
    private const ONLINE_PAYMENT_METHODS = [
        'bank_transfer' => 'Transfer Bank / Virtual Account',
        'qris' => 'QRIS',
        'gopay' => 'GoPay',
        'shopeepay' => 'ShopeePay',
        'credit_card' => 'Kartu kredit/debit',
    ];

    public function show(Request $request): View|RedirectResponse
    {
        $items = $request->user()->cartItems()->with('product')->get();
        if ($items->isEmpty()) {
            return redirect()->route('cart.index')->with('error', 'Keranjang Anda masih kosong.');
        }

        $paymentMethods = $this->availablePaymentMethods();

        return view('storefront.checkout', compact('items', 'paymentMethods'));
    }

    public function store(Request $request, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'shipping_name' => ['required', 'string', 'max:120'],
            'shipping_phone' => ['required', 'string', 'max:30'],
            'shipping_address' => ['required', 'string', 'max:1500'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(array_merge(array_keys($this->availablePaymentMethods()), ['cod']))],
        ]);

        $order = DB::transaction(function () use ($request, $data) {
            $cartItems = $request->user()->cartItems()->with('product')->get();
            if ($cartItems->isEmpty()) {
                abort(422, 'Keranjang Anda masih kosong.');
            }

            $lines = [];
            $total = 0;
            foreach ($cartItems as $cartItem) {
                $product = $cartItem->product()->lockForUpdate()->first();
                abort_if(! $product || ! $product->is_active, 422, 'Salah satu produk sudah tidak tersedia.');
                abort_if($product->seller_id === $request->user()->id, 422, 'Anda tidak dapat membeli produk sendiri.');
                abort_if($cartItem->quantity > $product->stock, 422, 'Stok salah satu produk tidak mencukupi.');

                $subtotal = (float) $product->price * $cartItem->quantity;
                $total += $subtotal;
                $lines[] = [$cartItem, $product, $subtotal];
            }

            $feePercent = max(0, min(100, (float) config('services.payment.platform_fee_percent', 2.5)));
            $fee = round($total * $feePercent / 100);
            $order = Order::create([
                'order_number' => 'EM-'.now()->format('ymd').'-'.Str::upper(Str::random(6)),
                'buyer_id' => $request->user()->id,
                'total_amount' => $total,
                'admin_fee' => $fee,
                'grand_total' => round($total + $fee),
                'status' => 'pending_payment',
                'shipping_name' => $data['shipping_name'],
                'shipping_phone' => $data['shipping_phone'],
                'shipping_address' => $data['shipping_address'],
                'notes' => $data['notes'] ?? null,
            ]);

            foreach ($lines as [$cartItem, $product, $subtotal]) {
                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'seller_id' => $product->seller_id,
                    'product_name' => $product->name,
                    'product_condition' => $product->condition,
                    'price' => $product->price,
                    'quantity' => $cartItem->quantity,
                    'subtotal' => $subtotal,
                ]);
                $product->decrement('stock', $cartItem->quantity);
                $cartItem->delete();
            }

            return $order;
        });

        try {
            $gateway->create($order->load(['buyer', 'items']), $data['payment_method']);
        } catch (Throwable $exception) {
            DB::transaction(function () use ($order) {
                $locked = Order::with(['payment', 'items.product'])->whereKey($order->id)->lockForUpdate()->firstOrFail();
                if ($locked->status !== 'pending_payment') {
                    return;
                }

                if ($locked->payment?->status === 'pending') {
                    $locked->payment->update(['status' => 'failed']);
                }
                foreach ($locked->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
                $locked->update(['status' => 'cancelled']);
            });

            throw $exception;
        }

        $message = $data['payment_method'] === 'cod'
            ? 'Pesanan COD dibuat. Bayar tunai kepada kurir saat pesanan diterima.'
            : 'Pesanan dibuat. Lanjutkan pembayaran Anda.';

        return redirect()->route('orders.show', $order)->with('success', $message);
    }

    private function availablePaymentMethods(): array
    {
        $enabled = config('services.midtrans.enabled_payments', []);

        return array_intersect_key(self::ONLINE_PAYMENT_METHODS, array_fill_keys($enabled, true));
    }
}

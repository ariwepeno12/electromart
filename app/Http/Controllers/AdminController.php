<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentGateway;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        return view('admin.dashboard', [
            'orders' => Order::with(['buyer', 'payment'])->latest()->limit(10)->get(),
            'pendingPayments' => Order::where('status', 'paid')->count(),
            'totalOrders' => Order::count(),
            'totalUsers' => User::count(),
            'totalProducts' => Product::where('is_active', true)->count(),
            'revenue' => Order::where('status', 'completed')->sum('admin_fee'),
        ]);
    }

    public function orders(): View
    {
        return view('admin.orders', [
            'orders' => Order::with(['buyer', 'payment', 'items.seller'])->latest()->paginate(20),
        ]);
    }

    public function updateOrder(Request $request, Order $order, PaymentGateway $gateway): RedirectResponse
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['verify', 'process', 'confirm_cod', 'cancel'])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        if ($data['action'] === 'cancel') {
            $order->load('payment');
            abort_if(! $order->payment || $order->payment->status !== 'pending', 422, 'Hanya pembayaran yang masih menunggu yang dapat dibatalkan.');
            $gateway->cancel($order->payment);
        }

        DB::transaction(function () use ($request, $order, $data) {
            $locked = Order::with(['payment', 'items.product'])->whereKey($order->id)->lockForUpdate()->firstOrFail();
            if ($data['action'] === 'verify') {
                $isPendingCod = $locked->payment?->gateway === 'cod'
                    && $locked->status === 'pending_payment'
                    && $locked->payment?->status === 'pending';
                $isPaidOnline = $locked->payment?->gateway !== 'cod'
                    && $locked->status === 'paid'
                    && $locked->payment?->status === 'paid';
                abort_unless($isPendingCod || $isPaidOnline, 422, 'Pesanan ini belum dapat diverifikasi.');
                $locked->update([
                    'status' => 'verified_by_admin',
                    'verified_by' => $request->user()->id,
                    'verified_at' => now(),
                    'admin_notes' => $data['admin_notes'] ?? null,
                ]);
            } elseif ($data['action'] === 'process') {
                abort_unless($locked->status === 'verified_by_admin', 422, 'Verifikasi pembayaran terlebih dahulu.');
                $locked->update(['status' => 'processing', 'admin_notes' => $data['admin_notes'] ?? $locked->admin_notes]);
            } elseif ($data['action'] === 'confirm_cod') {
                abort_unless(
                    $locked->status === 'shipped'
                    && $locked->payment?->gateway === 'cod'
                    && $locked->payment?->status === 'pending',
                    422,
                    'Konfirmasi COD hanya dapat dilakukan setelah pesanan dikirim dan pembayaran diterima.'
                );
                $locked->payment->update([
                    'status' => 'paid',
                    'paid_at' => now(),
                    'payment_method' => 'cod',
                ]);
                if (! empty($data['admin_notes'])) {
                    $locked->update(['admin_notes' => $data['admin_notes']]);
                }
            } else {
                abort_if(in_array($locked->status, ['shipped', 'completed', 'cancelled'], true), 422, 'Pesanan ini tidak dapat dibatalkan.');
                abort_if($locked->payment?->status !== 'pending', 422, 'Hanya pembayaran yang masih menunggu yang dapat dibatalkan.');
                $locked->payment->update(['status' => 'failed']);
                foreach ($locked->items as $item) {
                    $item->product?->increment('stock', $item->quantity);
                }
                $locked->update(['status' => 'cancelled', 'admin_notes' => $data['admin_notes'] ?? null]);
            }
        });

        return back()->with('success', 'Status pesanan berhasil diperbarui.');
    }

    public function categories(): View
    {
        return view('admin.categories', ['categories' => Category::withCount('products')->orderBy('name')->get()]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:categories,name'],
            'icon' => ['nullable', 'string', 'max:20'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);
        $data['slug'] = Str::slug($data['name']);
        Category::create($data);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function users(): View
    {
        return view('admin.users', ['users' => User::withCount('products')->latest()->paginate(20)]);
    }
}

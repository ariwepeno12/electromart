<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SellerController extends Controller
{
    public function dashboard(Request $request): View
    {
        $products = $request->user()->products()->with('category')->latest()->paginate(12);
        $orders = Order::whereHas('items', fn ($query) => $query->where('seller_id', $request->user()->id))
            ->with(['items', 'buyer', 'payment'])
            ->latest()
            ->limit(8)
            ->get();

        return view('seller.dashboard', [
            'products' => $products,
            'orders' => $orders,
            'balance' => $request->user()->balance,
        ]);
    }

    public function create(): View
    {
        return view('seller.product-form', ['product' => new Product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['seller_id'] = $request->user()->id;
        $data['slug'] = Str::slug($data['name']).'-'.Str::lower(Str::random(6));
        $data['image'] = $request->file('image')?->store('products', 'public');
        unset($data['image_upload']);
        Product::create($data);

        return redirect()->route('seller.dashboard')->with('success', 'Produk berhasil dipublikasikan.');
    }

    public function edit(Request $request, Product $product): View
    {
        abort_unless($product->seller_id === $request->user()->id, 404);

        return view('seller.product-form', ['product' => $product, 'categories' => Category::orderBy('name')->get()]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->seller_id === $request->user()->id, 404);
        $data = $this->validated($request);
        if ($request->hasFile('image')) {
            $data['image'] = $request->file('image')->store('products', 'public');
        } else {
            unset($data['image']);
        }
        unset($data['image_upload']);
        $data['slug'] = Str::slug($data['name']).'-'.$product->id;
        $product->update($data);

        return redirect()->route('seller.dashboard')->with('success', 'Produk berhasil diperbarui.');
    }

    public function destroy(Request $request, Product $product): RedirectResponse
    {
        abort_unless($product->seller_id === $request->user()->id, 404);
        $product->update(['is_active' => false, 'stock' => 0]);

        return back()->with('success', 'Produk telah dinonaktifkan.');
    }

    public function ship(Request $request, Order $order): RedirectResponse
    {
        abort_unless($order->items()->where('seller_id', $request->user()->id)->exists(), 404);
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:100'],
        ]);
        abort_unless(in_array($order->status, ['verified_by_admin', 'processing'], true), 422, 'Admin harus memverifikasi pembayaran sebelum pesanan dikirim.');
        DB::transaction(function () use ($request, $order, $data) {
            $locked = Order::whereKey($order->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($locked->status, ['verified_by_admin', 'processing'], true), 422, 'Pesanan ini tidak dapat dikirim.');
            $locked->items()
                ->where('seller_id', $request->user()->id)
                ->where('shipping_status', 'pending')
                ->update([
                    'shipping_status' => 'shipped',
                    'tracking_number' => $data['tracking_number'],
                    'shipped_at' => now(),
                ]);

            if ($locked->items()->where('shipping_status', 'pending')->doesntExist()) {
                $locked->update(['status' => 'shipped']);
            } elseif ($locked->status === 'verified_by_admin') {
                $locked->update(['status' => 'processing']);
            }
        });

        return back()->with('success', 'Nomor resi berhasil disimpan.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:180'],
            'category_id' => ['required', 'exists:categories,id'],
            'brand' => ['nullable', 'string', 'max:100'],
            'condition' => ['required', Rule::in(['new', 'used'])],
            'condition_grade' => ['nullable', 'string', 'max:60'],
            'condition_notes' => ['nullable', 'string', 'max:1500'],
            'warranty_info' => ['nullable', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:1000', 'max:999999999'],
            'stock' => ['required', 'integer', 'min:1', 'max:10000'],
            'image' => ['nullable', 'image', 'max:4096'],
            'specs' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['specs'] = collect(preg_split('/\r\n|\r|\n/', $request->input('specs', '')))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();

        return $data;
    }
}

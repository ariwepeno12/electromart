<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StorefrontController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['seller', 'category'])
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = trim($request->string('q')->toString());
                $query->where(function ($search) use ($term) {
                    $search->where('name', 'like', "%{$term}%")
                        ->orWhere('brand', 'like', "%{$term}%")
                        ->orWhere('description', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('category'), fn ($query) => $query->whereHas(
                'category',
                fn ($category) => $category->where('slug', $request->string('category')->toString())
            ))
            ->when(in_array($request->query('condition'), ['new', 'used'], true),
                fn ($query) => $query->where('condition', $request->query('condition')))
            ->when($request->query('sort') === 'price_asc', fn ($query) => $query->orderBy('price'))
            ->when($request->query('sort') === 'price_desc', fn ($query) => $query->orderByDesc('price'))
            ->when(! in_array($request->query('sort'), ['price_asc', 'price_desc'], true),
                fn ($query) => $query->latest())
            ->paginate(12)
            ->withQueryString();

        return view('storefront.index', [
            'products' => $products,
            'categories' => Category::withCount('products')->orderBy('name')->get(),
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active, 404);

        $product->load(['seller', 'category']);
        $related = Product::where('category_id', $product->category_id)
            ->where('id', '!=', $product->id)
            ->where('is_active', true)
            ->where('stock', '>', 0)
            ->with(['seller', 'category'])
            ->limit(4)
            ->get();

        return view('storefront.show', compact('product', 'related'));
    }
}

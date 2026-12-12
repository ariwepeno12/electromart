<article class="product-card">
    <a class="product-image" href="{{ route('products.show', $product) }}">
        @if($product->image)
            <img src="{{ \Illuminate\Support\Str::startsWith($product->image, ['http://', 'https://']) ? $product->image : \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->name }}" loading="lazy">
        @else
            <span class="product-placeholder">{{ $product->category->icon ?? '✳' }}</span>
        @endif
        <span class="condition-badge {{ $product->condition === 'used' ? 'used' : 'new' }}">{{ $product->condition === 'used' ? 'PRELOVED' : 'BARU' }}</span>
        @if($product->stock <= 2)<span class="stock-badge">Sisa {{ $product->stock }}</span>@endif
    </a>
    <div class="product-info">
        <div class="product-brand">{{ $product->brand ?: $product->category->name }}</div>
        <a class="product-name" href="{{ route('products.show', $product) }}">{{ $product->name }}</a>
        <div class="product-meta"><span>{{ $product->condition_grade ?: ($product->condition === 'used' ? 'Kondisi terkurasi' : 'Kondisi baru') }}</span><span>·</span><span>{{ $product->category->name }}</span></div>
        <div class="product-card-bottom"><strong>Rp {{ number_format((float) $product->price, 0, ',', '.') }}</strong><span>oleh {{ $product->seller->store_name ?: $product->seller->name }}</span></div>
    </div>
</article>

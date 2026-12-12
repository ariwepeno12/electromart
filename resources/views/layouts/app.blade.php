<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Toko Elektronik Pilihan') · ElectroMart</title>
    <meta name="description" content="Belanja dan jual elektronik baru maupun bekas terkurasi dengan aman di ElectroMart.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body>
    <div class="announcement"><span>✦</span> Teknologi pilihan, transaksi lebih tenang <span class="announcement-sep">·</span> Pilihan pembayaran online dan COD</div>
    <header class="site-header">
        <div class="container nav-row">
            <a class="brand" href="{{ route('home') }}"><span class="brand-mark">e</span><span>electro<span class="brand-light">mart</span><small>TECH, RELOVED.</small></span></a>
            <form class="search-bar" action="{{ route('home') }}" method="GET" role="search">
                <span class="search-icon">⌕</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari laptop, router, smartphone..." aria-label="Cari produk">
                <button type="submit">Cari</button>
            </form>
            <nav class="nav-actions" aria-label="Navigasi utama">
                <a class="nav-link" href="{{ route('orders.index') }}" @guest title="Masuk untuk melihat pesanan" @endguest>
                    <span class="nav-icon">▤</span><span>Pesanan</span>
                </a>
                <a class="nav-link cart-link" href="{{ route('cart.index') }}"><span class="nav-icon">♧</span><span>Keranjang</span>@auth @if(auth()->user()->cartItems()->count())<b class="cart-count">{{ auth()->user()->cartItems()->count() }}</b>@endif @endauth</a>
                @auth
                    @if(auth()->user()->isAdmin())
                        <a class="button button-dark button-small" href="{{ route('admin.dashboard') }}">Admin</a>
                    @elseif(auth()->user()->isSeller())
                        <a class="button button-dark button-small" href="{{ route('seller.dashboard') }}">Toko Saya</a>
                    @else
                        <a class="avatar" href="{{ route('orders.index') }}" aria-label="Akun {{ auth()->user()->name }}">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</a>
                    @endif
                @else
                    <a class="button button-outline button-small" href="{{ route('login') }}">Masuk</a>
                    <a class="button button-dark button-small signup-nav" href="{{ route('register') }}">Daftar</a>
                @endauth
            </nav>
        </div>
        <div class="category-nav">
            <div class="container category-nav-inner">
                <a href="{{ route('home') }}" class="{{ !request('category') ? 'active' : '' }}">Semua produk</a>
                @foreach(($navCategories ?? \App\Models\Category::orderBy('name')->get()) as $category)
                    <a href="{{ route('home', ['category' => $category->slug]) }}" class="{{ request('category') === $category->slug ? 'active' : '' }}">{{ $category->name }}</a>
                @endforeach
                <a class="sell-link" href="{{ auth()->check() && auth()->user()->isSeller() ? route('seller.dashboard') : route('register', ['role' => 'seller']) }}">Mulai Mendaftar<span>↗</span></a>
            </div>
        </div>
    </header>

    @if(session('success') || session('error'))
        <div class="container flash-wrap">
            <div class="flash {{ session('error') ? 'flash-error' : '' }}" role="status">{{ session('success') ?? session('error') }}</div>
        </div>
    @endif

    <main>@yield('content')</main>

    <footer class="site-footer">
        <div class="container footer-grid">
            <div class="footer-brand">
                <a class="brand brand-footer" href="{{ route('home') }}"><span class="brand-mark">e</span><span>electro<span class="brand-light">mart</span></span></a>
                <p>Teknologi terbaik punya lebih dari satu cerita. Temukan gadget baru dan preloved yang layak jadi milikmu.</p>
            </div>
            <div><h4>Jelajahi</h4><a href="{{ route('home') }}">Semua produk</a><a href="{{ route('home', ['condition' => 'new']) }}">Produk baru</a><a href="{{ route('home', ['condition' => 'used']) }}">Preloved</a></div>
            <div><h4>Akun saya</h4><a href="{{ route('orders.index') }}">Pesanan</a><a href="{{ route('cart.index') }}">Keranjang</a><a href="{{ route('register', ['role' => 'seller']) }}">Jual barang</a></div>
            <div><h4>Belanja nyaman</h4><p>Pantau status pembayaran dan pesanan melalui akun ElectroMart.</p><span class="secure-mark">⌑ Pembayaran terpantau</span></div>
        </div>
        <div class="container footer-bottom"><span>© {{ date('Y') }} ElectroMart. Dibuat untuk teknologi yang lebih berkelanjutan.</span><span>Barang baru dan bekas. Satu tempat.</span></div>
    </footer>

    <button class="chat-launcher" id="chatLauncher" aria-label="Buka asisten belanja AI"><span>✳</span><i>Asisten AI</i></button>
    <section class="chat-panel" id="chatPanel" aria-label="Asisten belanja AI" hidden>
        <div class="chat-head"><div class="chat-avatar">✳</div><div><strong>Asisten ElectroMart</strong><small>Siap bantu cari gadget favoritmu</small></div><button id="chatClose" aria-label="Tutup chatbot">×</button></div>
        <div class="chat-messages" id="chatMessages" aria-live="polite"><div class="chat-bubble bot">Hai! 👋 Lagi cari gadget apa? Aku bantu temukan pilihan baru atau preloved yang pas.</div></div>
        <form class="chat-form" id="chatForm"><input id="chatInput" name="message" maxlength="1000" autocomplete="off" placeholder="Tanya soal produk..." required aria-label="Pesan untuk asisten"><button type="submit" aria-label="Kirim pesan">↑</button></form>
        <div class="chat-note">AI dapat membuat kesalahan. Periksa kembali detail produk.</div>
    </section>
    <script>
        (() => {
            const panel = document.getElementById('chatPanel');
            const messages = document.getElementById('chatMessages');
            const form = document.getElementById('chatForm');
            const input = document.getElementById('chatInput');
            document.getElementById('chatLauncher').addEventListener('click', () => { panel.hidden = false; input.focus(); });
            document.getElementById('chatClose').addEventListener('click', () => { panel.hidden = true; });
            function bubble(text, kind) {
                const item = document.createElement('div');
                item.className = 'chat-bubble ' + kind;
                item.textContent = text;
                messages.appendChild(item);
                messages.scrollTop = messages.scrollHeight;
                return item;
            }
            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                const message = input.value.trim();
                if (!message) return;
                input.value = '';
                bubble(message, 'user');
                const pending = bubble('Sedang mencari jawaban…', 'bot');
                form.querySelector('button').disabled = true;
                try {
                    const response = await fetch(@json(route('chatbot')), {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content},
                        body: JSON.stringify({message})
                    });
                    const data = await response.json();
                    if (!response.ok) throw new Error(data.message || 'Chatbot sedang tidak tersedia.');
                    pending.textContent = data.message;
                } catch (error) {
                    pending.textContent = error.message || 'Koneksi terganggu. Coba lagi sebentar.';
                } finally {
                    form.querySelector('button').disabled = false;
                    messages.scrollTop = messages.scrollHeight;
                }
            });
        })();
    </script>
    @stack('scripts')
</body>
</html>

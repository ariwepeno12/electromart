<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Laptop', 'slug' => 'laptop', 'icon' => '💻'],
            ['name' => 'Smartphone', 'slug' => 'smartphone', 'icon' => '📱'],
            ['name' => 'Jaringan & Wi-Fi', 'slug' => 'jaringan-wifi', 'icon' => '📡'],
            ['name' => 'Audio', 'slug' => 'audio', 'icon' => '🎧'],
            ['name' => 'Komputer & PC', 'slug' => 'komputer-pc', 'icon' => '🖥️'],
            ['name' => 'Kamera', 'slug' => 'kamera', 'icon' => '📷'],
            ['name' => 'Gaming', 'slug' => 'gaming', 'icon' => '🎮'],
            ['name' => 'Aksesori', 'slug' => 'aksesori', 'icon' => '🔌'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }

        $seller = User::updateOrCreate(
            ['email' => 'toko@electromart.test'],
            [
                'name' => 'ElectroMart Official',
                'role' => 'seller',
                'store_name' => 'ElectroMart Official',
                'store_description' => 'Pilihan elektronik berkualitas, baru maupun bekas terkurasi.',
                'phone' => '081234567890',
                'password' => Hash::make((string) env('DEMO_PASSWORD', Str::random(32))),
            ]
        );

        $products = [
            ['name' => 'MacBook Air M3 13″', 'category' => 'laptop', 'brand' => 'Apple', 'condition' => 'new', 'grade' => 'Baru', 'price' => 18999000, 'stock' => 5, 'image' => 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?auto=format&fit=crop&w=900&q=85', 'description' => 'Laptop tipis dan ringan dengan chip Apple M3, layar Liquid Retina 13 inci, dan baterai tahan lama. Cocok untuk kerja, kuliah, dan kreativitas.'],
            ['name' => 'iPhone 15 Pro 256GB', 'category' => 'smartphone', 'brand' => 'Apple', 'condition' => 'used', 'grade' => 'Bekas — Sangat baik', 'price' => 14999000, 'stock' => 2, 'image' => 'https://images.unsplash.com/photo-1592899677977-9c10ca588bbd?auto=format&fit=crop&w=900&q=85', 'description' => 'iPhone 15 Pro bekas kondisi sangat terawat. Layar mulus, seluruh fungsi normal, kapasitas baterai 92%. Dilengkapi kabel pengisian.'],
            ['name' => 'ROG Zephyrus G14', 'category' => 'laptop', 'brand' => 'ASUS', 'condition' => 'used', 'grade' => 'Bekas — Sangat baik', 'price' => 21999000, 'stock' => 1, 'image' => 'https://images.unsplash.com/photo-1593642702821-c8da6771f0c6?auto=format&fit=crop&w=900&q=85', 'description' => 'Laptop gaming ringkas dengan performa tinggi untuk bermain game, desain grafis, dan pekerjaan berat. Sudah dibersihkan dan diuji.'],
            ['name' => 'Router Wi-Fi 6 AX3000', 'category' => 'jaringan-wifi', 'brand' => 'TP-Link', 'condition' => 'new', 'grade' => 'Baru', 'price' => 899000, 'stock' => 12, 'image' => 'https://images.unsplash.com/photo-1647427060118-4911c9821b82?auto=format&fit=crop&w=900&q=85', 'description' => 'Router dual-band Wi-Fi 6 dengan kecepatan hingga 3000 Mbps, cakupan luas, dan teknologi OFDMA untuk banyak perangkat.'],
            ['name' => 'Sony WH-1000XM5', 'category' => 'audio', 'brand' => 'Sony', 'condition' => 'new', 'grade' => 'Baru', 'price' => 5499000, 'stock' => 4, 'image' => 'https://images.unsplash.com/photo-1546435770-a3e426bf472b?auto=format&fit=crop&w=900&q=85', 'description' => 'Headphone wireless premium dengan noise cancelling terdepan, suara imersif, dan daya tahan baterai hingga 30 jam.'],
            ['name' => 'PlayStation 5 Slim', 'category' => 'gaming', 'brand' => 'Sony', 'condition' => 'used', 'grade' => 'Bekas — Baik', 'price' => 6799000, 'stock' => 2, 'image' => 'https://images.unsplash.com/photo-1606813907291-d86efa9b94db?auto=format&fit=crop&w=900&q=85', 'description' => 'Konsol PS5 Slim bekas dengan controller DualSense dan kabel lengkap. Berfungsi baik dan siap dimainkan.'],
            ['name' => 'Samsung Galaxy S24 256GB', 'category' => 'smartphone', 'brand' => 'Samsung', 'condition' => 'new', 'grade' => 'Baru', 'price' => 11999000, 'stock' => 6, 'image' => 'https://images.unsplash.com/photo-1511707171634-5f897ff02aa9?auto=format&fit=crop&w=900&q=85', 'description' => 'Smartphone flagship dengan kamera canggih, layar Dynamic AMOLED 2X, dan fitur Galaxy AI untuk produktivitas sehari-hari.'],
            ['name' => 'Kamera Mirrorless EOS R50', 'category' => 'kamera', 'brand' => 'Canon', 'condition' => 'new', 'grade' => 'Baru', 'price' => 10999000, 'stock' => 3, 'image' => 'https://images.unsplash.com/photo-1516035069371-29a1b244cc32?auto=format&fit=crop&w=900&q=85', 'description' => 'Kamera mirrorless ringan dengan sensor APS-C 24,2 MP, autofocus cerdas, dan video 4K untuk kreator konten.'],
            ['name' => 'Mechanical Keyboard K8 Pro', 'category' => 'aksesori', 'brand' => 'Keychron', 'condition' => 'used', 'grade' => 'Bekas — Sangat baik', 'price' => 1399000, 'stock' => 1, 'image' => 'https://images.unsplash.com/photo-1595225476474-87563907a212?auto=format&fit=crop&w=900&q=85', 'description' => 'Keyboard mekanikal wireless layout tenkeyless dengan switch hot-swappable dan lampu RGB. Semua tombol berfungsi.'],
        ];

        foreach ($products as $item) {
            Product::updateOrCreate(
                ['slug' => Str::slug($item['name'])],
                [
                    'seller_id' => $seller->id,
                    'category_id' => Category::where('slug', $item['category'])->value('id'),
                    'name' => $item['name'],
                    'brand' => $item['brand'],
                    'condition' => $item['condition'],
                    'condition_grade' => $item['grade'],
                    'condition_notes' => $item['condition'] === 'used' ? 'Produk bekas telah diperiksa dan berfungsi normal.' : null,
                    'warranty_info' => $item['condition'] === 'new' ? 'Garansi resmi sesuai ketentuan produsen' : 'Garansi toko 7 hari',
                    'description' => $item['description'],
                    'price' => $item['price'],
                    'stock' => $item['stock'],
                    'image' => $item['image'],
                    'is_active' => true,
                ]
            );
        }

        if (env('ADMIN_EMAIL') && env('ADMIN_PASSWORD')) {
            User::updateOrCreate(
                ['email' => env('ADMIN_EMAIL')],
                [
                    'name' => env('ADMIN_NAME', 'Admin ElectroMart'),
                    'role' => 'admin',
                    'password' => Hash::make(env('ADMIN_PASSWORD')),
                ]
            );
        }

        User::updateOrCreate(
            ['email' => env('DEMO_BUYER_EMAIL', 'pembeli@electromart.test')],
            [
                'name' => 'Pembeli Demo',
                'role' => 'buyer',
                'password' => Hash::make((string) env('DEMO_PASSWORD', Str::random(32))),
            ]
        );
    }
}

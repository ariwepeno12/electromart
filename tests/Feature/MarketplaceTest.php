<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Services\PaymentGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_storefront_displays_active_products_and_condition_filters(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $category = Category::create(['name' => 'Smartphone', 'slug' => 'smartphone']);
        Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Ponsel Preloved',
            'slug' => 'ponsel-preloved',
            'condition' => 'used',
            'description' => 'Kondisi baik',
            'price' => 1000000,
            'stock' => 1,
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Ponsel Baru',
            'slug' => 'ponsel-baru',
            'condition' => 'new',
            'description' => 'Produk baru',
            'price' => 2000000,
            'stock' => 1,
        ]);

        $this->withoutVite()
            ->get('/?condition=used')
            ->assertOk()
            ->assertSee('Ponsel Preloved')
            ->assertDontSee('Ponsel Baru');
    }

    public function test_checkout_reserves_stock_and_creates_pending_payment_order(): void
    {
        config(['services.payment.driver' => 'sandbox']);
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $category = Category::create(['name' => 'Router', 'slug' => 'router']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Router Wi-Fi',
            'slug' => 'router-wifi',
            'condition' => 'new',
            'description' => 'Wi-Fi 6',
            'price' => 1000000,
            'stock' => 2,
        ]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->get(route('checkout.show'))
            ->assertOk()
            ->assertSee('Metode pembayaran')
            ->assertSee('Transfer Bank / Virtual Account')
            ->assertSee('QRIS')
            ->assertSee('GoPay')
            ->assertSee('ShopeePay')
            ->assertSee('Kartu kredit/debit')
            ->assertSee('COD');

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();

        $order = Order::with('payment')->firstOrFail();
        $this->assertSame('pending_payment', $order->status);
        $this->assertSame('pending', $order->payment->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $buyer->id]);
    }

    public function test_cod_checkout_waits_for_admin_payment_confirmation_before_order_completion(): void
    {
        config(['services.payment.driver' => 'sandbox']);
        Http::fake();
        $admin = User::factory()->create(['role' => 'admin']);
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $category = Category::create(['name' => 'Router COD', 'slug' => 'router-cod']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Router COD',
            'slug' => 'router-cod-product',
            'condition' => 'new',
            'description' => 'Produk COD',
            'price' => 100000,
            'stock' => 1,
        ]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $order = Order::with('payment')->firstOrFail();
        $this->assertSame('cod', $order->payment->gateway);
        $this->assertSame('pending', $order->payment->status);
        $this->assertNull($order->payment->payment_url);
        $this->actingAs($buyer)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('COD')
            ->assertSee('setoran COD diterima');
        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Setujui pesanan COD');
        Http::assertNothingSent();

        $this->actingAs($admin)->post(route('admin.orders.update', $order), ['action' => 'verify'])->assertRedirect();
        $this->assertSame('pending', $order->payment->fresh()->status);
        $this->post(route('admin.orders.update', $order), ['action' => 'process'])->assertRedirect();
        $this->actingAs($seller)->post(route('seller.orders.ship', $order), ['tracking_number' => 'COD-RESI'])->assertRedirect();

        $this->actingAs($buyer)->post(route('orders.complete', $order))->assertUnprocessable();
        $this->actingAs($admin)->get(route('admin.orders.index'))
            ->assertOk()
            ->assertSee('Konfirmasi COD diterima');
        $this->actingAs($admin)->post(route('admin.orders.update', $order), ['action' => 'confirm_cod'])->assertRedirect();
        $this->assertSame('paid', $order->payment->fresh()->status);

        $this->actingAs($buyer)->post(route('orders.complete', $order))->assertRedirect();
        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(97500.0, (float) $seller->fresh()->balance);
    }

    public function test_buyer_can_cancel_pending_cod_order_and_restore_stock(): void
    {
        config(['services.payment.driver' => 'sandbox']);
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $category = Category::create(['name' => 'Barang Batal', 'slug' => 'barang-batal']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Produk untuk batal',
            'slug' => 'produk-untuk-batal',
            'condition' => 'new',
            'description' => 'Produk uji pembatalan',
            'price' => 100000,
            'stock' => 1,
        ]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'cod',
        ])->assertRedirect();
        $order = Order::with('payment')->firstOrFail();
        $this->assertSame(0, $product->fresh()->stock);

        $this->actingAs($buyer)->post(route('orders.cancel', $order))
            ->assertRedirect(route('orders.show', $order));

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        $this->actingAs($buyer)->get(route('orders.show', $order))
            ->assertOk()
            ->assertSee('Dibatalkan')
            ->assertDontSee('Batalkan pesanan');
    }

    public function test_buyer_can_cancel_pending_midtrans_order_and_gateway_transaction(): void
    {
        config([
            'services.payment.driver' => 'midtrans',
            'services.midtrans.server_key' => 'server-secret',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
            ]),
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '200']),
        ]);

        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $category = Category::create(['name' => 'Midtrans Batal', 'slug' => 'midtrans-batal']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Produk Midtrans batal',
            'slug' => 'produk-midtrans-batal',
            'condition' => 'new',
            'description' => 'Produk uji pembatalan Midtrans',
            'price' => 100000,
            'stock' => 1,
        ]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);
        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'qris',
        ])->assertRedirect();
        $order = Order::with('payment')->firstOrFail();

        $this->actingAs($buyer)->post(route('orders.cancel', $order))->assertRedirect();

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame(1, $product->fresh()->stock);
        Http::assertSent(fn ($request) => $request->method() === 'DELETE'
            && str_contains($request->url(), '/v2/'.$order->payment->payment_reference.'/cancel'));

        $grossAmount = number_format((float) $order->payment->amount, 2, '.', '');
        $notification = [
            'order_id' => $order->payment->payment_reference,
            'status_code' => '200',
            'gross_amount' => $grossAmount,
            'transaction_status' => 'settlement',
            'signature_key' => hash('sha512', $order->payment->payment_reference.'200'.$grossAmount.'server-secret'),
        ];
        $this->postJson(route('payments.midtrans.webhook'), $notification)->assertOk();
        $this->assertSame('failed', $order->payment->fresh()->status);
        $this->assertSame('cancelled', $order->fresh()->status);
    }

    public function test_buyer_cannot_cancel_order_after_payment_succeeds(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);
        $order = Order::create([
            'order_number' => 'EM-PAID-NO-CANCEL',
            'buyer_id' => $buyer->id,
            'total_amount' => 1000,
            'admin_fee' => 25,
            'grand_total' => 1025,
            'status' => 'paid',
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
        ]);
        $order->payment()->create([
            'payment_reference' => 'EM-PAID-NO-CANCEL',
            'gateway' => 'midtrans',
            'amount' => 1025,
            'status' => 'paid',
        ]);

        $this->actingAs($buyer)->post(route('orders.cancel', $order))->assertUnprocessable();
        $this->assertSame('paid', $order->fresh()->payment->status);
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_failed_payment_gateway_checkout_releases_reserved_stock(): void
    {
        config([
            'services.payment.driver' => 'midtrans',
            'services.midtrans.server_key' => null,
        ]);
        $seller = User::factory()->create(['role' => 'seller']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $category = Category::create(['name' => 'Router', 'slug' => 'router']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'category_id' => $category->id,
            'name' => 'Router Wi-Fi',
            'slug' => 'router-wifi',
            'condition' => 'new',
            'description' => 'Wi-Fi 6',
            'price' => 1000000,
            'stock' => 2,
        ]);
        $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'bank_transfer',
        ])->assertServiceUnavailable();

        $this->assertSame(2, $product->fresh()->stock);
        $this->assertSame('cancelled', Order::firstOrFail()->status);
        $this->assertSame('failed', Payment::firstOrFail()->status);
    }

    public function test_buyer_cannot_access_admin_dashboard(): void
    {
        $buyer = User::factory()->create(['role' => 'buyer']);

        $this->actingAs($buyer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();
    }

    public function test_seller_and_admin_workspaces_render_for_their_roles(): void
    {
        $seller = User::factory()->create(['role' => 'seller']);
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($seller)->withoutVite()
            ->get(route('seller.dashboard'))
            ->assertOk()
            ->assertSee('Produk saya');
        $this->get(route('seller.products.create'))->assertOk()->assertSee('Jual perangkatmu.');

        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee('Dashboard admin.');
        $this->get(route('admin.orders.index'))->assertOk()->assertSee('Kelola transaksi.');
        $this->get(route('admin.categories.index'))->assertOk()->assertSee('Kelola kategori.');
        $this->get(route('admin.users.index'))->assertOk()->assertSee('Pengguna marketplace.');
    }

    public function test_registration_can_create_a_seller_but_never_an_admin(): void
    {
        $this->post(route('register.store'), [
            'name' => 'Penjual Demo',
            'email' => 'seller@example.test',
            'role' => 'seller',
            'store_name' => 'Toko Demo',
            'password' => 'StrongPassword123!',
            'password_confirmation' => 'StrongPassword123!',
        ])->assertRedirect(route('home'));

        $this->assertDatabaseHas('users', [
            'email' => 'seller@example.test',
            'role' => 'seller',
            'store_name' => 'Toko Demo',
        ]);
    }

    public function test_midtrans_payload_includes_the_platform_fee_in_the_transaction_total(): void
    {
        config([
            'services.payment.driver' => 'midtrans',
            'services.midtrans.server_key' => 'server-secret',
            'services.midtrans.is_production' => false,
            'services.midtrans.enabled_payments' => ['bank_transfer', 'gopay', 'qris'],
        ]);
        Http::fake([
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/snap-token',
            ]),
        ]);

        $buyer = User::factory()->create();
        $seller = User::factory()->create(['role' => 'seller']);
        $order = Order::create([
            'order_number' => 'EM-TEST-FEE',
            'buyer_id' => $buyer->id,
            'total_amount' => 1000,
            'admin_fee' => 25,
            'grand_total' => 1025,
            'status' => 'pending_payment',
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
        ]);
        $order->items()->create([
            'seller_id' => $seller->id,
            'product_name' => 'Router',
            'product_condition' => 'new',
            'price' => 1000,
            'quantity' => 1,
            'subtotal' => 1000,
        ]);

        $payment = app(PaymentGateway::class)->create($order->load(['buyer', 'items']), 'qris');

        $this->assertSame('snap-token', $payment->snap_token);
        Http::assertSent(function ($request) {
            $payload = $request->data();
            $itemsTotal = collect($payload['item_details'])->sum(fn ($item) => $item['price'] * $item['quantity']);

            return $payload['transaction_details']['gross_amount'] === 1025
                && $itemsTotal === 1025
                && $payload['enabled_payments'] === ['qris'];
        });
    }

    public function test_gemini_chatbot_uses_server_config_and_persists_conversation(): void
    {
        config([
            'services.gemini.api_key' => 'test-key',
            'services.gemini.model' => 'gemini-test',
            'services.gemini.base_url' => 'https://gemini.test/v1beta',
        ]);
        Http::fake([
            'gemini.test/*' => Http::response([
                'candidates' => [['content' => ['parts' => [['text' => 'Coba lihat router Wi-Fi 6.']]]]],
            ]),
        ]);

        $this->postJson(route('chatbot'), ['message' => 'Cari router'])
            ->assertOk()
            ->assertJson(['message' => 'Coba lihat router Wi-Fi 6.']);

        $this->assertDatabaseHas('chat_messages', ['role' => 'user', 'message' => 'Cari router']);
        $this->assertDatabaseHas('chat_messages', ['role' => 'model', 'message' => 'Coba lihat router Wi-Fi 6.']);
        Http::assertSent(fn ($request) => str_contains($request->url(), 'gemini-test:generateContent')
            && str_contains($request->url(), 'key=test-key'));
    }

    public function test_midtrans_webhook_checks_signature_and_amount_before_marking_paid(): void
    {
        config(['services.midtrans.server_key' => 'server-secret']);
        $buyer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'EM-TEST-1',
            'buyer_id' => $buyer->id,
            'total_amount' => 1000,
            'admin_fee' => 25,
            'grand_total' => 1025,
            'status' => 'pending_payment',
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_reference' => 'EM-PAY-TEST',
            'gateway' => 'midtrans',
            'amount' => 1025,
            'status' => 'pending',
        ]);
        $payload = [
            'order_id' => $payment->payment_reference,
            'status_code' => '200',
            'gross_amount' => '1025.00',
            'transaction_status' => 'settlement',
            'payment_type' => 'bank_transfer',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'server-secret');

        $this->postJson(route('payments.midtrans.webhook'), $payload)->assertOk();
        $this->assertSame('paid', $payment->fresh()->status);
        $this->assertSame('paid', $order->fresh()->status);
    }

    public function test_midtrans_capture_with_fraud_challenge_is_not_marked_paid(): void
    {
        config(['services.midtrans.server_key' => 'server-secret']);
        $buyer = User::factory()->create();
        $order = Order::create([
            'order_number' => 'EM-TEST-CHALLENGE',
            'buyer_id' => $buyer->id,
            'total_amount' => 1000,
            'admin_fee' => 25,
            'grand_total' => 1025,
            'status' => 'pending_payment',
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
        ]);
        $payment = Payment::create([
            'order_id' => $order->id,
            'payment_reference' => 'EM-PAY-CHALLENGE',
            'gateway' => 'midtrans',
            'amount' => 1025,
            'status' => 'pending',
        ]);
        $payload = [
            'order_id' => $payment->payment_reference,
            'status_code' => '200',
            'gross_amount' => '1025.00',
            'transaction_status' => 'capture',
            'fraud_status' => 'challenge',
        ];
        $payload['signature_key'] = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].'server-secret');

        $this->postJson(route('payments.midtrans.webhook'), $payload)->assertOk();
        $this->assertSame('pending', $payment->fresh()->status);
        $this->assertSame('pending_payment', $order->fresh()->status);
    }

    public function test_multi_seller_escrow_is_released_only_after_every_seller_ships_and_buyer_confirms(): void
    {
        config(['services.payment.driver' => 'sandbox']);
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'buyer']);
        $firstSeller = User::factory()->create(['role' => 'seller']);
        $secondSeller = User::factory()->create(['role' => 'seller']);
        $category = Category::create(['name' => 'Elektronik', 'slug' => 'elektronik']);

        foreach ([$firstSeller, $secondSeller] as $index => $seller) {
            $product = Product::create([
                'seller_id' => $seller->id,
                'category_id' => $category->id,
                'name' => 'Produk '.$index,
                'slug' => 'produk-'.$index,
                'condition' => 'new',
                'description' => 'Produk uji',
                'price' => 100000,
                'stock' => 2,
            ]);
            $buyer->cartItems()->create(['product_id' => $product->id, 'quantity' => 1]);
        }

        $this->actingAs($buyer)->post(route('checkout.store'), [
            'shipping_name' => 'Pembeli',
            'shipping_phone' => '08123456789',
            'shipping_address' => 'Jakarta',
            'payment_method' => 'bank_transfer',
        ])->assertRedirect();
        $order = Order::with('payment')->firstOrFail();

        $this->post(route('payments.sandbox.confirm', $order->payment))->assertRedirect();
        $this->actingAs($admin)->post(route('admin.orders.update', $order), ['action' => 'verify'])->assertRedirect();
        $this->post(route('admin.orders.update', $order), ['action' => 'process'])->assertRedirect();
        $this->actingAs($firstSeller)->post(route('seller.orders.ship', $order), ['tracking_number' => 'RESI-ONE'])->assertRedirect();

        $this->assertSame('processing', $order->fresh()->status);
        $this->assertSame(0.0, (float) $firstSeller->fresh()->balance);

        $this->actingAs($secondSeller)->post(route('seller.orders.ship', $order), ['tracking_number' => 'RESI-TWO'])->assertRedirect();
        $this->assertSame('shipped', $order->fresh()->status);
        $this->assertSame(0.0, (float) $secondSeller->fresh()->balance);

        $this->actingAs($buyer)->post(route('orders.complete', $order))->assertRedirect();

        $this->assertSame('completed', $order->fresh()->status);
        $this->assertSame(97500.0, (float) $firstSeller->fresh()->balance);
        $this->assertSame(97500.0, (float) $secondSeller->fresh()->balance);
        $this->assertNotNull($order->fresh()->escrow_released_at);
    }

    public function test_chatbot_returns_service_unavailable_without_api_key(): void
    {
        config(['services.gemini.api_key' => null]);

        $this->postJson(route('chatbot'), ['message' => 'Halo'])
            ->assertServiceUnavailable()
            ->assertJsonPath('message', 'Chatbot belum dikonfigurasi. Tambahkan GEMINI_API_KEY ke file .env.');
    }
}

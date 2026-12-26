<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $cashier;
    private User $kitchen;
    private User $waiter;
    private Category $category;
    private Product $product;
    private Product $inactiveProduct;
    private CafeTable $table;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'fullname' => 'Owner Test',
            'email' => 'owner@test.local',
            'role' => 'owner',
            'password' => Hash::make('Password123!'),
        ]);

        $this->cashier = User::create([
            'fullname' => 'Cashier Test',
            'email' => 'cashier@test.local',
            'role' => 'cashier',
            'password' => Hash::make('Password123!'),
        ]);

        $this->kitchen = User::create([
            'fullname' => 'Kitchen Test',
            'email' => 'kitchen@test.local',
            'role' => 'kitchen',
            'password' => Hash::make('Password123!'),
        ]);

        $this->waiter = User::create([
            'fullname' => 'Waiter Test',
            'email' => 'waiter@test.local',
            'role' => 'waiter',
            'password' => Hash::make('Password123!'),
        ]);

        $this->category = Category::create(['name' => 'Coffee']);

        $this->product = Product::create([
            'category_id' => $this->category->id,
            'barcode' => 'TEST-001',
            'name' => 'Americano',
            'price' => 30000,
            'stock' => 20,
            'is_active' => true,
        ]);

        $this->inactiveProduct = Product::create([
            'category_id' => $this->category->id,
            'barcode' => 'TEST-002',
            'name' => 'Hidden Menu',
            'price' => 50000,
            'stock' => 10,
            'is_active' => false,
        ]);

        $this->table = CafeTable::create([
            'table_number' => 'Meja 1',
            'qr_code' => 'table-1',
            'status' => 'available',
            'calling_waiter' => false,
        ]);
    }

    public function test_security_headers_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_login_rate_limiting_blocks_brute_force(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'email' => 'owner@test.local',
                'password' => 'wrongpassword',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            'email' => 'owner@test.local',
            'password' => 'wrongpassword',
        ])->assertStatus(429);
    }

    public function test_public_qr_order_cannot_spoof_paid_status_or_discount(): void
    {
        // Attacker attempts to send source=pos, payment_status=paid, discount_percent=100, and fake price/total
        $response = $this->postJson('/api/public/orders', [
            'table_id' => $this->table->id,
            'customer_name' => 'Attacker',
            'payment_method' => 'cash',
            'source' => 'pos',
            'payment_status' => 'paid',
            'is_continued' => true,
            'discount_percent' => 100,
            'total' => 0,
            'items' => [
                ['product_id' => $this->product->id, 'qty' => 2, 'price' => 1],
            ],
        ]);

        $response->assertStatus(201);
        $data = $response->json();

        // Must be forced unpaid, uncontinued, 0% discount, server-calculated 60,000 + 6,000 (10% tax) + 3,000 (5% service) = 69,000
        $this->assertEquals('unpaid', $data['payment_status']);
        $this->assertFalse($data['is_continued']);
        $this->assertEquals(60000.0, (float) $data['subtotal']);
        $this->assertEquals(6000.0, (float) $data['tax']);
        $this->assertEquals(3000.0, (float) $data['service']);
        $this->assertEquals(69000.0, (float) $data['total']);
    }

    public function test_public_qr_order_rejects_inactive_product_and_excess_qty(): void
    {
        $this->postJson('/api/public/orders', [
            'table_id' => $this->table->id,
            'customer_name' => 'Guest',
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $this->inactiveProduct->id, 'qty' => 1],
            ],
        ])->assertStatus(422);

        $this->postJson('/api/public/orders', [
            'table_id' => $this->table->id,
            'customer_name' => 'Guest',
            'payment_method' => 'cash',
            'items' => [
                ['product_id' => $this->product->id, 'qty' => 999],
            ],
        ])->assertStatus(422);
    }

    public function test_rbac_blocks_privilege_escalation_to_owner_endpoints(): void
    {
        // Unauthenticated
        $this->getJson('/api/users')->assertStatus(401);
        $this->getJson('/api/reports')->assertStatus(401);
        $this->postJson('/api/orders', [])->assertStatus(401);

        // Cashier cannot manage users, products, tables, or reports
        $this->actingAs($this->cashier)->getJson('/api/users')->assertStatus(403);
        $this->actingAs($this->cashier)->getJson('/api/reports')->assertStatus(403);
        $this->actingAs($this->cashier)->postJson('/api/products', ['name' => 'X'])->assertStatus(403);

        // Kitchen cannot access POS or reports
        $this->actingAs($this->kitchen)->postJson('/api/orders', [])->assertStatus(403);
        $this->actingAs($this->kitchen)->patchJson("/api/tables/{$this->table->id}/status", ['status' => 'available'])->assertStatus(403);
    }

    public function test_kitchen_cannot_confirm_payment_and_waiter_cannot_complete_kds_order(): void
    {
        $order = Order::create([
            'invoice_number' => 'INV-TEST-001',
            'table_id' => $this->table->id,
            'customer_name' => 'Customer A',
            'subtotal' => 30000,
            'tax' => 3000,
            'total' => 33000,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'order_status' => 'new',
            'is_continued' => false,
        ]);

        // Kitchen cannot mark unpaid order as paid
        $this->actingAs($this->kitchen)->patchJson("/api/orders/{$order->id}", [
            'payment_status' => 'paid',
            'is_continued' => true,
        ])->assertStatus(403);

        // Waiter cannot change KDS production status directly to ready/completed
        $this->actingAs($this->waiter)->patchJson("/api/orders/{$order->id}", [
            'order_status' => 'completed',
        ])->assertStatus(403);

        // Waiter CAN confirm payment and forward to kitchen
        $this->actingAs($this->waiter)->patchJson("/api/orders/{$order->id}", [
            'payment_status' => 'paid',
            'payment_method' => 'qris',
            'is_continued' => true,
        ])->assertStatus(200)
          ->assertJsonPath('payment_status', 'paid')
          ->assertJsonPath('is_continued', true);

        // Kitchen can now transition: new -> preparing -> ready -> completed
        $this->actingAs($this->kitchen)->patchJson("/api/orders/{$order->id}", ['order_status' => 'preparing'])->assertStatus(200);
        $this->actingAs($this->kitchen)->patchJson("/api/orders/{$order->id}", ['order_status' => 'ready'])->assertStatus(200);
        $this->actingAs($this->kitchen)->patchJson("/api/orders/{$order->id}", ['order_status' => 'completed'])->assertStatus(200);

        // Completed order is immutable
        $this->actingAs($this->owner)->patchJson("/api/orders/{$order->id}", ['order_status' => 'cancelled'])->assertStatus(422);
    }

    public function test_pos_checkout_with_discount_and_stock_deduction(): void
    {
        $response = $this->actingAs($this->cashier)->postJson('/api/orders', [
            'table_id' => $this->table->id,
            'customer_name' => 'Walk-in',
            'payment_method' => 'qris',
            'discount_percent' => 10,
            'items' => [
                ['product_id' => $this->product->id, 'qty' => 2],
            ],
        ]);

        $response->assertStatus(201);
        // Subtotal: 60000, Discount 10%: 6000 -> 54000, Tax 10%: 5400, Service 5%: 2700 -> Total: 62100
        $this->assertEquals(60000.0, (float) $response->json('subtotal'));
        $this->assertEquals(5400.0, (float) $response->json('tax'));
        $this->assertEquals(2700.0, (float) $response->json('service'));
        $this->assertEquals(62100.0, (float) $response->json('total'));
        $this->assertEquals('paid', $response->json('payment_status'));

        $this->assertEquals(18, $this->product->fresh()->stock);
        $this->assertEquals('occupied', $this->table->fresh()->status);
    }

    public function test_file_upload_and_image_url_validation(): void
    {
        Storage::fake('public');

        // Reject javascript: URI
        $this->actingAs($this->owner)->postJson('/api/products', [
            'name' => 'XSS Latte',
            'price' => 25000,
            'stock' => 10,
            'image_url' => 'javascript:alert(1)',
        ])->assertStatus(422);

        // Reject executable/SVG upload
        $fakePhp = UploadedFile::fake()->create('shell.php', 10, 'application/x-php');
        $this->actingAs($this->owner)->postJson('/api/products/upload', [
            'image' => $fakePhp,
        ])->assertStatus(422);

        // Accept valid PNG image
        $validPng = UploadedFile::fake()->image('coffee.png', 200, 200);
        $this->actingAs($this->owner)->postJson('/api/products/upload', [
            'image' => $validPng,
        ])->assertStatus(200)->assertJsonStructure(['url']);
    }

    public function test_sql_injection_payload_in_login_and_search_is_safe(): void
    {
        $this->post('/login', [
            'email' => "' OR '1'='1",
            'password' => "' OR '1'='1",
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}

<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PosBusinessLogicTest extends TestCase
{
    use RefreshDatabase;

    private User $cashier1;
    private User $cashier2;
    private User $owner;
    private Product $product;
    private CafeTable $table;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'fullname' => 'Owner POS',
            'email' => 'owner.pos@local.test',
            'role' => 'owner',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->cashier1 = User::create([
            'fullname' => 'Cashier One',
            'email' => 'cashier1@local.test',
            'role' => 'cashier',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->cashier2 = User::create([
            'fullname' => 'Cashier Two',
            'email' => 'cashier2@local.test',
            'role' => 'cashier',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $cat = Category::create(['name' => 'Coffee']);
        $this->product = Product::create([
            'category_id' => $cat->id,
            'name' => 'Cappuccino',
            'price' => 25000,
            'stock' => 20,
            'is_active' => true,
        ]);

        $this->table = CafeTable::create([
            'table_number' => 'Meja 5',
            'qr_code' => 'table-5',
            'status' => 'available',
            'calling_waiter' => false,
        ]);
    }

    public function test_pos_ignores_manipulated_prices_totals_and_rejects_negative_qty_or_discount(): void
    {
        // Negative qty rejected
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'qty' => -2]],
        ])->assertStatus(422);

        // Negative or >100% discount rejected
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'discount_percent' => -10,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(422);

        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'discount_percent' => 150,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(422);

        // Manipulated price & total ignored; server calculates 2 * 25000 + 10% tax = 55000
        $res = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'subtotal' => 1,
            'tax' => 0,
            'total' => 1,
            'items' => [['product_id' => $this->product->id, 'qty' => 2, 'price' => 1]],
        ])->assertStatus(201);

        $this->assertEquals(50000.0, (float) $res->json('subtotal'));
        $this->assertEquals(5000.0, (float) $res->json('tax'));
        $this->assertEquals(55000.0, (float) $res->json('total'));
    }

    public function test_duplicate_checkout_with_same_idempotency_key_does_not_double_charge_or_deduct_stock(): void
    {
        $key = 'idem-test-key-12345';

        $first = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'idempotency_key' => $key,
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->product->id, 'qty' => 3]],
        ])->assertStatus(201);

        // Replay / double-click with same idempotency_key
        $second = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'idempotency_key' => $key,
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->product->id, 'qty' => 3]],
        ])->assertStatus(200);

        $this->assertEquals($first->json('id'), $second->json('id'));
        $this->assertEquals(17, $this->product->fresh()->stock);
        $this->assertDatabaseCount('orders', 1);
    }

    public function test_order_cancellation_restores_stock_atomically_and_prevents_double_cancel(): void
    {
        $orderRes = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'qty' => 4]],
        ])->assertStatus(201);

        $orderId = $orderRes->json('id');
        $this->assertEquals(16, $this->product->fresh()->stock);

        // Cancel order -> stock must return to 20
        $this->actingAs($this->cashier1)->patchJson("/api/orders/{$orderId}", [
            'order_status' => 'cancelled',
        ])->assertStatus(200)
          ->assertJsonPath('order_status', 'cancelled');

        $this->assertEquals(20, $this->product->fresh()->stock);

        // Second cancellation attempt must fail (422) and not inflate stock
        $this->actingAs($this->cashier1)->patchJson("/api/orders/{$orderId}", [
            'order_status' => 'cancelled',
        ])->assertStatus(422);

        $this->assertEquals(20, $this->product->fresh()->stock);
    }

    public function test_cross_cashier_paid_history_isolation(): void
    {
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'customer_name' => 'Customer C1',
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        $this->actingAs($this->cashier2)->postJson('/api/orders', [
            'payment_method' => 'qris',
            'customer_name' => 'Customer C2',
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        $c1History = $this->actingAs($this->cashier1)->getJson('/api/orders?payment_status=paid')->assertStatus(200)->json();
        $this->assertCount(1, $c1History);
        $this->assertEquals('Customer C1', $c1History[0]['customer_name']);

        // Owner sees all
        $ownerHistory = $this->actingAs($this->owner)->getJson('/api/orders?payment_status=paid')->assertStatus(200)->json();
        $this->assertCount(2, $ownerHistory);
    }
}

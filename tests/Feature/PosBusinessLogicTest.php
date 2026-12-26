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

        // Missing customer_name rejected
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'payment_method' => 'cash',
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(422);

        // Manipulated price & total ignored; server calculates 2 * 25000 + 10% tax (5000) + 5% service (2500) = 57500
        $res = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Budi',
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'cash_received' => 100000,
            'subtotal' => 1,
            'tax' => 0,
            'service' => 0,
            'total' => 1,
            'items' => [['product_id' => $this->product->id, 'qty' => 2, 'price' => 1]],
        ])->assertStatus(201);

        $this->assertEquals(50000.0, (float) $res->json('subtotal'));
        $this->assertEquals(5000.0, (float) $res->json('tax'));
        $this->assertEquals(2500.0, (float) $res->json('service'));
        $this->assertEquals(57500.0, (float) $res->json('total'));
        $this->assertEquals(100000.0, (float) $res->json('cash_received'));
        $this->assertEquals(42500.0, (float) $res->json('cash_change'));
        $this->assertEquals('dine_in', $res->json('order_type'));
    }

    public function test_duplicate_checkout_with_same_idempotency_key_does_not_double_charge_or_deduct_stock(): void
    {
        $key = 'idem-test-key-12345';

        $first = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'idempotency_key' => $key,
            'customer_name' => 'Andi',
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->product->id, 'qty' => 3]],
        ])->assertStatus(201);

        // Replay / double-click with same idempotency_key
        $second = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'idempotency_key' => $key,
            'customer_name' => 'Andi',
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
            'customer_name' => 'Siti',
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

    public function test_cashier_shift_cashflow_and_insufficient_cash_rejection_and_reprint_search(): void
    {
        // Cashier opens shift with 500,000 initial cash
        $openRes = $this->actingAs($this->cashier1)->postJson('/api/shifts/open', [
            'opening_cash' => 500000,
            'notes' => 'Shift Pagi',
        ])->assertStatus(201);

        $this->assertEquals(500000.0, (float) $openRes->json('shift.opening_cash'));

        // Insufficient cash rejected (1 * 25000 + 15% = 28750)
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Rina',
            'order_type' => 'take_away',
            'payment_method' => 'cash',
            'cash_received' => 20000,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(422);

        // Valid cash order: 28,750 paid with 50,000 -> change 21,250
        $orderRes = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Rina',
            'order_type' => 'take_away',
            'payment_method' => 'cash',
            'cash_received' => 50000,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        $this->assertEquals(21250.0, (float) $orderRes->json('cash_change'));
        $this->assertEquals('take_away', $orderRes->json('order_type'));

        // Shift cashflow summary reflects opening_cash + cash_sales
        $shiftRes = $this->actingAs($this->cashier1)->getJson('/api/shifts/current')->assertStatus(200);
        $this->assertEquals(28750.0, (float) $shiftRes->json('shift.cash_sales'));
        $this->assertEquals(528750.0, (float) $shiftRes->json('shift.expected_cash'));

        // Reprint search finds the order by customer name or invoice
        $searchRes = $this->actingAs($this->cashier1)->getJson('/api/orders?payment_status=paid&search=Rina')->assertStatus(200);
        $this->assertCount(1, $searchRes->json());
        $this->assertEquals($orderRes->json('invoice_number'), $searchRes->json('0.invoice_number'));

        // Close shift
        $closeRes = $this->actingAs($this->cashier1)->postJson('/api/shifts/close', [
            'closing_cash' => 528750,
        ])->assertStatus(200);
        $this->assertEquals('closed', $closeRes->json('shift.status'));
    }

    public function test_order_rollback_restores_stock_reverses_cashflow_and_updates_owner_dashboard(): void
    {
        $this->actingAs($this->cashier1)->postJson('/api/shifts/open', [
            'opening_cash' => 300000,
        ])->assertStatus(201);

        $idemKey = 'rollback-idem-001';
        $orderRes = $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'idempotency_key' => $idemKey,
            'customer_name' => 'Dewi',
            'order_type' => 'dine_in',
            'payment_method' => 'cash',
            'cash_received' => 50000,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        $orderId = $orderRes->json('id');
        $this->assertEquals(19, $this->product->fresh()->stock);

        // Idempotency lookup finds the order
        $this->actingAs($this->cashier1)->getJson("/api/orders/by-idempotency/{$idemKey}")
            ->assertStatus(200)
            ->assertJsonPath('found', true)
            ->assertJsonPath('order.id', $orderId);

        // Owner dashboard shows live cashflow before rollback (300000 + 28750 = 328750)
        $dashBefore = $this->actingAs($this->owner)->getJson('/api/dashboard')->assertStatus(200);
        $this->assertEquals(300000.0, (float) $dashBefore->json('cashflow_today.opening_cash'));
        $this->assertEquals(28750.0, (float) $dashBefore->json('cashflow_today.cash_in'));
        $this->assertEquals(328750.0, (float) $dashBefore->json('cashflow_today.cash_in_drawer'));

        // Rollback transaction
        $this->actingAs($this->cashier1)->postJson("/api/orders/{$orderId}/rollback", [
            'reason' => 'Sistem terputus di tengah transaksi',
        ])->assertStatus(200)
          ->assertJsonPath('order_status', 'cancelled')
          ->assertJsonPath('payment_status', 'refunded');

        // Stock restored and double-rollback rejected
        $this->assertEquals(20, $this->product->fresh()->stock);
        $this->actingAs($this->cashier1)->postJson("/api/orders/{$orderId}/rollback")->assertStatus(422);

        // Owner dashboard cashflow immediately reversed back to 300,000
        $dashAfter = $this->actingAs($this->owner)->getJson('/api/dashboard')->assertStatus(200);
        $this->assertEquals(0.0, (float) $dashAfter->json('cashflow_today.cash_in'));
        $this->assertEquals(300000.0, (float) $dashAfter->json('cashflow_today.cash_in_drawer'));
        $this->assertEquals(1, $dashAfter->json('cashflow_today.rolled_back_count'));
    }

    public function test_financial_reports_include_cashflow_and_payment_method_breakdown(): void
    {
        $this->actingAs($this->cashier1)->postJson('/api/shifts/open', [
            'opening_cash' => 200000,
        ])->assertStatus(201);

        // Cash order: 25000 + 15% = 28750 (paid 50000, change 21250)
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Pelanggan Cash',
            'payment_method' => 'cash',
            'cash_received' => 50000,
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        // QRIS order: 28750
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Pelanggan QRIS',
            'payment_method' => 'qris',
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        // Transfer order: 28750
        $this->actingAs($this->cashier1)->postJson('/api/orders', [
            'customer_name' => 'Pelanggan Transfer',
            'payment_method' => 'transfer',
            'items' => [['product_id' => $this->product->id, 'qty' => 1]],
        ])->assertStatus(201);

        $today = now()->toDateString();
        $report = $this->actingAs($this->owner)->getJson("/api/reports?start_date={$today}&end_date={$today}")
            ->assertStatus(200);

        $this->assertEquals(1, $report->json('payment_breakdown.cash.count'));
        $this->assertEquals(28750.0, (float) $report->json('payment_breakdown.cash.total'));
        $this->assertEquals(50000.0, (float) $report->json('payment_breakdown.cash.received'));
        $this->assertEquals(21250.0, (float) $report->json('payment_breakdown.cash.change'));

        $this->assertEquals(1, $report->json('payment_breakdown.qris.count'));
        $this->assertEquals(28750.0, (float) $report->json('payment_breakdown.qris.total'));

        $this->assertEquals(1, $report->json('payment_breakdown.transfer.count'));
        $this->assertEquals(28750.0, (float) $report->json('payment_breakdown.transfer.total'));

        $this->assertEquals(200000.0, (float) $report->json('cashflow_summary.opening_cash'));
        $this->assertEquals(28750.0, (float) $report->json('cashflow_summary.cash_in'));
        $this->assertEquals(228750.0, (float) $report->json('cashflow_summary.cash_in_drawer'));
        $this->assertCount(1, $report->json('shifts'));
    }
}

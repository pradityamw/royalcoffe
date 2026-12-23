<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class DatabaseSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $cashier;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'fullname' => 'Owner DB Test',
            'email' => 'owner.db@local.test',
            'role' => 'owner',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->cashier = User::create([
            'fullname' => 'Cashier DB Test',
            'email' => 'cashier.db@local.test',
            'role' => 'cashier',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $cat = Category::create(['name' => 'Coffee']);
        Product::create([
            'category_id' => $cat->id,
            'name' => 'Latte',
            'price' => 28000,
            'stock' => 15,
            'is_active' => true,
        ]);

        CafeTable::create([
            'table_number' => 'Meja 1',
            'qr_code' => 'table-1',
            'status' => 'available',
            'calling_waiter' => false,
        ]);
    }

    public function test_login_resists_boolean_and_union_sql_injection(): void
    {
        $payloads = [
            "' OR '1'='1",
            "admin@local.test' OR 1=1 -- ",
            "' UNION SELECT 1,2,3,4,5 -- ",
        ];

        foreach ($payloads as $payload) {
            $this->post('/login', [
                'email' => $payload,
                'password' => 'anything123',
            ])->assertSessionHasErrors('email');

            $this->assertGuest();
        }
    }

    public function test_public_qr_route_resists_sql_injection_without_error_leakage(): void
    {
        $payloads = [
            "table-1' OR '1'='1",
            "table-1' UNION SELECT null,null,null -- ",
            "table-1; SELECT 1",
        ];

        foreach ($payloads as $payload) {
            $response = $this->get('/order/' . urlencode($payload));
            $response->assertStatus(200);
            $response->assertDontSee('SQLSTATE');
        }
    }

    public function test_report_date_filters_reject_sql_injection_and_malformed_dates(): void
    {
        $this->actingAs($this->owner)->getJson(
            '/api/reports?start_date=' . urlencode("2026-01-01' OR '1'='1") . '&end_date=2026-12-31'
        )->assertStatus(422);

        $this->actingAs($this->owner)->getJson(
            '/api/reports?start_date=2026-01-01&end_date=' . urlencode('2026-12-31 UNION SELECT 1')
        )->assertStatus(422);

        $this->actingAs($this->owner)->getJson(
            '/api/reports?start_date=2026-01-01&end_date=2026-12-31'
        )->assertStatus(200)->assertJsonStructure(['orders', 'expenses']);
    }

    public function test_order_api_filter_and_limit_parameters_are_strictly_validated(): void
    {
        $this->actingAs($this->cashier)->getJson(
            '/api/orders?filter=' . urlencode("active' OR 1=1 --")
        )->assertStatus(422);

        $this->actingAs($this->cashier)->getJson(
            '/api/orders?payment_status=' . urlencode("paid' UNION SELECT 1")
        )->assertStatus(422);

        $this->actingAs($this->cashier)->getJson(
            '/api/orders?limit=999999'
        )->assertStatus(422);

        $this->actingAs($this->cashier)->getJson(
            '/api/orders?filter=active&payment_status=paid&limit=10'
        )->assertStatus(200);
    }

    public function test_sensitive_user_fields_are_never_exposed_in_api_responses(): void
    {
        $response = $this->actingAs($this->owner)->getJson('/api/users');

        $response->assertStatus(200);
        $users = $response->json();

        foreach ($users as $user) {
            $this->assertArrayNotHasKey('password', $user);
            $this->assertArrayNotHasKey('remember_token', $user);
        }
    }
}

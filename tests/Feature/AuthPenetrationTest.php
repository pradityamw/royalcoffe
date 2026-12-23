<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthPenetrationTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $cashier;
    private User $kitchen;
    private User $waiter;
    private Product $product;
    private CafeTable $table;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'fullname' => 'Owner Pentest',
            'email' => 'owner.pentest@local.test',
            'role' => 'owner',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->cashier = User::create([
            'fullname' => 'Cashier Pentest',
            'email' => 'cashier.pentest@local.test',
            'role' => 'cashier',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->kitchen = User::create([
            'fullname' => 'Kitchen Pentest',
            'email' => 'kitchen.pentest@local.test',
            'role' => 'kitchen',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->waiter = User::create([
            'fullname' => 'Waiter Pentest',
            'email' => 'waiter.pentest@local.test',
            'role' => 'waiter',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $category = Category::create(['name' => 'Pentest Coffee']);
        $this->product = Product::create([
            'category_id' => $category->id,
            'name' => 'Espresso',
            'price' => 20000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->table = CafeTable::create([
            'table_number' => 'Meja 99',
            'qr_code' => 'table-99',
            'status' => 'available',
            'calling_waiter' => false,
        ]);
    }

    public function test_session_fixation_protection_regenerates_session_id_on_login(): void
    {
        $this->get('/login')->assertStatus(200);
        $preLoginSessionId = session()->getId();

        $response = $this->post('/login', [
            'email' => 'owner.pentest@local.test',
            'password' => 'StrongPass123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($this->owner);
        $this->assertNotEquals($preLoginSessionId, session()->getId());
    }

    public function test_session_invalidation_after_logout_blocks_subsequent_access(): void
    {
        $this->actingAs($this->cashier);
        $oldSessionId = session()->getId();

        $this->post('/logout')->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertNotEquals($oldSessionId, session()->getId());

        $this->get('/dashboard/pos')->assertRedirect(route('login'));
        $this->getJson('/api/orders')->assertStatus(401);
    }

    public function test_login_brute_force_cannot_be_bypassed_by_case_or_whitespace(): void
    {
        $variants = [
            'cashier.pentest@local.test',
            'CASHIER.PENTEST@local.test',
            ' cashier.pentest@local.test ',
            'Cashier.Pentest@LOCAL.test',
            'cashier.pentest@local.test',
        ];

        foreach ($variants as $email) {
            $this->post('/login', [
                'email' => $email,
                'password' => 'WrongPassword!',
            ])->assertSessionHasErrors('email');
        }

        // 6th attempt must be rate-limited (429)
        $this->post('/login', [
            'email' => 'cashier.pentest@local.test',
            'password' => 'StrongPass123!',
        ])->assertStatus(429);

        $this->assertGuest();
    }

    public function test_unauthenticated_access_to_all_protected_routes_is_blocked(): void
    {
        $webRoutes = [
            '/dashboard',
            '/dashboard/pos',
            '/dashboard/kds',
            '/dashboard/waiter',
            '/dashboard/tables',
            '/dashboard/products',
            '/dashboard/reports',
            '/dashboard/users',
        ];

        foreach ($webRoutes as $route) {
            $this->get($route)->assertRedirect(route('login'));
        }

        $this->getJson('/api/dashboard')->assertStatus(401);
        $this->getJson('/api/orders')->assertStatus(401);
        $this->getJson('/api/users')->assertStatus(401);
        $this->getJson('/api/reports')->assertStatus(401);
        $this->postJson('/api/orders', [])->assertStatus(401);
    }

    public function test_vertical_privilege_escalation_from_cashier_kitchen_waiter_to_owner_fails(): void
    {
        $ownerOnlyWebRoutes = ['/dashboard', '/dashboard/tables', '/dashboard/products', '/dashboard/reports', '/dashboard/users'];

        foreach ([$this->cashier, $this->kitchen, $this->waiter] as $staff) {
            foreach ($ownerOnlyWebRoutes as $route) {
                $this->actingAs($staff)->get($route)->assertRedirect($staff->homeRoute());
            }

            $this->actingAs($staff)->getJson('/api/dashboard')->assertStatus(403);
            $this->actingAs($staff)->getJson('/api/users')->assertStatus(403);
            $this->actingAs($staff)->postJson('/api/users', [
                'fullname' => 'Rogue Admin',
                'email' => 'rogue@local.test',
                'password' => 'Password123!',
                'role' => 'owner',
            ])->assertStatus(403);
            $this->actingAs($staff)->getJson('/api/reports')->assertStatus(403);
            $this->actingAs($staff)->postJson('/api/tables', ['table_number' => 'Meja Hack'])->assertStatus(403);
            $this->actingAs($staff)->postJson('/api/products', ['name' => 'Hack', 'price' => 1000, 'stock' => 1])->assertStatus(403);
        }
    }

    public function test_horizontal_privilege_escalation_and_role_tampering_are_blocked(): void
    {
        // Cashier tries to elevate themselves or alter waiter's profile
        $this->actingAs($this->cashier)->putJson("/api/users/{$this->cashier->id}", [
            'fullname' => 'Cashier Escalated',
            'role' => 'owner',
        ])->assertStatus(403);

        $this->actingAs($this->cashier)->putJson("/api/users/{$this->waiter->id}", [
            'fullname' => 'Hacked Waiter',
            'role' => 'owner',
        ])->assertStatus(403);

        $this->actingAs($this->waiter)->deleteJson("/api/users/{$this->cashier->id}")->assertStatus(403);

        $this->assertEquals('cashier', $this->cashier->fresh()->role);
        $this->assertEquals('waiter', $this->waiter->fresh()->role);

        // Owner cannot demote or delete themselves
        $this->actingAs($this->owner)->putJson("/api/users/{$this->owner->id}", [
            'fullname' => 'Owner Self Demote',
            'role' => 'cashier',
        ])->assertStatus(422);

        $this->actingAs($this->owner)->deleteJson("/api/users/{$this->owner->id}")->assertStatus(403);
    }

    public function test_owner_password_or_role_change_invalidates_target_user_sessions(): void
    {
        DB::table('sessions')->insert([
            'id' => 'fake-session-id-for-cashier',
            'user_id' => $this->cashier->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('{}'),
            'last_activity' => time(),
        ]);

        $this->actingAs($this->owner)->putJson("/api/users/{$this->cashier->id}", [
            'fullname' => 'Cashier Pentest',
            'role' => 'waiter',
            'password' => 'NewRotatedPass123!',
        ])->assertStatus(200);

        $this->assertDatabaseMissing('sessions', ['user_id' => $this->cashier->id]);
        $this->assertEquals('waiter', $this->cashier->fresh()->role);
    }

    public function test_gates_and_policies_enforce_strict_role_boundaries(): void
    {
        $unpaidOrder = Order::create([
            'invoice_number' => 'INV-PENTEST-1',
            'table_id' => $this->table->id,
            'customer_name' => 'Guest',
            'subtotal' => 20000,
            'tax' => 2000,
            'total' => 22000,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'order_status' => 'new',
            'is_continued' => false,
        ]);

        $this->assertTrue(Gate::forUser($this->owner)->allows('manage-users'));
        $this->assertFalse(Gate::forUser($this->cashier)->allows('manage-users'));
        $this->assertTrue(Gate::forUser($this->cashier)->allows('operate-pos'));
        $this->assertFalse(Gate::forUser($this->kitchen)->allows('operate-pos'));
        $this->assertTrue(Gate::forUser($this->waiter)->allows('confirmPayment', $unpaidOrder));
        $this->assertFalse(Gate::forUser($this->kitchen)->allows('confirmPayment', $unpaidOrder));
        $this->assertFalse(Gate::forUser($this->kitchen)->allows('updateKitchenStatus', $unpaidOrder));
    }

    public function test_password_reset_endpoints_are_not_exposed(): void
    {
        $this->get('/forgot-password')->assertStatus(404);
        $this->post('/forgot-password', ['email' => 'owner.pentest@local.test'])->assertStatus(404);
        $this->post('/reset-password', ['token' => 'fake', 'email' => 'owner.pentest@local.test'])->assertStatus(404);
    }
}

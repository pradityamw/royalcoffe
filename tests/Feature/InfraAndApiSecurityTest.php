<?php

namespace Tests\Feature;

use App\Models\CafeTable;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class InfraAndApiSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::create([
            'fullname' => 'Owner Infra',
            'email' => 'owner.infra@local.test',
            'role' => 'owner',
            'password' => Hash::make('StrongPass123!'),
        ]);
    }

    public function test_csp_and_all_security_headers_are_present(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->assertHeader('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        $csp = $response->headers->get('Content-Security-Policy');
        $this->assertNotNull($csp);
        $this->assertStringContainsString("frame-ancestors 'self'", $csp);
        $this->assertStringContainsString("object-src 'none'", $csp);
    }

    public function test_sensitive_paths_return_404_or_403_through_application_router(): void
    {
        $this->assertTrue(in_array($this->get('/.env')->status(), [403, 404], true));
        $this->assertTrue(in_array($this->get('/.git/HEAD')->status(), [403, 404], true));
        $this->assertTrue(in_array($this->get('/storage/logs/laravel.log')->status(), [403, 404], true));
    }

    public function test_http_method_restrictions_return_405(): void
    {
        $this->actingAs($this->owner)->deleteJson('/api/orders')->assertStatus(405);
        $this->actingAs($this->owner)->putJson('/api/reports')->assertStatus(405);
    }

    public function test_blade_js_from_escapes_script_tag_breakout_xss(): void
    {
        $cat = Category::create(['name' => 'XSS Category']);
        Product::create([
            'category_id' => $cat->id,
            'name' => '</script><script>alert(1)</script>',
            'price' => 15000,
            'stock' => 5,
            'is_active' => true,
        ]);
        CafeTable::create([
            'table_number' => 'Meja XSS',
            'qr_code' => 'table-xss',
            'status' => 'available',
            'calling_waiter' => false,
        ]);

        $response = $this->get('/order/table-xss');
        $response->assertStatus(200);
        // Must NOT contain raw unescaped </script><script>alert(1)</script>
        $response->assertDontSee('</script><script>alert(1)</script>', false);
    }
}

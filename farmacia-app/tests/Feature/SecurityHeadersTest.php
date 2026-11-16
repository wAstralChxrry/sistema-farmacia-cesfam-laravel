<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_and_authenticated_pages_send_security_headers(): void
    {
        $response = $this->get('/login')->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        preg_match("/'nonce-([^']+)'/", $response->headers->get('Content-Security-Policy'), $loginNonce);
        $this->assertNotEmpty($loginNonce[1] ?? null);
        $response->assertSee('nonce="'.$loginNonce[1].'"', false);
        $dashboard = $this->actingAs(User::factory()->create(['role' => UserRole::Administrador]))->get('/dashboard')
            ->assertOk()->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $policy = $dashboard->headers->get('Content-Security-Policy');
        preg_match("/'nonce-([^']+)'/", $policy, $nonce);
        $this->assertNotEmpty($nonce[1] ?? null);
        $this->assertNotSame($loginNonce[1], $nonce[1]);
        $dashboard->assertSee('nonce="'.$nonce[1].'"', false);
        $this->assertStringNotContainsString("script-src 'self' 'unsafe-inline'", $policy);
    }
}

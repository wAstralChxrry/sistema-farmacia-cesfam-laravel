<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_profile_routes_are_not_exposed(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/profile')->assertNotFound();
        $this->patch('/profile', ['name' => 'Prueba'])->assertNotFound();
        $this->delete('/profile', ['password' => 'password'])->assertNotFound();
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }
}

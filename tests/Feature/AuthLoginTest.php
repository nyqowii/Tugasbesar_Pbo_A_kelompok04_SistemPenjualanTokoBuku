<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_returns_token_for_valid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $response = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
            'device_name' => 'test-device',
        ]);

        $response
            ->assertOk()
            ->assertJsonPath('data.user.email', 'admin@example.com')
            ->assertJsonStructure([
                'data' => [
                    'user',
                    'token',
                ],
            ]);

        $this->assertDatabaseHas('personal_access_tokens', [
            'tokenable_type' => User::class,
            'tokenable_id' => $user->id,
            'name' => 'test-device',
        ]);
    }

    public function test_login_accepts_admin_username_and_returns_token(): void
    {
        config([
            'admin.name' => 'Administrator',
            'admin.username' => 'haikall46',
            'admin.email' => 'haikal@example.com',
            'admin.password' => 'a-strong-local-password',
        ]);
        $this->seed(AdminUserSeeder::class);

        $this->postJson('/api/login', [
            'username' => 'haikall46',
            'password' => 'a-strong-local-password',
            'device_name' => 'thunder-client',
        ])
            ->assertOk()
            ->assertJsonPath('data.user.username', 'haikall46')
            ->assertJsonPath('data.user.email', 'haikal@example.com')
            ->assertJsonStructure(['data' => ['token']]);
    }

    public function test_login_rejects_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'wrong-password',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['email']);
    }

    public function test_protected_api_rejects_requests_without_a_token(): void
    {
        $this->getJson('/api/buku/get')
            ->assertUnauthorized();
    }

    public function test_login_token_authenticates_protected_api_requests(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $token = $this->postJson('/api/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertOk()->json('data.token');

        $this->withToken($token)
            ->getJson('/api/buku/get')
            ->assertOk();
    }

    public function test_login_requires_username_or_email_and_password(): void
    {
        $this->postJson('/api/login', [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['username', 'email', 'password']);
    }

    public function test_logout_revokes_current_token(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test-device');

        $this->withToken($token->plainTextToken)
            ->postJson('/api/logout')
            ->assertOk()
            ->assertJsonPath('message', 'Logout berhasil');

        $this->assertDatabaseMissing('personal_access_tokens', [
            'id' => $token->accessToken->id,
        ]);
    }
}

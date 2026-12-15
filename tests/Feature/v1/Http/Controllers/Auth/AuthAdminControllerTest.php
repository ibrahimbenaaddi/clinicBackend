<?php

namespace Tests\Feature\v1\Http\Controllers\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAdminControllerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/admin';
    private const URL_LOGIN = self::URL . '/login';
    private const URL_LOGOUT = self::URL . '/logout';
    private const URL_PROTECTED = self::URL . '/doctors';
    private const PASSWORD = 'password';
    private const THROTTLE_LIMIT = 6;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
    }
    // i split this bc the setUp() call on each test some function not need this
    private function getNonAdmin(): User
    {
        return User::factory()->create(['role' => 'patient']);
    }

    private function getAdminToken(): string
    {
        return $this->admin->createToken('adminToken', ['admin'])->plainTextToken;
    }

    private function getNonAdminToken(): string
    {
        return $this->getNonAdmin()->createToken('adminToken', ['admin'])->plainTextToken;
    }

    private function loginPayload(array $overrides = []): array
    {
        $payload = [
            'email' => $this->admin->email,
            'password' => self::PASSWORD,
        ];
        return array_merge($payload, $overrides);
    }
    // Happy paths
    public function test_admin_can_login(): void
    {
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $response->assertStatus(200);
        $response->assertJsonPath('data.user.id', $this->admin->user_id);
        $response->assertExactJsonStructure([
            'status',
            'message',
            'data' => [
                'user',
                'token',
            ],
        ]);
    }

    public function test_admin_token_can_access_protected_route(): void
    {

        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $token = $response->json('data.token');

        $response = $this->withToken($token)->getJson(self::URL_PROTECTED);
        $response->assertStatus(200);
    }

    public function test_login_can_be_throttled(): void
    {
        for ($i = 0; $i < self::THROTTLE_LIMIT; $i++) {
            $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
            $response->assertStatus(200);
        }

        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $response->assertStatus(429);
    }

    public function test_admin_can_logout(): void
    {
        $response = $this->withToken($this->getAdminToken())->postJson(self::URL_LOGOUT);
        $response->assertStatus(200);
    }
    // Sad paths
    public function test_admin_cannot_login_with_wrong_email(): void
    {
        $incorrectPayload = ['email' => 'notCorrectEmail@email.com'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($incorrectPayload));
        $response->assertStatus(401);
    }

    public function test_admin_cannot_login_with_wrong_password(): void
    {
        $incorrectPayload = ['password' => 'wrongPassword'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($incorrectPayload));
        $response->assertStatus(401);
    }

    public function test_admin_cannot_login_with_email_and_password_missing(): void
    {
        $response = $this->postJson(self::URL_LOGIN);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_admin_cannot_login_with_invalid_email(): void
    {
        $incorrectPayload = ['email' => 'invalid email'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($incorrectPayload));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('email');
    }

    public function test_not_admin_cannot_login(): void
    {
        $correctPayload = ['email' => $this->getNonAdmin()->email]; // same password used in Factory
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($correctPayload));
        $response->assertStatus(401);
    }

    public function test_admin_cannot_logout_with_token_missing(): void
    {
        $response = $this->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }

    public function test_not_admin_cannot_logout(): void
    {
        $response = $this->withToken($this->getNonAdminToken())->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }
}

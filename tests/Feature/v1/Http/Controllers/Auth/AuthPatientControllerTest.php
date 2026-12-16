<?php

namespace Tests\Feature\v1\Http\Controllers\Auth;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPatientControllerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/patients';
    private const URL_REGISTER = self::URL . '/register';
    private const URL_LOGIN = self::URL . '/login';
    private const URL_LOGOUT = self::URL . '/logout';
    private const URL_PROTECTED = self::URL . '/doctors';
    private const PASSWORD = 'password';
    private const THROTTLE_LIMIT = 5;


    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();
        $this->patient = Patient::factory()->forUser(['role' => 'patient'])->create();
    }

    private function registerPayload(array $overrides = []): array
    {
        $userPayload = User::factory()->make()->toArray();
        $patientPayload = Patient::factory()->make()->toArray();
        $passwordPayload = [
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
        return array_merge($userPayload, $patientPayload, $passwordPayload, $overrides);
    }

    private function loginPayload(array $overrides = []): array
    {
        $payload = [
            'email' => $this->patient->user->email,
            'password' => self::PASSWORD,
        ];
        return array_merge($payload, $overrides);
    }

    private function getPatientToken(): string
    {
        return $this->patient->createToken('patientToken', ['patient'])->plainTextToken;
    }

    private function getNonPatient(): User
    {
        return User::factory()->create(['role' => 'doctor']);
    }
    // Happy paths
    public function test_patient_can_register(): void
    {
        $response = $this->postJson(self::URL_REGISTER, $this->registerPayload());
        $response->assertStatus(200);

        $patient = $response->json('data.user');

        $this->assertDatabaseHas('users', [
            'user_id' => $patient['id'],
            'email' => $patient['email'],
            'firstname' => $patient['firstname'],
            'lastname' => $patient['lastname'],
        ]);
        $this->assertDatabaseHas('patients', [
            'patient_id' => $patient['id'],
            'date_birth' => $patient['date_birth'],
            'phone' => $patient['phone'],
            'address' => $patient['address'],
            'insurance_info' => $patient['insurance_info'],
        ]);
    }

    public function test_registerd_patient_can_access_protected_route(): void
    {
        $response = $this->postJson(self::URL_REGISTER, $this->registerPayload());
        $token = $response->json('data.token');

        $response = $this->withToken($token)->getJson(self::URL_PROTECTED);
        $response->assertStatus(200);
    }

    public function test_register_can_be_throttled(): void
    {
        for ($i = 0; $i < self::THROTTLE_LIMIT; $i++) {
            $response = $this->postJson(self::URL_REGISTER, $this->registerPayload());
            $response->assertStatus(200);
        }

        $response = $this->postJson(self::URL_REGISTER, $this->registerPayload());
        $response->assertStatus(429);
    }
    // login
    public function test_patient_can_login(): void
    {
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $response->assertStatus(200);
        $response->assertJsonPath('data.user.id', $this->patient->patient_id);
        $response->assertExactJsonStructure([
            'status',
            'message',
            'data' => [
                'user',
                'token',
            ],
        ]);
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

    public function test_login_patient_can_access_protected_route(): void
    {
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $token = $response->json('data.token');

        $response = $this->withToken($token)->getJson(self::URL_PROTECTED);
        $response->assertStatus(200);
    }

    public function test_patient_can_logout(): void
    {
        $response = $this->withToken($this->getPatientToken())->postJson(self::URL_LOGOUT);
        $response->assertStatus(200);
    }
    // Sad Paths
    public function test_patient_cannot_login_with_wrong_email(): void
    {
        $wrongEmail = ['email' => 'wrongEmail@email.com'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($wrongEmail));
        $response->assertStatus(401);
    }

    public function test_patient_cannot_login_with_wrong_password(): void
    {
        $wrongPassword = ['password' => 'wrong password'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($wrongPassword));
        $response->assertStatus(401);
    }

    public function test_patient_cannot_login_with_email_and_password_missing(): void
    {
        $response = $this->postJson(self::URL_LOGIN);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_patient_cannot_login_with_invalid_email(): void
    {
        $invalidEmail = ['email' => 'invalid email'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($invalidEmail));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('email');
    }

    public function test_non_patient_cannot_login(): void
    {
        $nonPatientEmail = ['email' => $this->getNonPatient()->email];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($nonPatientEmail));
        $response->assertStatus(401);
    }

    public function test_patient_cannot_logout__when_token_missing(): void
    {
        $response = $this->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }

    public function test_non_patient_cannot_logout(): void
    {
        $token = $this->getNonPatient()->createToken('nonPatient')->plainTextToken;
        $response = $this->withToken($token)->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }
}

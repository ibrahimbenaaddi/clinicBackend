<?php

namespace Tests\Feature\v1\Http\Controllers\Auth;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthDoctorControllerTest extends TestCase
{
    use RefreshDatabase;

    private const URL = '/api/v1/doctors';
    private const URL_REGISTER = self::URL . '/register';
    private const URL_LOGIN = self::URL . '/login';
    private const URL_LOGOUT = self::URL . '/logout';
    private const URL_PROTECTED = self::URL . '/patients';
    private const PASSWORD = 'password';
    private const THROTTLE_LIMIT = 5;


    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
    }

    private function registerPayload(array $overrides = []): array
    {
        $userPayload = User::factory()->make()->toArray();
        $doctorPayload = Doctor::factory()->make()->toArray();
        $passwordPayload = [
            'password' => self::PASSWORD,
            'password_confirmation' => self::PASSWORD,
        ];
        return array_merge($userPayload, $doctorPayload, $passwordPayload, $overrides);
    }

    private function loginPayload(array $overrides = []): array
    {
        $payload = [
            'email' => $this->doctor->user->email,
            'password' => self::PASSWORD,
        ];
        return array_merge($payload, $overrides);
    }

    private function getDoctorToken(): string
    {
        return $this->doctor->createToken('doctorToken', ['doctor'])->plainTextToken;
    }

    private function getNonDoctor(): User
    {
        return User::factory()->create(['role' => 'patient']);
    }
    // Happy paths
    public function test_doctor_can_register(): void
    {
        $response = $this->postJson(self::URL_REGISTER, $this->registerPayload());
        $response->assertStatus(200);

        $doctor = $response->json('data.user');

        $this->assertDatabaseHas('users', [
            'user_id' => $doctor['id'],
            'email' => $doctor['email'],
            'firstname' => $doctor['firstname'],
            'lastname' => $doctor['lastname'],
        ]);
        $this->assertDatabaseHas('doctors', [
            'doctor_id' => $doctor['id'],
            'specialization' => $doctor['specialization'],
            'phone' => $doctor['phone'],
            'license_number' => $doctor['license_number'],
        ]);
    }

    public function test_registerd_doctor_can_access_protected_route(): void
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
    public function test_doctor_can_login(): void
    {
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $response->assertStatus(200);
        $response->assertJsonPath('data.user.id', $this->doctor->doctor_id);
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

    public function test_login_doctor_can_access_protected_route(): void
    {
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload());
        $token = $response->json('data.token');

        $response = $this->withToken($token)->getJson(self::URL_PROTECTED);
        $response->assertStatus(200);
    }

    public function test_doctor_can_logout(): void
    {
        $response = $this->withToken($this->getDoctorToken())->postJson(self::URL_LOGOUT);
        $response->assertStatus(200);
    }
    // Sad Paths
    public function test_doctor_cannot_login_with_wrong_email(): void
    {
        $wrongEmail = ['email' => 'wrongEmail@email.com'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($wrongEmail));
        $response->assertStatus(401);
    }

    public function test_doctor_cannot_login_with_wrong_password(): void
    {
        $wrongPassword = ['password' => 'wrong password'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($wrongPassword));
        $response->assertStatus(401);
    }

    public function test_doctor_cannot_login_with_email_and_password_missing(): void
    {
        $response = $this->postJson(self::URL_LOGIN);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['email', 'password']);
    }

    public function test_doctor_cannot_login_with_invalid_email(): void
    {
        $invalidEmail = ['email' => 'invalid email'];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($invalidEmail));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('email');
    }

    public function test_non_doctor_cannot_login(): void
    {
        $nonDoctorEmail = ['email' => $this->getNonDoctor()->email];
        $response = $this->postJson(self::URL_LOGIN, $this->loginPayload($nonDoctorEmail));
        $response->assertStatus(401);
    }

    public function test_doctor_cannot_logout__when_token_missing(): void
    {
        $response = $this->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }

    public function test_non_doctor_cannot_logout(): void
    {
        $token = $this->getNonDoctor()->createToken('nonDoctor')->plainTextToken;
        $response = $this->withToken($token)->postJson(self::URL_LOGOUT);
        $response->assertStatus(401);
    }
}

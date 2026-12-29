<?php

namespace Tests\Feature\v1\Http\Requests;

use App\Http\Requests\StoreDoctorRequest;
use App\Models\Doctor;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;

class StoreDoctorRequestTest extends TestCase
{
    private StoreDoctorRequest $request;
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new StoreDoctorRequest();
    }

    private function validatedData(array $overrides = []): array
    {
        return array_merge(
            [
                'firstname' => 'John',
                'lastname' => 'Doe',
                'email' => 'john.doe@example.com',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
                'specialization' => 'cardiology',
                'license_number' => 'MED-2026-001',
                'phone' => '+212612345678',
            ],
            $overrides
        );
    }

    private function inputsFailedValidation(string $key): array
    {
        $invalid = 123456789;
        $invalidData = [
            'firstname.invalid' => ['firstname' => $invalid],
            'firstname.max' => ['firstname' => Str::random(61)],
            'firstname.min' => ['firstname' => Str::random(2)],
            'lastname.invalid' => ['lastname' => $invalid],
            'lastname.max' => ['lastname' => Str::random(61)],
            'lastname.min' => ['lastname' => Str::random(2)],
            'email.invalid' => ['email' => $invalid],
            'email.unique' => ['email' => User::factory()->create(['role' => 'doctor'])->email],
            'password.invalid' => ['password' => $invalid],
            'password.min' => ['password' => Str::random(7)],
            'password_confirmation' => ['password_confirmation' => Str::random(8)],
            'specialization.invalid' => ['specialization' => $invalid],
            'specialization.not_in' => ['specialization' => Str::random(20)],
            'license_number.invalid' => ['license_number' => $invalid],
            'license_number.unique' => ['license_number' => Doctor::factory()->forUser(['role' => 'doctor'])->create()->license_number],
            'phone.invalid' => ['phone' => $invalid],
        ];
        return $invalidData[$key];
    }

    private function assertFailedValidation(string $input, string $key): void
    {
        $validator = Validator::make($this->validatedData($this->inputsFailedValidation($key)), $this->request->rules());
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey($input, $validator->errors()->toArray());
    }
    // Happy path
    public function test_all_rules_valid(): void
    {
        $validator = Validator::make($this->validatedData(), $this->request->rules());
        $this->assertTrue($validator->passes());
    }
    // Sad Paths
    public function test_all_fields_missing(): void
    {
        $validator = Validator::make([], $this->request->rules());
        $this->assertTrue($validator->fails());
    }

    public function test_firstname_invalid_value(): void
    {
        $this->assertFailedValidation('firstname', 'firstname.invalid');
    }

    public function test_firstname_max_value(): void
    {
        $this->assertFailedValidation('firstname', 'firstname.max');
    }

    public function test_firstname_min_value(): void
    {
        $this->assertFailedValidation('firstname', 'firstname.min');
    }

    public function test_lastname_invalid_value(): void
    {
        $this->assertFailedValidation('lastname', 'lastname.invalid');
    }

    public function test_lastname_max_value(): void
    {
        $this->assertFailedValidation('lastname', 'lastname.max');
    }

    public function test_lastname_min_value(): void
    {
        $this->assertFailedValidation('lastname', 'lastname.min');
    }

    public function test_email_invalid_value(): void
    {
        $this->assertFailedValidation('email', 'email.invalid');
    }

    public function test_email_unique_value(): void
    {
        $this->assertFailedValidation('email', 'email.unique');
    }

    public function test_password_invalid_value(): void
    {
        $this->assertFailedValidation('password', 'password.invalid');
    }

    public function test_password_min_value(): void
    {
        $this->assertFailedValidation('password', 'password.min');
    }

    public function test_password_confirmation_value(): void
    {
        $this->assertFailedValidation('password', 'password_confirmation');
    }

    public function test_specialization_invalid_value(): void
    {
        $this->assertFailedValidation('specialization', 'specialization.invalid');
    }

    public function test_specialization_not_in_value(): void
    {
        $this->assertFailedValidation('specialization', 'specialization.not_in');
    }

    public function test_license_number_invalid_value(): void
    {
        $this->assertFailedValidation('license_number', 'license_number.invalid');
    }

    public function test_license_number_unique_value(): void
    {
        $this->assertFailedValidation('license_number', 'license_number.unique');
    }

    public function test_phone_invalid_value(): void
    {
        $this->assertFailedValidation('phone', 'phone.invalid');
    }
}

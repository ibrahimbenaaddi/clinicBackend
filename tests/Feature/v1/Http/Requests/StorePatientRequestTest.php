<?php

namespace Tests\Feature\v1\Http\Requests;

use App\Http\Requests\StorePatientRequest;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Tests\TestCase;


class StorePatientRequestTest extends TestCase
{
    private StorePatientRequest $request;
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new StorePatientRequest();
    }
    private function validatedData(array $overrides = []): array
    {
        return array_merge(
            [
                'firstname' => 'alex',
                'lastname' => 'alex',
                'email' => 'alex@example.com',
                'password' => 'SecurePass123',
                'password_confirmation' => 'SecurePass123',
                'date_birth' => '1998-05-15',
                'address' => '123 Avenue Hassan II, Rabat, Morocco',
                'phone' => '+212612345678',
                'insurance_info' => 'CNOPS - Policy Number: TEST123456',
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
            'email.unique' => ['email' => User::factory()->create(['role' => 'patient'])->email],
            'password.invalid' => ['password' => $invalid],
            'password.min' => ['password' => Str::random(7)],
            'password_confirmation' => ['password_confirmation' => Str::random(8)],
            'date_birth.invalid' => ['date_birth' => $invalid],
            'date_birth.before' => ['date_birth' => now()->addYear()->format('Y-m-d')],
            'date_birth.after' => ['date_birth' => '1899-01-01'],
            'address.invalid' => ['address' => $invalid],
            'address.max' => ['address' => Str::random(256)],
            'phone.invalid' => ['phone' => $invalid],
            'insurance_info.invalid' => ['insurance_info' => $invalid],
            'insurance_info.max' => ['insurance_info' => Str::random(256)],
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

    public function test_date_birth_invalid_value(): void
    {
        $this->assertFailedValidation('date_birth', 'date_birth.invalid');
    }

    public function test_date_birth_before_value(): void
    {
        $this->assertFailedValidation('date_birth', 'date_birth.before');
    }

    public function test_date_birth_after_value(): void
    {
        $this->assertFailedValidation('date_birth', 'date_birth.after');
    }

    public function test_address_invalid_value(): void
    {
        $this->assertFailedValidation('address', 'address.invalid');
    }

    public function test_address_max_value(): void
    {
        $this->assertFailedValidation('address', 'address.max');
    }

    public function test_phone_invalid_value(): void
    {
        $this->assertFailedValidation('phone', 'phone.invalid');
    }

    public function test_insurance_info_invalid_value(): void
    {
        $this->assertFailedValidation('insurance_info', 'insurance_info.invalid');
    }

    public function test_insurance_info_max_value(): void
    {
        $this->assertFailedValidation('insurance_info', 'insurance_info.max');
    }
}

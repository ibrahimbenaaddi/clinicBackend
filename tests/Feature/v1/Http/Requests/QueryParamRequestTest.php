<?php

namespace Tests\Feature\v1\Http\Requests;

use App\Http\Requests\QueryParamRequest;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class QueryParamRequestTest extends TestCase
{
    private QueryParamRequest $request;
    protected function setUp(): void
    {
        parent::setUp();
        $this->request = new QueryParamRequest();
    }

    private function validatedData(array $overrides = []): array
    {
        return array_merge(
            [
                'search'         => 'routine checkup',
                'status'         => 'confirmed',
                'date'           => '2026-12-28',
                'from'           => '2026-12-01',
                'to'             => '2026-12-31',
                'specialization' => 'Cardiology',
                'payment_method' => 'credit_card',
                'max_amount'     => 500.00,
                'min_amount'     => 50.00,
                'diagnosis_code' => 'J06.9',
                'page'           => 1,
            ],
            $overrides
        );
    }

    private function inputsFailedValidation(string $key): array
    {
        $invalid = 123456789;
        $invalidData = [
            'search.invalid' => ['search' => $invalid],
            'search.max' => ['search' => Str::random(256)],
            'status.invalid' => ['status' => $invalid],
            'status.max' => ['status' => Str::random(51)],
            'date.invalid' => ['date' => 'invalid date'],
            'from.invalid' => ['from' => 'invalid date'],
            'to.invalid' => ['to' => 'invalid date'],
            'specialization.invalid' => ['specialization' => $invalid],
            'specialization.max' => ['specialization' => Str::random(101)],
            'payment_method.invalid' => ['payment_method' => $invalid],
            'payment_method.max' => ['payment_method' => Str::random(51)],
            'max_amount.min' => ['max_amount' => -100],
            'min_amount.min' => ['min_amount' => -100],
            'diagnosis_code.invalid' => ['diagnosis_code' => $invalid],
            'diagnosis_code.max' => ['diagnosis_code' => Str::random(51)],
            'page.invalid' => ['page' => 'invalid page number'],
            'page.min' => ['page' => 0],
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
    public function test_search_invalid_value(): void
    {
        $this->assertFailedValidation('search', 'search.invalid');
    }

    public function test_search_max_value(): void
    {
        $this->assertFailedValidation('search', 'search.max');
    }

    public function test_status_invalid_value(): void
    {
        $this->assertFailedValidation('status', 'status.invalid');
    }

    public function test_status_max_value(): void
    {
        $this->assertFailedValidation('status', 'status.max');
    }

    public function test_specialization_invalid_value(): void
    {
        $this->assertFailedValidation('specialization', 'specialization.invalid');
    }

    public function test_specialization_max_value(): void
    {
        $this->assertFailedValidation('specialization', 'specialization.max');
    }

    public function test_payment_method_invalid_value(): void
    {
        $this->assertFailedValidation('payment_method', 'payment_method.invalid');
    }

    public function test_payment_method_max_value(): void
    {
        $this->assertFailedValidation('payment_method', 'payment_method.max');
    }

    public function test_diagnosis_code_invalid_value(): void
    {
        $this->assertFailedValidation('diagnosis_code', 'diagnosis_code.invalid');
    }

    public function test_diagnosis_code_max_value(): void
    {
        $this->assertFailedValidation('diagnosis_code', 'diagnosis_code.max');
    }

    public function test_page_invalid_value(): void
    {
        $this->assertFailedValidation('page', 'page.invalid');
    }

    public function test_page_min_value(): void
    {
        $this->assertFailedValidation('page', 'page.min');
    }

    public function test_max_amount_min_value(): void
    {
        $this->assertFailedValidation('max_amount', 'max_amount.min');
    }

    public function test_min_amount_min_value(): void
    {
        $this->assertFailedValidation('min_amount', 'min_amount.min');
    }

    public function test_date_invalid_value(): void
    {
        $this->assertFailedValidation('date', 'date.invalid');
    }

    public function test_from_invalid_value(): void
    {
        $this->assertFailedValidation('from', 'from.invalid');
    }

    public function test_to_invalid_value(): void
    {
        $this->assertFailedValidation('to', 'to.invalid');
    }
}

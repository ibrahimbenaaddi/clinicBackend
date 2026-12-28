<?php

namespace Tests\Feature\v1\Http\Middleware;

use App\Models\Patient;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class isPatientTest extends TestCase
{
    use RefreshDatabase;

    private const URL = "/api/v1/patients/doctors";
    private const ROLE = ['role' => 'patient'];
    private const NAME_TOKEN = 'patientToken';
    private const RESPONSE = ['status' => false, 'message' => 'Unauthenticated.'];
    private string $token;

    protected function setUp(): void
    {
        parent::setUp();

        $this->token = Patient::factory()->forUser(self::ROLE)->create()->createToken(self::NAME_TOKEN, ['patient'])->plainTextToken;
    }

    private function assertUnauthenticatedResponse(TestResponse $response): void
    {
        $response->assertStatus(401);
        $this->assertEquals(self::RESPONSE, $response->json());
    }
    // Happy Path
    public function test_it_allows_valid_request(): void
    {
        $response = $this->withToken($this->token)->getJson(self::URL);
        $response->assertStatus(200);
    }
    // Sad Paths
    public function test_it_blocks_with_401_json_response_missing_token(): void
    {
        $response = $this->getJson(self::URL);
        $this->assertUnauthenticatedResponse($response);
    }

    public function test_it_blocks_with_401_json_response_invalid_token(): void
    {
        $response = $this->withToken('invalidToken')->getJson(self::URL);
        $this->assertUnauthenticatedResponse($response);
    }

    public function test_it_blocks_with_401_json_response_valid_token_wrong_role(): void
    {
        $nonAdmin = Patient::factory()->forUser(['role' => 'doctor'])->create()->createToken('doctorToken', ['doctor'])->plainTextToken;
        $response = $this->withToken($nonAdmin)->getJson(self::URL);
        $this->assertUnauthenticatedResponse($response);
    }

    public function test_it_blocks_with_401_json_response_valid_token_wrong_ability(): void
    {
        $token = Patient::factory()->forUser(self::ROLE)->create()->createToken(self::NAME_TOKEN, ['doctor'])->plainTextToken;
        $response = $this->withToken($token)->getJson(self::URL);
        $this->assertUnauthenticatedResponse($response);
    }
}

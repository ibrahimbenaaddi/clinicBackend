<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class DoctorControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_ADMIN = ['admin'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const GUARD = null;
    private const URL_PATIENT = '/api/v1/patients/doctors/';
    private const URL_DOCTOR = '/api/v1/doctors/profile/';
    private const URL_ADMIN = '/api/v1/admin/doctors/';
    private const ROLE = ['role' => 'doctor'];
    private const DOCTORS_COUNT = 15;
    private const TABLE = 'doctors';
    private const INVALID_ID = 'invalid id';

    private Collection $doctors;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctors = Doctor::factory()->forUser(self::ROLE)->count(self::DOCTORS_COUNT)->create();
    }

    private function createPatient(): Patient
    {
        return Patient::factory()->forUser(['role' => 'patient'])->create();
    }

    private function createDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE)->create();
    }

    private function createAdmin(): User
    {
        return User::factory()->create(['role' => 'admin']);
    }
    // Happy Paths
    // Patient
    public function test_patient_can_retrieve_all_doctors(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $perPage = 10;
        $pages = 2;

        $firstPage = $this->getJson(self::URL_PATIENT . '?page=1');
        $secondPage = $this->getJson(self::URL_PATIENT . '?page=2');

        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::DOCTORS_COUNT);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::DOCTORS_COUNT);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $this->doctors->pluck('doctor_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, self::DOCTORS_COUNT);
    }

    public function test_patient_can_show_doctor(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);
        $doctor = $this->doctors->first();

        $response = $this->getJson(self::URL_PATIENT . $doctor->doctor_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $doctor->doctor_id,
            'email' => $doctor->user->email,
            'license_number' => $doctor->license_number,
        ]);

        $doctor = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'doctor_id' => $doctor['id'],
            'specialization' => $doctor['specialization'],
            'license_number' => $doctor['license_number'],
        ]);
    }
    // Doctor
    public function test_doctor_can_update_his_profile(): void
    {
        $doctor = $this->createDoctor();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);

        $updateData = ['phone' => '455-54545-454555-545'];

        $response = $this->patchJson(self::URL_DOCTOR . $doctor->doctor_id, $updateData);
        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $doctor->doctor_id,
            'email' => $doctor->user->email,
            'license_number' => $doctor->license_number,
            'phone' => $updateData['phone'],
        ]);

        $doctor = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'doctor_id' => $doctor['id'],
            'specialization' => $doctor['specialization'],
            'license_number' => $doctor['license_number'],
            'phone' => $updateData['phone'],
        ]);
    }
    // Admin
    public function test_admin_can_create_doctor(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $password = [
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
        $payload = array_merge(User::factory()->make()->toArray(), Doctor::factory()->make()->toArray(), $password);

        $response = $this->postJson(self::URL_ADMIN, $payload);
        $response->assertStatus(201);
        $response->assertJsonFragment([
            'firstname' => $payload['firstname'],
            'email' => $payload['email'],
            'license_number' => $payload['license_number'],
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'doctor_id' => $response->json('data.id'),
            'license_number' => $payload['license_number'],
        ]);
    }

    public function test_admin_can_delete_doctor(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $doctor = $this->createDoctor();

        $response = $this->deleteJson(self::URL_ADMIN . $doctor->doctor_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($doctor);
    }
    // Sad paths
    // Patient
    public function test_patient_cannot_show_doctor_doctorid_invalid(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . self::INVALID_ID);
        $response->assertStatus(404);
    }
    // Doctor
    public function test_doctor_cannot_update_his_profile_doctorid_missing(): void
    {
        Sanctum::actingAs($this->createDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR);
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_update_his_profile_doctorid_invalid(): void
    {
        Sanctum::actingAs($this->createDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR . self::INVALID_ID);
        $response->assertStatus(404);
    }
    // Admin
    public function test_admin_cannot_delete_doctor_doctorid_invalid(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $response = $this->deleteJson(self::URL_ADMIN . self::INVALID_ID);
        $response->assertStatus(404);
    }
}

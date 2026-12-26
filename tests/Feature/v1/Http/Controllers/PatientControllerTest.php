<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_ADMIN = ['admin'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const GUARD = null;
    private const URL_PATIENT = '/api/v1/patients/profile/';
    private const URL_DOCTOR = '/api/v1/doctors/patients/';
    private const URL_ADMIN = '/api/v1/admin/patients/';
    private const ROLE_ADMIN = ['role' => 'admin'];
    private const ROLE_DOCTOR = ['role' => 'doctor'];
    private const ROLE_PATIENT = ['role' => 'patient'];
    private const PATIENTS_COUNT = 15;
    private const TABLE = 'patients';
    private const INVALID_ID = 'invalid id';

    private Collection $patients;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patients = User::factory()->count(self::PATIENTS_COUNT)->state(self::ROLE_PATIENT)->hasPatient()->create();
        $this->admin = User::factory()->create(self::ROLE_ADMIN);
    }

    private function assertPagination(TestResponse $firstPage, TestResponse $secondPage, Collection $patients, string $primaryKey): void
    {
        $perPage = 10;
        $pages = 2;
        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::PATIENTS_COUNT);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::PATIENTS_COUNT);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $patients->pluck($primaryKey)->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    private function createPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createAnotherPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
    }

    private function createAnotherDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
    }

    public function getDotorPatients(Doctor $doctor): Collection
    {
        return Appointment::factory()->forDoctor($doctor)->count(self::PATIENTS_COUNT)->create();
    }
    // Happy Paths
    // Admin
    public function test_admin_can_retrieve_all_patients(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);

        $firstPage  = $this->getJson(self::URL_ADMIN . '?page=1');
        $secondPage = $this->getJson(self::URL_ADMIN . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $this->patients, 'user_id');
        $this->assertDatabaseCount(self::TABLE, self::PATIENTS_COUNT);
    }

    public function test_admin_create_patient(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $password = [
            'password' => 'password',
            'password_confirmation' => 'password',
        ];
        $payload = array_merge(User::factory()->make()->toArray(), Patient::factory()->make()->toArray(), $password);

        $response = $this->postJson(self::URL_ADMIN, $payload);
        $response->assertStatus(201);
        $response->assertJsonFragment([
            'firstname' => $payload['firstname'],
            'email' => $payload['email'],
            'insurance_info' => $payload['insurance_info'],
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'patient_id' => $response->json('data.id'),
            'insurance_info' => $payload['insurance_info'],
        ]);
    }

    public function test_admin_can_update_patient(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $patient = $this->patients->first(); // User Model
        $updateData = ['phone' => '455-54545-454555-545', 'insurance_info' => 'new insurance_info'];

        $response = $this->patchJson(self::URL_ADMIN . $patient->user_id, $updateData);
        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $patient->user_id,
            'email' => $patient->email,
            'phone' => $updateData['phone'],
            'insurance_info' => $updateData['insurance_info'],
        ]);

        $patient = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'patient_id' => $patient['id'],
            'insurance_info' => $updateData['insurance_info'],
            'phone' => $updateData['phone'],
        ]);
    }

    public function test_admin_can_delete_patient(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $patient = $this->patients->first(); // User Model


        $response = $this->deleteJson(self::URL_ADMIN . $patient->user_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($patient);
    }
    // Patient
    public function test_patient_can_show_his_profile(): void
    {
        $patient = $this->createPatient();
        Sanctum::actingAs($patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . $patient->patient_id);
        $response->assertStatus(200);

        $response->assertJsonFragment([
            'id' => $patient->patient_id,
            'email' => $patient->user->email,
            'phone' => $patient['phone'],
            'insurance_info' => $patient['insurance_info'],
        ]);

        $patient = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'patient_id' => $patient['id'],
            'insurance_info' => $patient['insurance_info'],
            'phone' => $patient['phone'],
        ]);
    }
    // Doctor
    public function test_doctor_can_retrieve_his_patients(): void
    {
        $doctor = $this->createDoctor();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);
        $patients = $this->getDotorPatients($doctor);

        $firstPage  = $this->getJson(self::URL_DOCTOR . '?page=1');
        $secondPage = $this->getJson(self::URL_DOCTOR . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $patients, 'patient_id');
    }
    // Sad Paths
    // Patient
    public function test_patient_cannot_show_his_profile_patientid_missing(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_his_profile_patientid_invalid(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_unowned_profile(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . $this->createPatient()->patient_id);
        $response->assertStatus(403);
    }

    public function test_patient_cannot_update_his_profile_patientid_missing(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->patchJson(self::URL_PATIENT);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_update_his_profile_patientid_invalid(): void
    {
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->patchJson(self::URL_PATIENT . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_update_unowned_profile(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->patchJson(self::URL_PATIENT . $this->createPatient()->patient_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_his_patient_patientid_invalid(): void
    {
        Sanctum::actingAs($this->createDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_show_unowned_patient(): void
    {
        Sanctum::actingAs($this->createAnotherdoctor(), self::ABILITY_DOCTOR, self::GUARD);
        $patient_id = $this->getDotorPatients($this->createDoctor())->first()->patient_id;

        $response = $this->getJson(self::URL_DOCTOR . $patient_id);
        $response->assertStatus(403);
    }
}

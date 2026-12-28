<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PrescriptionControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_ADMIN = ['admin'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const GUARD = null;
    private const URL_PATIENT = '/api/v1/patients/';
    private const URL_PATIENT_PRESCRIPTION = self::URL_PATIENT . 'prescriptions/';
    private const URL_DOCTOR = '/api/v1/doctors/';
    private const URL_DOCTOR_PRESCRIPTION = self::URL_DOCTOR . 'prescriptions/';
    private const URL_ADMIN = '/api/v1/admin/prescriptions/';
    private const ROLE_ADMIN = ['role' => 'admin'];
    private const ROLE_DOCTOR = ['role' => 'doctor'];
    private const ROLE_PATIENT = ['role' => 'patient'];
    private const PRESCRIPTIONS_COUNT = 15;
    private const TABLE = 'prescriptions';
    private const INVALID_ID = 'invalid id';

    private Collection $doctorPrescriptions;
    private Doctor $doctor;
    private Collection $patientPrescriptions;
    private Patient $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $this->doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        $this->doctorPrescriptions = Prescription::factory()->forDoctor($this->doctor)->count(self::PRESCRIPTIONS_COUNT)->create();
        $this->patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        $this->patientPrescriptions = Prescription::factory()->forPatient($this->patient)->count(self::PRESCRIPTIONS_COUNT)->create();
    }

    private function assertPagination(TestResponse $firstPage, TestResponse $secondPage, Collection $prescriptions): void
    {
        $perPage = 10;
        $pages = 2;
        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::PRESCRIPTIONS_COUNT);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::PRESCRIPTIONS_COUNT);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $prescriptions->pluck('prescription_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    private function prescriptionPayload(array $overrides = []): array
    {
        return array_merge(Prescription::factory()->make()->toArray(), $overrides);
    }

    private function getUrlForDoctor(mixed $doctorId = ''): string
    {
        return self::URL_DOCTOR . $doctorId . '/prescriptions';
    }

    private function getUrlForPatient(mixed $patientId = ''): string
    {
        return self::URL_PATIENT . $patientId . '/prescriptions';
    }

    private function createAnotherDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
    }

    private function createAnotherPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createAdmin(): User
    {
        return User::factory()->create(self::ROLE_ADMIN);
    }

    private function inputsFailedValidation(string $key): array
    {
        $invalidData = [
            'record_id.invalid' => ['record_id' => self::INVALID_ID],
            'record_id.nonExists' => ['record_id' => 9999],
            'record_id.unique' => ['record_id' => $this->doctorPrescriptions->first()->appointment_id],
            'medication_name.invalid' => ['medication_name' => 123456789],
            'medication_name.max' => ['medication_name' =>  Str::random(256)],
            'instructions.invalid' => ['instructions' => 123456789],
            'instructions.max' => ['instructions' => Str::random(256)],
        ];
        return $invalidData[$key];
    }

    private function assertValidationFailed(string $key, string $input): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->postJson(self::URL_DOCTOR_PRESCRIPTION, $this->prescriptionPayload($this->inputsFailedValidation($key)));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor($input);
    }
    // Happy Paths
    // Doctor
    public function test_doctor_can_retrieve_his_prescriptions(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $doctorId = $this->doctor->doctor_id;

        $firstPage = $this->getJson($this->getUrlForDoctor($doctorId) . '?page=1');
        $secondPage = $this->getJson($this->getUrlForDoctor($doctorId) . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $this->doctorPrescriptions);
    }

    public function test_doctor_can_show_his_prescription(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $prescription = $this->doctorPrescriptions->first();

        $response = $this->getJson(self::URL_DOCTOR_PRESCRIPTION . $prescription->prescription_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $prescription->prescription_id,
            'medication_name' => $prescription->medication_name,
            'instructions' => $prescription->instructions,
        ]);

        $prescription = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'prescription_id' => $prescription['id'],
            'medication_name' => $prescription['medication_name'],
            'instructions' => $prescription['instructions'],
        ]);
    }

    public function test_doctor_can_create_prescription(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $payload = $this->prescriptionPayload();

        $response = $this->postJson(self::URL_DOCTOR_PRESCRIPTION, $payload);
        $response->assertStatus(201);
        $response->assertJsonFragment([
            'medication_name' => $payload['medication_name'],
            'instructions' => $payload['instructions'],
        ]);

        $prescription = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'prescription_id' => $prescription['id'],
            'medication_name' => $prescription['medication_name'],
            'instructions' => $prescription['instructions'],
        ]);
    }

    public function test_doctor_can_update_his_prescription(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $updateData = ['medication_name' => 'medication', 'instructions' => 'instruction 1, instructions 2'];

        $response = $this->patchJson(self::URL_DOCTOR_PRESCRIPTION . $this->doctorPrescriptions->first()->prescription_id, $updateData);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'instructions' => $updateData['instructions'],
            'medication_name' => $updateData['medication_name'],
        ]);

        $prescription = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'prescription_id' => $prescription['id'],
            'instructions' => $updateData['instructions'],
            'medication_name' => $updateData['medication_name'],
        ]);
    }

    public function test_doctor_can_delete_his_prescription(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $prescription = $this->doctorPrescriptions->first();

        $response = $this->deleteJson(self::URL_DOCTOR_PRESCRIPTION . $prescription->prescription_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($prescription);
    }
    // Patient
    public function test_patient_can_retrieve_his_prescriptions(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $patientId = $this->patient->patient_id;

        $firstPage = $this->getJson($this->getUrlForPatient($patientId) . '?page=1');
        $secondPage = $this->getJson($this->getUrlForPatient($patientId) . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $this->patientPrescriptions);
    }

    public function test_patient_can_show_his_prescription(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $prescription = $this->patientPrescriptions->first();

        $response = $this->getJson(self::URL_PATIENT_PRESCRIPTION . $prescription->prescription_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $prescription->prescription_id,
            'medication_name' => $prescription->medication_name,
            'instructions' => $prescription->instructions,
        ]);

        $prescription = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'prescription_id' => $prescription['id'],
            'medication_name' => $prescription['medication_name'],
            'instructions' => $prescription['instructions'],
        ]);
    }
    // Admin
    public function test_admin_can_retrieve_all_prescriptions(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $perPage = 10;
        $pages = 3;
        $totalCount = self::PRESCRIPTIONS_COUNT * 2;

        $firstPage = $this->getJson(self::URL_ADMIN . '?page=1');
        $secondPage = $this->getJson(self::URL_ADMIN . '?page=2');
        $thirdPage = $this->getJson(self::URL_ADMIN . '?page=3');

        $firstPage->assertStatus(200)
            ->assertJsonCount($perPage, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', $totalCount);

        $secondPage->assertStatus(200)
            ->assertJsonCount($perPage, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', $totalCount);

        $thirdPage->assertStatus(200)
            ->assertJsonCount($perPage, 'data')
            ->assertJsonPath('pagination.current_page', 3)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', $totalCount);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all(), collect($thirdPage->json('data'))->pluck('id')->all());
        $expectedIds = array_merge($this->doctorPrescriptions->pluck('prescription_id')->all(), $this->patientPrescriptions->pluck('prescription_id')->all());
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, $totalCount);
    }
    // Sad paths
    // Doctor
    public function test_doctor_cannot_retrieve_his_prescriptions_doctorid_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlForDoctor());
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_his_prescriptions_doctorid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlForDoctor(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_unowned_prescriptions(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlFordoctor($this->doctor->doctor_id));
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_his_prescription_prescriptionid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR_PRESCRIPTION . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_show_unowned_prescription(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);
        $prescriptionId = $this->doctorPrescriptions->first()->prescription_id;

        $response = $this->getJson(self::URL_DOCTOR_PRESCRIPTION . $prescriptionId);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_create_prescription_recordid_invalid(): void
    {
        $this->assertValidationFailed('record_id.invalid', 'record_id');
    }

    public function test_doctor_cannot_create_prescription_recordid_nonexists(): void
    {
        $this->assertValidationFailed('record_id.nonExists', 'record_id');
    }

    public function test_doctor_cannot_create_prescription_recordid_unique(): void
    {
        $this->assertValidationFailed('record_id.unique', 'record_id');
    }

    public function test_doctor_cannot_create_prescription_medication_name_invalid(): void
    {
        $this->assertValidationFailed('medication_name.invalid', 'medication_name');
    }

    public function test_doctor_cannot_create_prescription_medication_name_max(): void
    {
        $this->assertValidationFailed('medication_name.max', 'medication_name');
    }

    public function test_doctor_cannot_create_prescription_instructions_invalid(): void
    {
        $this->assertValidationFailed('instructions.invalid', 'instructions');
    }

    public function test_doctor_cannot_create_prescription_instructions_max(): void
    {
        $this->assertValidationFailed('instructions.max', 'instructions');
    }

    public function test_doctor_cannot_update_unowned_prescription(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR_PRESCRIPTION . $this->doctorPrescriptions->first()->prescription_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_delete_unowned_prescription(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->deleteJson(self::URL_DOCTOR_PRESCRIPTION . $this->doctorPrescriptions->first()->prescription_id);
        $response->assertStatus(403);
    }
    // Patient
    public function test_patient_cannot_retrieve_his_prescriptions_patientid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient());
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_his_prescriptions_patientid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_unowned_prescriptions(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient($this->patient->patient_id));
        $response->assertStatus(403);
    }

    public function test_patient_cannot_show_his_prescription_prescriptionid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_PRESCRIPTION);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_his_prescription_prescriptionid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_PRESCRIPTION . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_unowned_prescription(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);
        $prescriptionId = $this->patientPrescriptions->first()->prescription_id;

        $response = $this->getJson(self::URL_PATIENT_PRESCRIPTION . $prescriptionId);
        $response->assertStatus(403);
    }
}

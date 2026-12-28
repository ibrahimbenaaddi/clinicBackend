<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Doctor;
use App\Models\MedicalRecord;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MedicalRecordControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_ADMIN = ['admin'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const GUARD = null;
    private const URL_PATIENT = '/api/v1/patients/';
    private const URL_PATIENT_RECORD = self::URL_PATIENT . 'records/';
    private const URL_DOCTOR = '/api/v1/doctors/';
    private const URL_DOCTOR_RECORD = self::URL_DOCTOR . 'records/';
    private const URL_ADMIN = '/api/v1/admin/records/';
    private const ROLE_ADMIN = ['role' => 'admin'];
    private const ROLE_DOCTOR = ['role' => 'doctor'];
    private const ROLE_PATIENT = ['role' => 'patient'];
    private const RECORDS_COUNT = 15;
    private const TABLE = 'medical_records';
    private const INVALID_ID = 'invalid id';

    private Patient $patient;
    private Collection $patientRecords;
    private Doctor $doctor;
    private Collection $doctorRecords;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        $this->patientRecords = MedicalRecord::factory()->forPatient($this->patient)->count(self::RECORDS_COUNT)->create();
        $this->doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        $this->doctorRecords = MedicalRecord::factory()->forDoctor($this->doctor)->count(self::RECORDS_COUNT)->create();
    }

    private function generateUrlDoctor(mixed $doctorId = ''): string
    {
        return self::URL_DOCTOR . $doctorId . '/records';
    }

    private function generateUrlPatient(mixed $patientId = ''): string
    {
        return self::URL_PATIENT . $patientId . '/records';
    }

    private function assertPagination(TestResponse $firstPage, TestResponse $secondPage, Collection $records): void
    {
        $perPage = 10;
        $pages = 2;
        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::RECORDS_COUNT);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::RECORDS_COUNT);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $records->pluck('record_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    private function createAdmin(): User
    {
        return User::factory()->create(self::ROLE_ADMIN);
    }

    private function createAnotherPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createAnotherDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
    }

    private function recordPayload(array $overrides = []): array
    {
        return array_merge(MedicalRecord::factory()->forDoctor($this->doctor)->make()->toArray(), $overrides);
    }

    public function inputsFailedValidation(string $key): array
    {
        $invalidData = [
            'appointment_id.invalid' => ['appointment_id' => self::INVALID_ID],
            'appointment_id.nonExists' => ['appointment_id' => 9999],
            'appointment_id.unique' => ['appointment_id' => $this->patientRecords->first()->appointment_id],
            'diagnosis_code.invalid' => ['diagnosis_code' => 123456789],
            'diagnosis_code.max' => ['diagnosis_code' =>  Str::random(51)],
            'clinical_notes.invalid' => ['clinical_notes' => 123456789],
            'symptoms.invalid' => ['symptoms' => 123456789],
        ];
        return $invalidData[$key];
    }

    private function assertValidationFailed(string $key, string $input): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->postJson(self::URL_DOCTOR_RECORD, $this->recordPayload($this->inputsFailedValidation($key)));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor($input);
    }

    // Happy Paths
    // Patient
    public function test_patient_can_retrieve_his_records(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $firstPage = $this->getJson($this->generateUrlPatient($this->patient->patient_id) . '?page=1');
        $secondPage = $this->getJson($this->generateUrlPatient($this->patient->patient_id) . '?page=2');

        $this->assertPagination($firstPage, $secondPage, $this->patientRecords);
    }

    public function test_patient_can_show_his_record(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $record = $this->patientRecords->first();

        $response = $this->getJson(self::URL_PATIENT_RECORD . $record->record_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $record->record_id,
            'diagnosis_code' => $record->diagnosis_code,
            'symptoms' => $record->symptoms,
        ]);

        $record = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'record_id' => $record['id'],
            'appointment_id' => $record['appointment']['id'],
            'diagnosis_code' => $record['diagnosis_code'],
        ]);
    }
    // Doctor
    public function test_doctor_can_retrieve_his_records(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $firstPage = $this->getJson($this->generateUrlDoctor($this->doctor->doctor_id) . '?page=1');
        $secondPage = $this->getJson($this->generateUrlDoctor($this->doctor->doctor_id) . '?page=2');

        $this->assertPagination($firstPage, $secondPage, $this->doctorRecords);
    }

    public function test_doctor_can_show_his_record(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $record = $this->doctorRecords->first();

        $response = $this->getJson(self::URL_DOCTOR_RECORD . $record->record_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $record->record_id,
            'diagnosis_code' => $record->diagnosis_code,
            'symptoms' => $record->symptoms,
        ]);

        $record = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'record_id' => $record['id'],
            'appointment_id' => $record['appointment']['id'],
            'diagnosis_code' => $record['diagnosis_code'],
        ]);
    }

    public function test_doctor_can_create_record(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $payload = $this->recordPayload();

        $response = $this->postJson(self::URL_DOCTOR_RECORD, $payload);
        $response->assertStatus(201);
        $response->assertJsonFragment([
            'diagnosis_code' => $payload['diagnosis_code'],
            'symptoms' => $payload['symptoms'],
            'clinical_notes' => $payload['clinical_notes'],
        ]);

        $record = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'record_id' => $record['id'],
            'appointment_id' => $record['appointment']['id'],
            'diagnosis_code' => $record['diagnosis_code'],
        ]);
    }

    public function test_doctor_can_update_his_record(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $updateData = ['symptoms' => 'no symptoms', 'diagnosis_code' => 'aex1565'];

        $response = $this->patchJson(self::URL_DOCTOR_RECORD . $this->doctorRecords->first()->record_id, $updateData);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'symptoms' => $updateData['symptoms'],
            'diagnosis_code' => $updateData['diagnosis_code'],
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'symptoms' => $updateData['symptoms'],
            'diagnosis_code' => $updateData['diagnosis_code'],
        ]);
    }

    public function test_doctor_can_delete_his_record(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $record = $this->doctorRecords->first();

        $response = $this->deleteJson(self::URL_DOCTOR_RECORD . $record->record_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($record);
    }
    // Admin
    public function test_admin_can_retrieve_all_records(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $perPage = 10;
        $pages = 3;
        $totalCount = self::RECORDS_COUNT * 2;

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
        $expectedIds = array_merge($this->doctorRecords->pluck('record_id')->all(), $this->patientRecords->pluck('record_id')->all());
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, $totalCount);
    }
    // Sad Paths
    // Patient
    public function test_patient_cannot_retrieve_his_records_recordid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->generateUrlPatient());
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_his_records_recordid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->generateUrlPatient(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_unowned_records(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->generateUrlPatient($this->createAnotherPatient()->patient_id));
        $response->assertStatus(403);
    }

    public function test_patient_cannot_show_his_record_recordid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_RECORD);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_his_record_recordid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_RECORD . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_unowned_record(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_RECORD . $this->patientRecords->first()->record_id);
        $response->assertStatus(403);
    }
    // Doctor
    public function test_doctor_cannot_retrieve_his_records_recordid_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->generateUrlDoctor());
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_his_records_recordid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->generateUrlDoctor(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_unowned_records(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->generateUrlDoctor($this->createAnotherDoctor()->doctor_id));
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_his_record_recordid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR_RECORD . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_show_unowned_record(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR_RECORD . $this->doctorRecords->first()->record_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_create_record_all_fields_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ROLE_DOCTOR, self::GUARD);

        $response = $this->postJson(self::URL_DOCTOR_RECORD);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['appointment_id', 'symptoms', 'clinical_notes', 'diagnosis_code']);
    }

    public function test_doctor_cannot_create_record_appointmentid_invalid(): void
    {
        $this->assertValidationFailed('appointment_id.invalid', 'appointment_id');
    }

    public function test_doctor_cannot_create_record_appointmentid_nonexists(): void
    {
        $this->assertValidationFailed('appointment_id.nonExists', 'appointment_id');
    }

    public function test_doctor_cannot_create_record_appointmentid_unique(): void
    {
        $this->assertValidationFailed('appointment_id.unique', 'appointment_id');
    }

    public function test_doctor_cannot_create_record_diagnosis_code_invalid(): void
    {
        $this->assertValidationFailed('diagnosis_code.invalid', 'diagnosis_code');
    }

    public function test_doctor_cannot_create_record_diagnosis_code_max(): void
    {
        $this->assertValidationFailed('diagnosis_code.max', 'diagnosis_code');
    }

    public function test_doctor_cannot_create_record_clinical_notes_invalid(): void
    {
        $this->assertValidationFailed('clinical_notes.invalid', 'clinical_notes');
    }

    public function test_doctor_cannot_create_record_symptoms_invalid(): void
    {
        $this->assertValidationFailed('symptoms.invalid', 'symptoms');
    }

    public function test_doctor_cannot_update_unowned_record(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR_RECORD . $this->doctorRecords->first()->record_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_delete_unowned_record(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->deleteJson(self::URL_DOCTOR_RECORD . $this->doctorRecords->first()->record_id);
        $response->assertStatus(403);
    }
}

<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private const AIBILITY = ['patient'];
    private const URL_PATIENT = '/api/v1/patients/';
    private const URL_APPOINTMENT = self::URL_PATIENT . 'appointments/';
    private const COUNT_APPOINTMENTS = 15;
    private const TABLE = 'appointments';
    private const ROLE = ['role' => 'patient'];
    private const GUARD = null;

    private Patient $patient;
    private Collection $appointments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::factory()->forUser(self::ROLE)->create();
        $this->appointments = Appointment::factory()->forPatient($this->patient)->count(self::COUNT_APPOINTMENTS)->create();
    }

    private function appointmentPayload(array $overrides = []): array
    {
        $payload = Arr::except(Appointment::factory()->forPatient($this->patient)->make()->toArray(), ['start_time', 'end_time']);

        return array_merge($payload, $overrides);
    }
    // Happy Paths
    // Patient
    public function test_patient_can_retrieve_his_appointments(): void
    {
        Sanctum::actingAs($this->patient, self::AIBILITY, self::GUARD);

        $perPage = 10;
        $pages = 2;

        $firstPage = $this->getJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments' . '?page=1');
        $secondPage = $this->getJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments' . '?page=2');

        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_APPOINTMENTS);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_APPOINTMENTS);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $this->appointments->pluck('appointment_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, self::COUNT_APPOINTMENTS);
    }

    public function test_patient_can_show_his_appointment(): void
    {
        Sanctum::actingAs($this->patient, self::AIBILITY, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;

        $response = $this->getJson(self::URL_APPOINTMENT . $appointmentId);
        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $appointmentId);

        $appointment = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $appointment['id'],
            'reason_for_visit' => $appointment['reason_for_visit'],
        ]);
    }

    public function test_patient_can_create_appointment(): void
    {
        Sanctum::actingAs($this->patient, self::AIBILITY, self::GUARD);
        $appointmentData = $this->appointmentPayload();

        $response = $this->postJson(self::URL_APPOINTMENT, $appointmentData);
        $response->assertStatus(201);
        $response->assertJsonPath('data.patient.id', $this->patient->patient_id);
        $response->assertJsonPath('data.appointment_date', $appointmentData['appointment_date']);

        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $response->json('data.id'),
            'appointment_date' => $appointmentData['appointment_date'],
        ]);
    }

    public function test_patient_can_cancel_his_appointment(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;
        $status = 'cancelled';

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/'. $appointmentId . '/cancel');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $appointmentId,
            'status' => $status,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $response->json('data.id'),
            'status' => $status,
        ]);
    }
    // Sad Paths
    // Patient
    public function test_patient_cannot_retrieve_his_appointments_when_patientid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . '' . '/appointments');
        $response->assertstatus(404);
    }

    public function test_patient_cannot_retrieve_unowned_appointments(): void
    {
        $patient = Patient::factory()->forUser(self::ROLE)->create();
        Sanctum::actingAs($patient, self::AIBILITY, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments');
        $response->assertStatus(403);
    }
    // check Validation StoreAppointmentRequest bc used only on Appointment::store not shared request
    public function test_patient_cannot_create_appointment_all_fields_missing(): void
    {
        Sanctum::actingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['patient_id', 'doctor_id', 'slot_id', 'reason_for_visit', 'appointment_date']);
    }

    public function test_patient_cannot_create_appointment_patientid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['patient_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('patient_id');
    }

    public function test_patient_cannot_create_appointment_patientid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['patient_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('patient_id');
    }

    public function test_patient_cannot_create_appointment_doctorid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_patient_cannot_create_appointment_doctorid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_patient_cannot_create_appointment_slotid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['slot_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('slot_id');
    }

    public function test_patient_cannot_create_appointment_slotid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['slot_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('slot_id');
    }

    public function test_patient_cannot_create_appointment_reason_visit_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => 1234568]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_reason_visit_below_10_chars(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => Str::random(9)]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_reason_visit_over_1000_chars(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => Str::random(1001)]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_appointmentdate_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['appointment_date' => 'not a valid date']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('appointment_date');
    }

    public function test_patient_cannot_cancel_his_appointment_appointmentid_missing(): void
    {
        Sanctum::ActingAs($this->patient, self::AIBILITY, self::GUARD);

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/'. '' . '/cancel');
        $response->assertStatus(404);
    }

    public function test_patient_cannot_cancel_unowned_appointment(): void
    {
        $patient = Patient::factory()->forUser(self::ROLE)->create();
        Sanctum::ActingAs($patient, self::AIBILITY, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/'. $appointmentId . '/cancel');
        $response->assertStatus(403);
    }
}

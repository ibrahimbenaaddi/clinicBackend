<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const ABILITY_ADMIN = ['admin'];
    private const URL_PATIENT = '/api/v1/patients/';
    private const URL_DOCTOR = '/api/v1/doctors/';
    private const URL_ADMIN = '/api/v1/admin/appointments/';
    private const URL_APPOINTMENT = self::URL_PATIENT . 'appointments/';
    private const COUNT_APPOINTMENTS = 15;
    private const TABLE = 'appointments';
    private const ROLE_PATIENT = ['role' => 'patient'];
    private const ROLE_DOCTOR = ['role' => 'doctor'];
    private const ROLE_ADMIN = ['role' => 'admin'];
    private const GUARD = null;

    private Patient $patient;
    private Doctor $doctor;
    private User $admin;
    private Collection $appointments;
    private Collection $doctorAppointments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        $this->doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        $this->admin = User::factory()->create(self::ROLE_ADMIN);
        $this->appointments = Appointment::factory()->forPatient($this->patient)->count(self::COUNT_APPOINTMENTS)->create();
        $this->doctorAppointments = Appointment::factory()->forDoctor($this->doctor)->count(self::COUNT_APPOINTMENTS)->create();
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
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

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
    }

    public function test_patient_can_show_his_appointment(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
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
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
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
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;
        $status = 'cancelled';

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/' . $appointmentId . '/cancel');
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
    // Doctor
    public function test_doctor_can_retrieve_his_appointments(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $perPage = 10;
        $pages = 2;

        $firstPage = $this->getJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments' . '?page=1');
        $secondPage = $this->getJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments' . '?page=2');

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
        $expectedIds = $this->doctorAppointments->pluck('appointment_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    public function test_doctor_can_show_his_appointment(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = $this->doctorAppointments->first()->appointment_id;

        $response = $this->getJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId);
        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $appointmentId);

        $appointment = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $appointment['id'],
            'reason_for_visit' => $appointment['reason_for_visit'],
            'appointment_date' => $appointment['appointment_date'],
        ]);
    }

    public function test_doctor_can_confirme_his_appointment(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;
        $status = 'confirmed';

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/confirme');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'status' => $status,
            'id' => $appointmentId,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $response->json('data.id'),
            'status' => $status,
        ]);
    }

    public function test_doctor_can_noshow_his_appointment(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;
        $status = 'no_show';

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/noshow');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'status' => $status,
            'id' => $appointmentId,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $response->json('data.id'),
            'status' => $status,
        ]);
    }

    public function test_doctor_can_complete_his_appointment(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;
        $status = 'completed';

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/complete');
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'status' => $status,
            'id' => $appointmentId,
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $response->json('data.id'),
            'status' => $status,
        ]);
    }
    // Admin
    public function test_admin_can_retrieve_all_appointments(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $perPage = 10;
        $pages = 3;
        $totalCount = self::COUNT_APPOINTMENTS * 2;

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
        $expectedIds = array_merge($this->doctorAppointments->pluck('appointment_id')->all(), $this->appointments->pluck('appointment_id')->all());
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, $totalCount);
    }

    public function test_admin_can_update_appointment(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;
        $updateData = ['appointment_date' => '2030-12-12', 'status' => 'cancelled'];

        $response = $this->patchJson(self::URL_ADMIN . $appointmentId, $this->appointmentPayload($updateData));
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $appointmentId,
            'appointment_date' => $updateData['appointment_date'],
            'status' => $updateData['status'],
        ]);

        $appointment = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'appointment_id' => $appointment['id'],
            'appointment_date' => $appointment['appointment_date'],
            'status' => $appointment['status'],
        ]);
    }

    public function test_admin_can_delete_appointment(): void
    {
        Sanctum::actingAs($this->admin, self::ABILITY_ADMIN, self::GUARD);
        $appointment = $this->appointments->first();

        $response = $this->deleteJson(self::URL_ADMIN . $appointment->appointment_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($appointment);
    }
    // Sad Paths
    // Patient
    public function test_patient_cannot_retrieve_his_appointments_when_patientid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . '/appointments');
        $response->assertstatus(404);
    }

    public function test_patient_cannot_retrieve_unowned_appointments(): void
    {
        $patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        Sanctum::actingAs($patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments');
        $response->assertStatus(403);
    }

    public function test_patient_cannot_show_unowned_appointment(): void
    {
        $patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        Sanctum::actingAs($patient, self::ABILITY_PATIENT, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;

        $response = $this->getJson(self::URL_APPOINTMENT . $appointmentId);
        $response->assertStatus(403);
    }
    // check Validation StoreAppointmentRequest bc used only on Appointment::store not shared request
    public function test_patient_cannot_create_appointment_all_fields_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['patient_id', 'doctor_id', 'slot_id', 'reason_for_visit', 'appointment_date']);
    }

    public function test_patient_cannot_create_appointment_patientid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['patient_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('patient_id');
    }

    public function test_patient_cannot_create_appointment_patientid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['patient_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('patient_id');
    }

    public function test_patient_cannot_create_appointment_doctorid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_patient_cannot_create_appointment_doctorid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_patient_cannot_create_appointment_slotid_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['slot_id' => 'not integer']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('slot_id');
    }

    public function test_patient_cannot_create_appointment_slotid_non_exists(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['slot_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('slot_id');
    }

    public function test_patient_cannot_create_appointment_reason_visit_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => 1234568]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_reason_visit_below_10_chars(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => Str::random(9)]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_reason_visit_over_1000_chars(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['reason_for_visit' => Str::random(1001)]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('reason_for_visit');
    }

    public function test_patient_cannot_create_appointment_appointmentdate_invalid(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['appointment_date' => 'not a valid date']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('appointment_date');
    }

    public function test_patient_cannot_create_appointment_on_full_slot(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $slot = AppointmentSlot::factory()->fullSlot()->create();

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => $slot->doctor_id, 'slot_id' => $slot->slot_id, 'appointment_date' => $slot->end_date->format('Y-m-d')]));
        $response->assertStatus(500);
    }

    public function test_patient_cannot_create_appointment_on_blocked_slot(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $slot = AppointmentSlot::factory()->blockedSlot()->create();

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => $slot->doctor_id, 'slot_id' => $slot->slot_id, 'appointment_date' => $slot->end_date->format('Y-m-d')]));
        $response->assertStatus(500);
    }

    public function test_patient_cannot_create_appointment_on_expired_slot(): void
    {
        // the expired slot is not gonna pass validation rule bc or rules of appointment_date
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $slot = AppointmentSlot::factory()->expiredSlot()->create();

        $response = $this->postJson(self::URL_APPOINTMENT, $this->appointmentPayload(['doctor_id' => $slot->doctor_id, 'slot_id' => $slot->slot_id, 'appointment_date' => $slot->end_date->format('Y-m-d')]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('appointment_date');
    }

    public function test_patient_41_cannot_create_appointment(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $appointmentData = Arr::except(Appointment::factory()->sameSlot()->count(40)->create()->first()->toArray(), ['start_time', 'end_time']);
        $response = $this->postJson(self::URL_APPOINTMENT, array_merge($appointmentData, ['patient_id' => $this->patient->patient_id]));
        $response->assertStatus(500);
    }

    public function test_patient_cannot_cancel_his_appointment_appointmentid_missing(): void
    {
        Sanctum::ActingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/' . '/cancel');
        $response->assertStatus(404);
    }

    public function test_patient_cannot_cancel_unowned_appointment(): void
    {
        $patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        Sanctum::ActingAs($patient, self::ABILITY_PATIENT, self::GUARD);
        $appointmentId = $this->appointments->first()->appointment_id;

        $response = $this->patchJson(self::URL_PATIENT . $this->patient->patient_id . '/appointments/' . $appointmentId . '/cancel');
        $response->assertStatus(403);
    }
    // Doctor
    public function test_doctor_cannot_retrieve_his_appointments_when_doctorid_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR . '/appointments');
        $response->assertstatus(404);
    }

    public function test_doctor_cannot_retrieve_unowned_appointments(): void
    {
        $doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments');
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_unowned_appointment(): void
    {
        $doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = $this->doctorAppointments->first()->appointment_id;

        $response = $this->getJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId);
        $response->assertStatus(403);
    }

    public function test_doctor_can_confirme_his_appointment_missing_ids(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR . '/appointments/' . '/confirme');
        $response->assertStatus(404);
    }

    public function test_doctor_can_noshow_his_appointment_missing_ids(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR . '/appointments/' . '/noshow');
        $response->assertStatus(404);
    }

    public function test_doctor_can_complete_his_appointment_missing_ids(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR . '/appointments/' . '/complete');
        $response->assertStatus(404);
    }

    public function test_doctor_can_confirme_unowned_appointment(): void
    {
        $doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/confirme');
        $response->assertStatus(403);
    }

    public function test_doctor_can_noshow_unowned_appointment(): void
    {
        $doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/noshow');
        $response->assertStatus(403);
    }

    public function test_doctor_can_complete_unowned_appointment(): void
    {
        $doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        Sanctum::actingAs($doctor, self::ABILITY_DOCTOR, self::GUARD);
        $appointmentId = Appointment::factory()->forDoctor($this->doctor)->forPatient($this->patient)->create()->appointment_id;

        $response = $this->patchJson(self::URL_DOCTOR . $this->doctor->doctor_id . '/appointments/' . $appointmentId . '/complete');
        $response->assertStatus(403);
    }
}

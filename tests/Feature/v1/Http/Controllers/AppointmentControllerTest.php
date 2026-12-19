<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Appointment;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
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
}

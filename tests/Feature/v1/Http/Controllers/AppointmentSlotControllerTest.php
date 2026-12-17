<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\Patient;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AppointmentSlotControllerTest extends TestCase
{
    use RefreshDatabase;

    private const COUNT_SLOTS = 15;
    private const URL_PATIENT = 'api/v1/patients/availableSlots/';
    private const URL_DOCTOR = 'api/v1/doctors/slots/';

    private Doctor $doctor;
    private Collection $slots;

    protected function setUp(): void
    {
        parent::setUp();
        $this->doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        $this->slots = AppointmentSlot::factory()->forDoctor($this->doctor)->count(self::COUNT_SLOTS)->create();
    }
    private function createPatient(): Patient
    {
        return Patient::factory()->forUser(['role' => 'patient'])->create();
    }
    // Happy Paths
    //    Patinet
    public function test_patient_can_retrieve_available_slots(): void
    {
        Sanctum::actingAs($this->createPatient(), ['patient'], null);

        $response = $this->getJson(self::URL_PATIENT . $this->doctor->doctor_id);
        $response->assertStatus(200);
        $response->assertJsonCount(self::COUNT_SLOTS, 'data');
        $expectedIds = $this->slots->pluck('slot_id')->all();
        $actualIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }
    //    Doctor
    public function test_doctor_can_retrieve_his_slots(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $firstPage = $this->getJson(self::URL_DOCTOR . 'doctor/' . $this->doctor->doctor_id . '?page=1');
        $secondPage = $this->getJson(self::URL_DOCTOR . 'doctor/' . $this->doctor->doctor_id . '?page=2');

        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', 10)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 15);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', 10)
            ->assertJsonPath('pagination.last_page', 2)
            ->assertJsonPath('pagination.total', 15);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $this->slots->pluck('slot_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    public function test_doctor_can_show_his_own_slot(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $slotId = $this->slots->first()->slot_id;
        $response = $this->getJson(self::URL_DOCTOR . $slotId);
        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $slotId);
    }
    // Sad Paths
    //    Patient
    public function test_patient_cannot_retrieve_available_slots_when_doctorid_missing(): void
    {
        Sanctum::actingAs($this->createPatient(), ['patient'], null);
        $response = $this->getJson(self::URL_PATIENT);
        $response->assertStatus(404);
    }
    //    Doctor
    public function test_doctor_cannot_retrieve_slots_when_doctorid_missing(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $response = $this->getJson(self::URL_DOCTOR . 'doctor/');
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrive_not_his_slots(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $response = $this->getJson(self::URL_DOCTOR . 'doctor/' . $doctor->doctor_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_not_his_slot(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($doctor, ['doctor'], null);
        $response = $this->getJson(self::URL_DOCTOR . $this->slots->first()->slot_id);
        $response->assertStatus(403);
    }
}

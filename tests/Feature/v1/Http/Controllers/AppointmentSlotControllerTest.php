<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\AppointmentSlot;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\User;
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
    private const URL_ADMIN = 'api/v1/admin/slots';
    private const TABLE = 'appointment_slots';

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

    private function slotPayload(array $overrides = []): array
    {
        $payload = AppointmentSlot::factory()->forDoctor($this->doctor)
            ->state([
                'start_date' => '2028-01-01',
                'end_date' => '2028-02-01',
            ])->make()->toArray();
        return array_merge($payload, $overrides);
    }
    // Happy Paths
    //    Patient
    public function test_patient_can_retrieve_available_slots(): void
    {
        Sanctum::actingAs($this->createPatient(), ['patient'], null);

        $response = $this->getJson(self::URL_PATIENT . $this->doctor->doctor_id);
        $response->assertStatus(200);
        $response->assertJsonCount(self::COUNT_SLOTS, 'data');

        $expectedIds = $this->slots->pluck('slot_id')->all();
        $actualIds = collect($response->json('data'))->pluck('id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, self::COUNT_SLOTS);
    }
    //    Doctor
    public function test_doctor_can_retrieve_his_slots(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $perPage = 10;
        $pages = 2;

        $firstPage = $this->getJson(self::URL_DOCTOR . 'doctor/' . $this->doctor->doctor_id . '?page=1');
        $secondPage = $this->getJson(self::URL_DOCTOR . 'doctor/' . $this->doctor->doctor_id . '?page=2');

        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_SLOTS);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_SLOTS);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $this->slots->pluck('slot_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, self::COUNT_SLOTS);
    }

    public function test_doctor_can_show_his_own_slot(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $slot = $this->slots->first();

        $response = $this->getJson(self::URL_DOCTOR . $slot->slot_id);
        $response->assertStatus(200);
        $response->assertJsonPath('data.id', $slot->slot_id);

        $this->assertDatabaseHas(self::TABLE, [
            'slot_id' => $slot->slot_id,
            'doctor_id' => $slot->doctor_id,
            'max_patients' => $slot->max_patients,
        ]);
    }

    public function test_doctor_can_create_slot(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $slotData = $this->slotPayload();

        $response = $this->postJson(self::URL_DOCTOR, $slotData);
        $response->assertStatus(201);
        $response->assertJsonPath('data.doctor.id', $slotData['doctor_id']);
        $response->assertJsonFragment([
            'start_date' => $slotData['start_date'],
            'end_date' => $slotData['end_date'],
        ]);

        $this->assertDatabaseHas(self::TABLE, [
            'slot_id' => $response->json('data.id'),
            'doctor_id' => $slotData['doctor_id'],
            'start_date' => $slotData['start_date'],
            'end_date' => $slotData['end_date'],
        ]);
    }

    public function test_doctor_can_update_his_slot(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $slot = $this->slots->first();
        $updateData = ['status' => 'cancelled'];

        $response = $this->patchJson(self::URL_DOCTOR . $slot->slot_id, $updateData);
        $response->assertStatus(200);
        $response->assertJsonPath('data.status', $updateData['status']);

        $updatedSlot = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'slot_id' => $slot->slot_id,
            'doctor_id' => $updatedSlot['doctor']['id'],
            'max_patients' => $updatedSlot['max_patients'],
            'status' => $updateData['status'],
        ]);
    }

    public function test_doctor_can_delete_his_slot(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);
        $slot = $this->slots->first();

        $response = $this->deleteJson(self::URL_DOCTOR . $slot->slot_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($slot);
    }
    // Admin
    public function test_admin_can_retrive_all_slots(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        Sanctum::actingAs($admin, ['admin'], null);
        $perPage = 10;
        $pages = 2;

        $firstPage = $this->getJson(self::URL_ADMIN . '?page=1');
        $secondPage = $this->getJson(self::URL_ADMIN . '?page=2');

        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_SLOTS);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::COUNT_SLOTS);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $this->slots->pluck('slot_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, self::COUNT_SLOTS);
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

    public function test_doctor_cannot_retrieve_unowned_slots(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->getJson(self::URL_DOCTOR . 'doctor/' . $doctor->doctor_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_unowned_slot(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($doctor, ['doctor'], null);

        $response = $this->getJson(self::URL_DOCTOR . $this->slots->first()->slot_id);
        $response->assertStatus(403);
    }
    // check Validation StoreAppointmentSlotRequest bc used only on AppointmentSlot::store not shared request
    public function test_doctor_cannot_create_slot_when_all_fields_missing(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->postJson(self::URL_DOCTOR);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['doctor_id', 'start_date', 'end_date']);
    }

    public function test_doctor_cannot_create_slot_doctorId_not_integer(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->postJson(self::URL_DOCTOR, $this->slotPayload(['doctor_id' => 'abc']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_doctor_cannot_create_slot_doctorId_not_exists(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->postJson(self::URL_DOCTOR, $this->slotPayload(['doctor_id' => 9999]));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('doctor_id');
    }

    public function test_doctor_cannot_create_slot_startdate_not_date(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->postJson(self::URL_DOCTOR, $this->slotPayload(['start_date' => 'not date']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('start_date');
    }

    public function test_doctor_cannot_create_slot_enddate_not_date(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->postJson(self::URL_DOCTOR, $this->slotPayload(['end_date' => 'not date']));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('end_date');
    }

    public function test_doctor_cannot_update_unowned_slot(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($doctor, ['doctor'], null);

        $response = $this->patchJson(self::URL_DOCTOR . $this->slots->first()->slot_id);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_update_slot_with_invalid_status(): void
    {
        Sanctum::actingAs($this->doctor, ['doctor'], null);

        $response = $this->patchJson(self::URL_DOCTOR . $this->slots->first()->slot_id, ['status' => 'invalid status']);
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor('status');
    }

    public function test_doctor_cannot_delete_unowned_slot(): void
    {
        $doctor = Doctor::factory()->forUser(['role' => 'doctor'])->create();
        Sanctum::actingAs($doctor, ['doctor'], null);

        $slot = $this->slots->first();

        $response = $this->deleteJson(self::URL_DOCTOR . $slot->slot_id);
        $response->assertStatus(403);
    }
}

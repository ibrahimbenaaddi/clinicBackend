<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class InvoiceControllerTest extends TestCase
{
    use RefreshDatabase;

    private const ABILITY_PATIENT = ['patient'];
    private const ABILITY_ADMIN = ['admin'];
    private const ABILITY_DOCTOR = ['doctor'];
    private const GUARD = null;
    private const URL_PATIENT = '/api/v1/patients/';
    private const URL_PATIENT_INVOICE = self::URL_PATIENT . 'invoices/';
    private const URL_DOCTOR = '/api/v1/doctors/';
    private const URL_DOCTOR_INVOICE = self::URL_DOCTOR . 'invoices/';
    private const URL_ADMIN = '/api/v1/admin/invoices/';
    private const ROLE_ADMIN = ['role' => 'admin'];
    private const ROLE_DOCTOR = ['role' => 'doctor'];
    private const ROLE_PATIENT = ['role' => 'patient'];
    private const INVOICES_COUNT = 15;
    private const TABLE = 'invoices';
    private const INVALID_ID = 'invalid id';

    private Collection $patient_invoices;
    private Collection $doctor_invoices;
    private Patient $patient;
    private Doctor $doctor;

    protected function setUp(): void
    {
        parent::setUp();

        $this->patient = Patient::factory()->forUser(self::ROLE_PATIENT)->create();
        $this->doctor = Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
        $this->patient_invoices = Invoice::factory()->forPatient($this->patient)->count(self::INVOICES_COUNT)->create();
        $this->doctor_invoices = Invoice::factory()->forDoctor($this->doctor)->count(self::INVOICES_COUNT)->create();
    }

    private function getUrlForPatient(mixed $patientId = ''): string
    {
        return self::URL_PATIENT . $patientId . '/invoices';
    }

    private function getUrlForDoctor(mixed $doctorId = ''): string
    {
        return self::URL_DOCTOR . $doctorId . '/invoices';
    }

    private function createAnotherPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createAnotherDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
    }

    private function createAdmin(): User
    {
        return User::factory()->create(self::ROLE_ADMIN);
    }

    private function assertPagination(TestResponse $firstPage, TestResponse $secondPage, Collection $invoices): void
    {
        $perPage = 10;
        $pages = 2;
        $firstPage->assertStatus(200)
            ->assertJsonCount(10, 'data')
            ->assertJsonPath('pagination.current_page', 1)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::INVOICES_COUNT);

        $secondPage->assertStatus(200)
            ->assertJsonCount(5, 'data')
            ->assertJsonPath('pagination.current_page', 2)
            ->assertJsonPath('pagination.per_page', $perPage)
            ->assertJsonPath('pagination.last_page', $pages)
            ->assertJsonPath('pagination.total', self::INVOICES_COUNT);

        $actualIds = array_merge(collect($firstPage->json('data'))->pluck('id')->all(), collect($secondPage->json('data'))->pluck('id')->all());
        $expectedIds = $invoices->pluck('invoice_id')->all();
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);
    }

    private function invoicePayload(array $overrides = []): array
    {
        return array_merge(Invoice::factory()->make()->toArray(), $overrides);
    }

    private function failedInputValidations(string $input, string $key): array
    {
        $failedInputs = [
            'appointmentId.invalid' => self::INVALID_ID,
            'appointmentId.non_exists' => 9999,
            'amount.invalid' => 'invalid numeric',
            'amount.min' => -100,
            'invoice_date.invalid' => 'invalid Date',
            'invoice_date.after' => '2025-12-01',
            'payment_method.invalid' => 2995,
            'payment_method.not_in' => 'not valid in methods',
            'status.invalid' => 258668,
            'status.not_in' => 'not valid in status',
        ];

        return [$input => $failedInputs[$key]];
    }
    /** 
     * $key represent $key in function failedInputValidations($input, $key)
     */
    private function assertStoreFailedinputsValidations(string $input, string $key): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->postJson(self::URL_DOCTOR_INVOICE, $this->invoicePayload($this->failedInputValidations($input, $key)));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor($input);
    }

    private function assertUpdateFailedinputsValidations(string $input, string $key): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR_INVOICE . $this->doctor_invoices->first()->invoice_id, $this->invoicePayload($this->failedInputValidations($input, $key)));
        $response->assertStatus(422);
        $response->assertJsonValidationErrorFor($input);
    }
    // Happy Paths
    // Patient
    public function test_patient_can_retrieve_his_invoices(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $patientId = $this->patient->patient_id;

        $firstPage = $this->getJson($this->getUrlForPatient($patientId) . '?page=1');
        $secondPage = $this->getJson($this->getUrlForPatient($patientId) . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $this->patient_invoices);
    }

    public function test_patient_show_his_invoice(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);
        $invoice = $this->patient_invoices->first();

        $response = $this->getJson(self::URL_PATIENT_INVOICE . $invoice->invoice_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $invoice->invoice_id,
            'amount' => $invoice->amount,
        ]);

        $invoice = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'invoice_id' => $invoice['id'],
            'appointment_id' => $invoice['appointment']['id'],
        ]);
    }
    // Doctor
    public function test_doctor_can_retrieve_his_invoices(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $doctorId = $this->doctor->doctor_id;

        $firstPage = $this->getJson($this->getUrlForDoctor($doctorId) . '?page=1');
        $secondPage = $this->getJson($this->getUrlForDoctor($doctorId) . '?page=2');
        $this->assertPagination($firstPage, $secondPage, $this->doctor_invoices);
    }

    public function test_doctor_can_show_his_invoice(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $invoice = $this->doctor_invoices->first();

        $response = $this->getJson(self::URL_DOCTOR_INVOICE . $invoice->invoice_id);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'id' => $invoice->invoice_id,
            'amount' => $invoice->amount,
            'payment_method' => $invoice->payment_method,
        ]);

        $invoice = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'invoice_id' => $invoice['id'],
            'appointment_id' => $invoice['appointment']['id'],
            'invoice_date' => $invoice['invoice_date'],
        ]);
    }

    public function test_doctor_can_create_invoice(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $payload = $this->invoicePayload();

        $response = $this->postJson(self::URL_DOCTOR_INVOICE, $payload);
        $response->assertStatus(201);
        $response->assertJsonFragment([
            'amount' => $payload['amount'],
            'payment_method' => $payload['payment_method'],
        ]);

        $invoice = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'invoice_id' => $invoice['id'],
            'appointment_id' => $invoice['appointment']['id'],
            'amount' => $invoice['amount'],
            'payment_method' => $invoice['payment_method'],
            'invoice_date' => $invoice['invoice_date'],
        ]);
    }

    public function test_doctor_can_update_his_invoice(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);
        $updateData = ['amount' => 199.99, 'invoice_date' => now()->format('Y-m-d H:i:s')];

        $response = $this->patchJson(self::URL_DOCTOR_INVOICE . $this->doctor_invoices->first()->invoice_id, $updateData);
        $response->assertStatus(200);
        $response->assertJsonFragment([
            'amount' => $updateData['amount'],
            'invoice_date' => $updateData['invoice_date'],
        ]);

        $invoice = $response->json('data');
        $this->assertDatabaseHas(self::TABLE, [
            'invoice_id' => $invoice['id'],
            'appointment_id' => $invoice['appointment']['id'],
            'amount' => $updateData['amount'],
            'invoice_date' => $updateData['invoice_date'],
        ]);
    }
    // Admin
    public function test_admin_can_retrieve_all_invoices(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $perPage = 10;
        $pages = 3;
        $totalCount = self::INVOICES_COUNT * 2;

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
        $expectedIds = array_merge($this->doctor_invoices->pluck('invoice_id')->all(), $this->patient_invoices->pluck('invoice_id')->all());
        $this->assertEqualsCanonicalizing($expectedIds, $actualIds);

        $this->assertDatabaseCount(self::TABLE, $totalCount);
    }

    public function test_can_admin_delete_invoice(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);
        $invoice = $this->patient_invoices->first();
        $response = $this->deleteJson(self::URL_ADMIN . $invoice->invoice_id);
        $response->assertStatus(200);

        $this->assertSoftDeleted($invoice);
    }
    // Sad paths
    // Patient
    public function test_patient_cannot_retrieve_his_invoices_patientid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient());
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_his_invoices_patientid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_patient_cannot_retrieve_unowned_invoices(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson($this->getUrlForPatient($this->patient->patient_id));
        $response->assertStatus(403);
    }

    public function test_patient_cannot_show_his_invoice_invoiceid_missing(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_INVOICE);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_his_invoice_invoiceid_invalid(): void
    {
        Sanctum::actingAs($this->patient, self::ABILITY_PATIENT, self::GUARD);

        $response = $this->getJson(self::URL_PATIENT_INVOICE . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_patient_cannot_show_unowned_invoice(): void
    {
        Sanctum::actingAs($this->createAnotherPatient(), self::ABILITY_PATIENT, self::GUARD);
        $invoiceId = $this->patient_invoices->first()->invoice_id;

        $response = $this->getJson(self::URL_PATIENT_INVOICE . $invoiceId);
        $response->assertStatus(403);
    }
    // Doctor
    public function test_doctor_cannot_retrieve_his_invoices_doctorid_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlForDoctor());
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_his_invoices_doctorid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlForDoctor(self::INVALID_ID));
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_retrieve_unowned_invoices(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson($this->getUrlForDoctor($this->doctor->doctor_id));
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_show_his_invoice_invoiceid_invalid(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->getJson(self::URL_DOCTOR_INVOICE . self::INVALID_ID);
        $response->assertStatus(404);
    }

    public function test_doctor_cannot_show_unowned_invoice(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);
        $invoiceId = $this->doctor_invoices->first()->invoice_id;

        $response = $this->getJson(self::URL_DOCTOR_INVOICE . $invoiceId);
        $response->assertStatus(403);
    }

    public function test_doctor_cannot_create_invoice_all_fields_missing(): void
    {
        Sanctum::actingAs($this->doctor, self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->postJson(self::URL_DOCTOR_INVOICE);
        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['appointment_id', 'amount', 'invoice_date', 'payment_method']);
    }

    public function test_doctor_cannot_create_invoice_appointmentId_invalid(): void
    {
        $this->assertStoreFailedinputsValidations('appointment_id', 'appointmentId.invalid');
    }

    public function test_doctor_cannot_create_invoice_appointmentId_non_exists(): void
    {
        $this->assertStoreFailedinputsValidations('appointment_id', 'appointmentId.non_exists');
    }

    public function test_doctor_cannot_create_invoice_amount_invalid(): void
    {
        $this->assertStoreFailedinputsValidations('amount', 'amount.invalid');
    }

    public function test_doctor_cannot_create_invoice_amount_min(): void
    {
        $this->assertStoreFailedinputsValidations('amount', 'amount.min');
    }

    public function test_doctor_cannot_create_invoice_invoice_date_invalid(): void
    {
        $this->assertStoreFailedinputsValidations('invoice_date', 'invoice_date.invalid');
    }

    public function test_doctor_cannot_create_invoice_invoice_date_after(): void
    {
        $this->assertStoreFailedinputsValidations('invoice_date', 'invoice_date.after');
    }

    public function test_doctor_cannot_create_invoice_payment_method_invalid(): void
    {
        $this->assertStoreFailedinputsValidations('payment_method', 'payment_method.invalid');
    }

    public function test_doctor_cannot_create_invoice_payment_method_not_in(): void
    {
        $this->assertStoreFailedinputsValidations('payment_method', 'payment_method.not_in');
    }

    public function test_cannot_doctor_update_his_invoice_status_invalid(): void
    {
        $this->assertUpdateFailedinputsValidations('status', 'status.invalid');
    }

    public function test_cannot_doctor_update_his_invoice_status_not_in(): void
    {
        $this->assertUpdateFailedinputsValidations('status', 'status.not_in');
    }

    public function test_doctor_cannot_update_unowned_invoice(): void
    {
        Sanctum::actingAs($this->createAnotherDoctor(), self::ABILITY_DOCTOR, self::GUARD);

        $response = $this->patchJson(self::URL_DOCTOR_INVOICE . $this->doctor_invoices->first()->invoice_id);
        $response->assertStatus(403);
    }
    // Admin
    public function test_admin_cannot_delete_invoice_invoiceid_invalid(): void
    {
        Sanctum::actingAs($this->createAdmin(), self::ABILITY_ADMIN, self::GUARD);

        $response = $this->deleteJson(self::URL_ADMIN . self::INVALID_ID);
        $response->assertStatus(404);
    }
}

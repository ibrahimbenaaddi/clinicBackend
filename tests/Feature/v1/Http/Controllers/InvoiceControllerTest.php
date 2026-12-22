<?php

namespace Tests\Feature\v1\Http\Controllers;

use App\Models\Doctor;
use App\Models\Invoice;
use App\Models\Patient;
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

    private function createPatient(): Patient
    {
        return Patient::factory()->forUser(self::ROLE_PATIENT)->create();
    }

    private function createDoctor(): Doctor
    {
        return Doctor::factory()->forUser(self::ROLE_DOCTOR)->create();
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
        ]);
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
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);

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
        Sanctum::actingAs($this->createPatient(), self::ABILITY_PATIENT, self::GUARD);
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
        Sanctum::actingAs($this->createDoctor(), self::ABILITY_DOCTOR, self::GUARD);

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
        Sanctum::actingAs($this->createDoctor(), self::ABILITY_DOCTOR, self::GUARD);
        $invoiceId = $this->doctor_invoices->first()->invoice_id;

        $response = $this->getJson(self::URL_DOCTOR_INVOICE . $invoiceId);
        $response->assertStatus(403);
    }
}

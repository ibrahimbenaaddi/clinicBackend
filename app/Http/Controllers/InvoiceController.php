<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StoreInvoiceRequest;
use App\Http\Requests\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Services\InvoiceService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Throwable;

class InvoiceController extends Controller
{

    use ApiResponse, Helper, LogError;

    private InvoiceService $service;
    private string $primaryKey = 'invoice_id';
    private string $table = 'invoices';
    private string $patient_primaryKey = 'patient_id';
    private string $patient_table = 'patients';
    private string $doctor_primaryKey = 'doctor_id';
    private string $doctor_table = 'doctors';

    public function __construct()
    {
        $this->service = new InvoiceService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            $this->authorize('index', Invoice::class);
            if (! $invoices = $this->service->getAllInvoices($request)) {
                return self::failedRead();
            }
            return self::read(InvoiceResource::collection($invoices));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('index', 'InvoiceController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $invoice = $this->service->createInvoice($credentials)) {
                return self::failedCreate();
            }
            return self::create(new InvoiceResource($invoice));
        } catch (Throwable $e) {
            self::theLog('store', 'InvoiceController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $invoiceId): JsonResponse
    {
        try {
            $this->authorize('show', Invoice::class);
            self::validatorId($invoiceId, $this->primaryKey, $this->table);
            if (! $invoice = $this->service->getInvoice($invoiceId)) {
                return self::failedRead();
            };
            return self::read(new InvoiceResource($invoice));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('show', 'InvoiceController', $e);
            return self::failedRead();
        }
    }

    public function showForPatient(int $invoiceId): JsonResponse
    {
        try {
            $this->authorize('showForPatient', [Invoice::class, $invoiceId]);
            self::validatorId($invoiceId, $this->primaryKey, $this->table);
            if (! $invoice = $this->service->getInvoice($invoiceId)) {
                return self::failedRead();
            };
            return self::read(new InvoiceResource($invoice));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForPatient', 'InvoiceController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $invoiceId): JsonResponse
    {
        try {
            $this->authorize('showForDoctor', [Invoice::class, $invoiceId]);
            self::validatorId($invoiceId, $this->primaryKey, $this->table);
            if (! $invoice = $this->service->getInvoice($invoiceId)) {
                return self::failedRead();
            };
            return self::read(new InvoiceResource($invoice));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForDoctor', 'InvoiceController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateInvoiceRequest $request, int $invoiceId): JsonResponse
    {
        try {
            $this->authorize('update', [Invoice::class, $invoiceId]);
            $credentials = $request->validated();
            if (! $invoice = $this->service->updateInvoice($credentials, $invoiceId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new InvoiceResource($invoice));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'InvoiceController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $invoiceId): JsonResponse
    {
        try {
            $this->authorize('destroy', Invoice::class);
            self::validatorId($invoiceId, $this->primaryKey, $this->table);
            if (! $this->service->deleteInvoice($invoiceId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'InvoiceController', $e);
            return self::failedDelete();
        }
    }

    public function getAllByPatient(QueryParamRequest $request, int $patientId): JsonResponse
    {
        try {
            $this->authorize('getAllByPatient', [Invoice::class, $patientId]);
            self::validatorId($patientId, $this->patient_primaryKey, $this->patient_table);
            if (! $invoices = $this->service->getAllByPatient($request, $patientId)) {
                return self::failedRead();
            }
            return self::read(InvoiceResource::collection($invoices));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByPatient', 'InvoiceController', $e);
            return self::failedRead();
        }
    }

    public function getAllByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('getAllByDoctor', [Invoice::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $invoices = $this->service->getAllByDoctor($request, $doctorId)) {
                return self::failedRead();
            }
            return self::read(InvoiceResource::collection($invoices));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByDoctor', 'InvoiceController', $e);
            return self::failedRead();
        }
    }
}

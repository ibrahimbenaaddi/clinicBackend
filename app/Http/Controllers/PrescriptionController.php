<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StorePrescriptionRequest;
use App\Http\Requests\UpdatePrescriptionRequest;
use App\Http\Resources\PrescriptionResource;
use App\Models\Prescription;
use App\Services\PrescriptionService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Throwable;

class PrescriptionController extends Controller
{
    use ApiResponse, Helper, LogError;

    private PrescriptionService $service;
    private string $primaryKey = 'prescription_id';
    private string $table = 'prescriptions';
    private string $doctor_primaryKey = 'doctor_id';
    private string $doctor_table = 'doctors';
    private string $patient_primaryKey = 'patient_id';
    private string $patient_table = 'patients';

    public function __construct()
    {
        $this->service = new PrescriptionService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            $this->authorize('index', Prescription::class);
            if (! $prescriptions = $this->service->getAllPrescription($request)) {
                return self::failedRead();
            }
            return self::read(PrescriptionResource::collection($prescriptions));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('index', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePrescriptionRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $prescription = $this->service->createPrescription($credentials)) {
                return self::failedCreate();
            }
            return self::create(new PrescriptionResource($prescription));
        } catch (Throwable $e) {
            self::theLog('store', 'PrescriptionController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $prescriptionId): JsonResponse
    {
        try {
            $this->authorize('show', Prescription::class);
            self::validatorId($prescriptionId, $this->primaryKey, $this->table);
            if (! $prescription = $this->service->getPrescription($prescriptionId)) {
                return self::failedRead();
            };
            return self::read(new PrescriptionResource($prescription));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('show', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $prescriptionId): JsonResponse
    {
        try {
            $this->authorize('showForDoctor', [Prescription::class, $prescriptionId]);
            self::validatorId($prescriptionId, $this->primaryKey, $this->table);
            if (! $prescription = $this->service->getPrescription($prescriptionId)) {
                return self::failedRead();
            };
            return self::read(new PrescriptionResource($prescription));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForDoctor', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }

    public function showForPatient(int $prescriptionId): JsonResponse
    {
        try {
            $this->authorize('showForPatient', [Prescription::class, $prescriptionId]);
            self::validatorId($prescriptionId, $this->primaryKey, $this->table);
            if (! $prescription = $this->service->getPrescription($prescriptionId)) {
                return self::failedRead();
            };
            return self::read(new PrescriptionResource($prescription));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForPatient', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePrescriptionRequest $request, int $prescriptionId): JsonResponse
    {
        try {
            $this->authorize('update', [Prescription::class, $prescriptionId]);
            self::validatorId($prescriptionId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $prescription = $this->service->updatePrescription($credentials, $prescriptionId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new PrescriptionResource($prescription));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'PrescriptionController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $prescriptionId): JsonResponse
    {
        try {
            $this->authorize('update', [Prescription::class, $prescriptionId]);
            self::validatorId($prescriptionId, $this->primaryKey, $this->table);
            if (! $this->service->deletePrescription($prescriptionId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'PrescriptionController', $e);
            return self::failedDelete();
        }
    }

    public function getAllByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('getAllByDoctor', [Prescription::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $prescriptions = $this->service->getAllByDoctor($request, $doctorId)) {
                return self::failedRead();
            }
            return self::read(PrescriptionResource::collection($prescriptions));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByDoctor', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }

    public function getAllByPatient(QueryParamRequest $request, int $patientId): JsonResponse
    {
        try {
            $this->authorize('getAllByPatient', [Prescription::class, $patientId]);
            self::validatorId($patientId, $this->patient_primaryKey, $this->patient_table);
            if (! $prescriptions = $this->service->getAllByPatient($request, $patientId)) {
                return self::failedRead();
            }
            return self::read(PrescriptionResource::collection($prescriptions));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByPatient', 'PrescriptionController', $e);
            return self::failedRead();
        }
    }
}

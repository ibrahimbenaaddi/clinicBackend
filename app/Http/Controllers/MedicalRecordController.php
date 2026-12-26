<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StoreMedicalRecordRequest;
use App\Http\Requests\UpdateMedicalRecordRequest;
use App\Http\Resources\MedicalRecordResource;
use App\Models\MedicalRecord;
use App\services\MedicalRecordService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Throwable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;

class MedicalRecordController extends Controller
{
    use ApiResponse, Helper, LogError;

    private MedicalRecordService $service;
    private string $primaryKey = 'record_id';
    private string $table = 'medical_records';
    private string $patient_primaryKey = 'patient_id';
    private string $patient_table = 'patients';
    private string $doctor_primaryKey = 'doctor_id';
    private string $doctor_table = 'doctors';

    public function __construct()
    {
        $this->service = new MedicalRecordService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            $this->authorize('index', MedicalRecord::class);
            if (! $records = $this->service->getAllMedicalRecords($request)) {
                return self::failedRead();
            };
            return self::read(MedicalRecordResource::collection($records));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('index', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMedicalRecordRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $record = $this->service->createMedicalRecord($credentials)) {
                return self::failedCreate();
            }
            return self::create(new MedicalRecordResource($record));
        } catch (Throwable $e) {
            self::theLog('store', 'MedicalRecordController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $recordId): JsonResponse
    {
        try {
            self::validatorId($recordId, $this->primaryKey, $this->table);
            if (! $record = $this->service->getMedicalRecord($recordId)) {
                return self::failedRead();
            };
            return self::read(new MedicalRecordResource($record));
        } catch (Throwable $e) {
            self::theLog('show', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }

    public function showForPatient(int $recordId): JsonResponse
    {
        try {
            $this->authorize('showForPatient', [MedicalRecord::class, $recordId]);
            self::validatorId($recordId, $this->primaryKey, $this->table);
            if (! $record = $this->service->getMedicalRecord($recordId)) {
                return self::failedRead();
            };
            return self::read(new MedicalRecordResource($record));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForPatient', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $recordId): JsonResponse
    {
        try {
            $this->authorize('showForDoctor', [MedicalRecord::class, $recordId]);
            self::validatorId($recordId, $this->primaryKey, $this->table);
            if (! $record = $this->service->getMedicalRecord($recordId)) {
                return self::failedRead();
            };
            return self::read(new MedicalRecordResource($record));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForDoctor', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateMedicalRecordRequest $request, int $recordId): JsonResponse
    {
        try {
            $this->authorize('update', [MedicalRecord::class, $recordId]);
            self::validatorId($recordId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $record = $this->service->updateMedicalRecord($credentials, $recordId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new MedicalRecordResource($record));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'MedicalRecordController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $recordId): JsonResponse
    {
        try {
            $this->authorize('delete', [MedicalRecord::class, $recordId]);
            self::validatorId($recordId, $this->primaryKey, $this->table);
            if (! $this->service->deleteMedicalRecord($recordId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'MedicalRecordController', $e);
            return self::failedDelete();
        }
    }

    public function getAllByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('getAllByDoctor', [MedicalRecord::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $records = $this->service->getAllByDoctor($request, $doctorId)) {
                return self::failedRead();
            }
            return self::read(MedicalRecordResource::collection($records));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByDoctor', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }

    public function getAllByPatient(QueryParamRequest $request, int $patientId): JsonResponse
    {
        try {
            $this->authorize('getAllByPatient', [MedicalRecord::class, $patientId]);
            self::validatorId($patientId, $this->patient_primaryKey, $this->patient_table);
            if (! $records = $this->service->getAllByPatient($request, $patientId)) {
                return self::failedRead();
            }
            return self::read(MedicalRecordResource::collection($records));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByPatient', 'MedicalRecordController', $e);
            return self::failedRead();
        }
    }
}

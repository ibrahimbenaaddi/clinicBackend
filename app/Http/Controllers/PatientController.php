<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Requests\UpdatePatientRequest;
use App\Http\Resources\PatientResource;
use App\Models\Patient;
use App\Services\PatientService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Http\JsonResponse;
use Throwable;

class PatientController extends Controller
{
    use ApiResponse, Helper, LogError;

    private PatientService $service;
    private string $primaryKey = 'patient_id';
    private string $table = 'patients';

    public function __construct()
    {
        $this->service = new PatientService();
    }

    /**
     * Display a listing of the resource.
     */
    public function indexForAdmin(QueryParamRequest $request): JsonResponse
    {
        $this->authorize('indexForAdmin', Patient::class);
        try {
            if (! $patients = $this->service->getAllPatientsByAdmin($request)) {
                return self::failedRead();
            };
            return self::read(PatientResource::collection($patients));
        } catch (Throwable $e) {
            self::theLog('indexForAdmin', 'PatientController', $e);
            return self::failedRead();
        }
    }

    public function indexForDoctor(QueryParamRequest $request): JsonResponse
    {
        try {
            if (! $patients = $this->service->getAllPatientsByDoctor($request, $request->user()->doctor_id)) { // i used bc i have in middleware isDoctor inside Auth::setUser()
                return self::failedRead();
            };
            return self::read(PatientResource::collection($patients));
        } catch (Throwable $e) {
            self::theLog('indexForDoctor', 'PatientController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StorePatientRequest $request): JsonResponse
    {
        $this->authorize('store', Patient::class);
        try {
            $credentials = $request->validated();
            if (! $patient = $this->service->createPatient($credentials)) {
                return self::failedCreate();
            }
            return self::create(new PatientResource($patient));
        } catch (Throwable $e) {
            self::theLog('store', 'PatientController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $patientId): JsonResponse
    {
        $this->authorize('show', [Patient::class, $patientId]);
        try {
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $patient = $this->service->getPatient($patientId)) {
                return self::failedRead();
            };
            return self::read(new PatientResource($patient));
        } catch (Throwable $e) {
            self::theLog('show', 'PatientController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $patientId): JsonResponse
    {
        $this->authorize('showForDoctor', [Patient::class, $patientId]);
        try {
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $patient = $this->service->getPatient($patientId)) {
                return self::failedRead();
            };
            return self::read(new PatientResource($patient));
        } catch (Throwable $e) {
            self::theLog('showForDoctor', 'PatientController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePatientRequest $request, int $patientId): JsonResponse
    {
        $this->authorize('update', [Patient::class, $patientId]);
        try {
            self::validatorId($patientId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $patient = $this->service->updatePatient($credentials, $patientId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new PatientResource($patient));
        } catch (Throwable $e) {
            self::theLog('update', 'PatientController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $patientId): JsonResponse
    {
        $this->authorize('destroy', [Patient::class, $patientId]);
        try {
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $this->service->deletePatient($patientId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            self::theLog('destroy', 'PatientController', $e);
            return self::failedDelete();
        }
    }
}

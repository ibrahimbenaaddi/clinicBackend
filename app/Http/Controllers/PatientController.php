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
use Illuminate\Auth\Access\AuthorizationException;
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
        try {
            $this->authorize('indexForAdmin', Patient::class);
            if (! $patients = $this->service->getAllPatientsByAdmin($request)) {
                return self::failedRead();
            };
            return self::read(PatientResource::collection($patients));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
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
        try {
            $this->authorize('store', Patient::class);
            $credentials = $request->validated();
            if (! $patient = $this->service->createPatient($credentials)) {
                return self::failedCreate();
            }
            return self::create(new PatientResource($patient));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('store', 'PatientController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $patientId): JsonResponse
    {
        try {
            $this->authorize('show', [Patient::class, $patientId]);
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $patient = $this->service->getPatient($patientId)) {
                return self::failedRead();
            };
            return self::read(new PatientResource($patient));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('show', 'PatientController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $patientId): JsonResponse
    {
        try {
            $this->authorize('showForDoctor', [Patient::class, $patientId]);
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $patient = $this->service->getPatient($patientId)) {
                return self::failedRead();
            };
            return self::read(new PatientResource($patient));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForDoctor', 'PatientController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdatePatientRequest $request, int $patientId): JsonResponse
    {
        try {
            $this->authorize('update', [Patient::class, $patientId]);
            self::validatorId($patientId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $patient = $this->service->updatePatient($credentials, $patientId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new PatientResource($patient));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'PatientController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $patientId): JsonResponse
    {
        try {
            $this->authorize('destroy', Patient::class);
            self::validatorId($patientId, $this->primaryKey, $this->table);
            if (! $this->service->deletePatient($patientId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'PatientController', $e);
            return self::failedDelete();
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StoreDoctorRequest;
use App\Http\Requests\UpdateDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Models\Doctor;
use App\Services\DoctorService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;
use Illuminate\Http\JsonResponse;

class DoctorController extends Controller
{
    use ApiResponse, Helper, LogError;

    private DoctorService $service;
    private string $primaryKey = 'doctor_id';
    private string $table = 'doctors';

    public function __construct()
    {
        $this->service = new DoctorService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            if (! $doctors = $this->service->getAllDoctors($request)) {
                return self::failedRead();
            };
            return self::read(DoctorResource::collection($doctors));
        } catch (Throwable $e) {
            self::theLog('index', 'DoctorController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreDoctorRequest $request): JsonResponse
    {
        try {
            $this->authorize('store', Doctor::class);
            $credentials = $request->validated();
            if (! $doctor = $this->service->createDoctor($credentials)) {
                return self::failedCreate();
            }
            return self::create(new DoctorResource($doctor));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('store', 'DoctorController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $doctorId): JsonResponse
    {
        try {
            self::validatorId($doctorId, $this->primaryKey, $this->table);
            if (! $doctor = $this->service->getDoctor($doctorId)) {
                return self::failedRead();
            };
            return self::read(new DoctorResource($doctor));
        } catch (Throwable $e) {
            self::theLog('show', 'DoctorController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateDoctorRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('update', [Doctor::class, $doctorId]);
            self::validatorId($doctorId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $doctor = $this->service->updateDoctor($credentials, $doctorId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new DoctorResource($doctor));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'DoctorController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $doctorId): JsonResponse
    {
        try {
            $this->authorize('destroy', Doctor::class);
            self::validatorId($doctorId, $this->primaryKey, $this->table);
            if (! $this->service->deleteDoctor($doctorId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'DoctorController', $e);
            return self::failedDelete();
        }
    }
}

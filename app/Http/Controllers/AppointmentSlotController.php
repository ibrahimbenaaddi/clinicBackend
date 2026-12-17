<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StoreAppointmentSlotRequest;
use App\Http\Requests\UpdateAppointmentSlotRequest;
use App\Http\Resources\AppointmentSlotResource;
use App\Http\Resources\AvailableSlotResource;
use App\Models\AppointmentSlot;
use App\Services\AppointmentSlotService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Auth\Access\AuthorizationException;
use Throwable;
use Illuminate\Http\JsonResponse;

class AppointmentSlotController extends Controller
{
    use ApiResponse, Helper, LogError;

    private AppointmentSlotService $service;
    private string $primaryKey = 'slot_id';
    private string $table = 'appointment_slots';
    private string $doctor_primaryKey = 'doctor_id';
    private string $doctor_table = 'doctors';

    public function __construct()
    {
        $this->service = new AppointmentSlotService();
    }
    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            $this->authorize('index', AppointmentSlot::class);
            if (! $slots = $this->service->getAllSlots($request)) {
                return self::failedRead();
            };
            return self::read(AppointmentSlotResource::collection($slots));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('index', 'AppointmentSlotController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAppointmentSlotRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $slot = $this->service->createSlot($credentials)) {
                return self::failedCreate();
            }
            return self::create(new AppointmentSlotResource($slot));
        } catch (Throwable $e) {
            self::theLog('store', 'AppointmentSlotController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $slotId): JsonResponse
    {
        try {
            self::validatorId($slotId, $this->primaryKey, $this->table);
            if (! $slot = $this->service->getSlot($slotId)) {
                return self::failedRead();
            };
            $this->authorize('show', $slot);
            return self::read(new AppointmentSlotResource($slot));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('show', 'AppointmentSlotController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAppointmentSlotRequest $request, int $slotId): JsonResponse
    {
        try {
            $this->authorize('update', [AppointmentSlot::class, $slotId]);
            self::validatorId($slotId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $slot = $this->service->updateSlot($credentials, $slotId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentSlotResource($slot));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'AppointmentSlotController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $slotId): JsonResponse
    {
        try {
            $this->authorize('destroy', [AppointmentSlot::class, $slotId]);
            self::validatorId($slotId, $this->primaryKey, $this->table);
            if (! $this->service->deleteSlot($slotId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'AppointmentSlotController', $e);
            return self::failedDelete();
        }
    }

    public function availableByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $slots = $this->service->availableByDoctor($request, $doctorId)) {
                return self::failedRead();
            };
            return self::read(AvailableSlotResource::collection($slots));
        } catch (Throwable $e) {
            self::theLog('availableByDoctor', 'AppointmentSlotController', $e);
            return self::failedRead();
        }
    }

    public function getAllByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('getAllByDoctor', [AppointmentSlot::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $slots = $this->service->getAllByDoctor($request, $doctorId)) {
                return self::failedRead();
            };
            return self::read(AppointmentSlotResource::collection($slots));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByDoctor', 'AppointmentSlotController', $e);
            return self::failedRead();
        }
    }
}

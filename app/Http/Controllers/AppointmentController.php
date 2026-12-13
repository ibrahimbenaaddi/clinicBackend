<?php

namespace App\Http\Controllers;

use App\Http\Requests\QueryParamRequest;
use App\Http\Requests\StoreAppointmentRequest;
use App\Http\Requests\UpdateAppointmentRequest;
use App\Http\Resources\AppointmentResource;
use App\Models\Appointment;
use App\Services\AppointmentService;
use App\Traits\ApiResponse;
use App\Traits\Helper;
use App\Traits\LogError;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Throwable;

class AppointmentController extends Controller
{
    use ApiResponse, Helper, LogError;

    private AppointmentService $service;
    private string $primaryKey = 'appointment_id';
    private string $table = 'appointments';
    private string $patient_primaryKey = 'patient_id';
    private string $patient_table = 'patients';
    private string $doctor_primaryKey = 'doctor_id';
    private string $doctor_table = 'doctors';

    public function __construct()
    {
        $this->service = new AppointmentService();
    }

    /**
     * Display a listing of the resource.
     */
    public function index(QueryParamRequest $request): JsonResponse
    {
        try {
            $this->authorize('index', Appointment::class);
            if (! $appointments = $this->service->getAllAppointments($request)) {
                return self::failedRead();
            };
            return self::read(AppointmentResource::collection($appointments));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('index', 'AppointmentController', $e);
            return self::failedRead();
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreAppointmentRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $appointment = $this->service->createAppointment($credentials)) {
                return self::failedCreate();
            }
            return self::create(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            self::theLog('store', 'AppointmentController', $e);
            return self::failedCreate();
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(int $appointmentId): JsonResponse
    {
        try {
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            if (! $appointment = $this->service->getAppointment($appointmentId)) {
                return self::failedRead();
            };
            $this->authorize('show', $appointment);
            return self::read(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('show', 'AppointmentController', $e);
            return self::failedRead();
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateAppointmentRequest $request, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('update', Appointment::class);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            $credentials = $request->validated();
            if (! $appointment = $this->service->updateAppointment($credentials, $appointmentId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('update', 'AppointmentController', $e);
            return self::failedUpdate();
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('destroy', Appointment::class);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            if (! $this->service->deleteAppointment($appointmentId)) {
                return self::failedDelete();
            }
            return self::delete();
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('destroy', 'AppointmentController', $e);
            return self::failedDelete();
        }
    }

    // for Patient
    public function getAllByPatient(QueryParamRequest $request, int $patientId): JsonResponse
    {
        try {
            $this->authorize('getAllByPatient', [Appointment::class, $patientId]);
            self::validatorId($patientId, $this->patient_primaryKey, $this->patient_table);
            if (! $appointments = $this->service->getAllByPatient($request, $patientId)) {
                return self::failedRead();
            }
            return self::read(AppointmentResource::collection($appointments));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByPatient', 'AppointmentController', $e);
            return self::failedRead();
        }
    }

    public function cancelAppointment(int $patientId, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('cancelAppointment', [Appointment::class, $patientId]);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            self::validatorId($patientId, $this->patient_primaryKey, $this->patient_table);
            if (! $appointment = $this->service->cancelAppointment($patientId, $appointmentId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('cancelAppointment', 'AppointmentController', $e);
            return self::failedUpdate();
        }
    }

    // for Doctor
    public function getAllByDoctor(QueryParamRequest $request, int $doctorId): JsonResponse
    {
        try {
            $this->authorize('getAllByDoctor', [Appointment::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $appointments = $this->service->getAllByDoctor($request, $doctorId)) {
                return self::failedRead();
            }
            return self::read(AppointmentResource::collection($appointments));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('getAllByDoctor', 'AppointmentController', $e);
            return self::failedRead();
        }
    }

    public function showForDoctor(int $doctorId, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('showForDoctor', [Appointment::class, $doctorId]);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            if (! $appointment = $this->service->getAppointmentForDoctor($doctorId, $appointmentId)) {
                return self::failedRead();
            };
            return self::read(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('showForDoctor', 'AppointmentController', $e);
            return self::failedRead();
        }
    }

    public function confirmeAppointment(int $doctorId, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('updateStatusByDoctor', [Appointment::class, $doctorId]);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $appointment = $this->service->confirmeAppointment($doctorId, $appointmentId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('confirmeAppointment', 'AppointmentController', $e);
            return self::failedUpdate();
        }
    }

    public function noShowAppointment(int $doctorId, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('updateStatusByDoctor', [Appointment::class, $doctorId]);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $appointment = $this->service->noShowAppointment($doctorId, $appointmentId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('noShowAppointment', 'AppointmentController', $e);
            return self::failedUpdate();
        }
    }

    public function completeAppointment(int $doctorId, int $appointmentId): JsonResponse
    {
        try {
            $this->authorize('updateStatusByDoctor', [Appointment::class, $doctorId]);
            self::validatorId($appointmentId, $this->primaryKey, $this->table);
            self::validatorId($doctorId, $this->doctor_primaryKey, $this->doctor_table);
            if (! $appointment = $this->service->completeAppointment($doctorId, $appointmentId)) {
                return self::failedUpdate();
            }
            return self::updateSuccess(new AppointmentResource($appointment));
        } catch (Throwable $e) {
            if ($e instanceof AuthorizationException) {
                return self::unAuthorize();
            }
            self::theLog('completeAppointment', 'AppointmentController', $e);
            return self::failedUpdate();
        }
    }
}

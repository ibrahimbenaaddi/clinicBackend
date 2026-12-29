<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\AppointmentSlot;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AppointmentService
{
    use LogError, Searchable;

    private static array $validStatus = [
        'pending',
        'confirmed',
        'completed',
        'cancelled',
        'no_show'
    ];

    public function getAllAppointments(Request $request)
    {
        try {
            $query = Appointment::query()->with(['doctor', 'patient']);
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->WhereHas('doctor.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname',  'like', $term);
                    })
                        ->orWhereHas('patient.user', function ($uq) use ($term) {
                            $uq->where('firstname', 'like', $term)
                                ->orWhere('lastname',  'like', $term);
                        });
                });
            }
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllAppointments', 'AppointmentService', $e);
            return false;
        }
    }

    public function createAppointment(array $credentials): Appointment|false
    {
        try {
            DB::beginTransaction();

            $slot = AppointmentSlot::with('doctor')->lockForUpdate()->findOrFail($credentials['slot_id']);
            if (! $this->check_slot_is_valid($slot, $credentials['doctor_id'])) {
                DB::rollBack();
                return false;
            }
            if (! $credentials = $slot->max_patients_per_day($credentials)) {
                DB::rollBack();
                return false;
            }

            $appointment = Appointment::create($credentials);

            if (! $this->updateBookedCount($slot)) {
                DB::rollBack();
                return false;
            }

            $appointment->load(['doctor', 'patient']);
            DB::commit();
            return $appointment;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createAppointment', 'AppointmentService', $e);
            return false;
        }
    }

    public function getAppointment(int $appointmentId): Appointment|false
    {
        try {
            return Appointment::with(['doctor', 'patient', 'record', 'invoices'])->findOrFail($appointmentId);
        } catch (Throwable $e) {
            self::theLog('getAppointment', 'AppointmentService', $e);
            return false;
        }
    }

    public function updateAppointment(array $credentials, int $appointmentId): Appointment|false
    {
        try {
            DB::beginTransaction();

            $appointment = Appointment::with('appointmentSlot')->findOrFail($appointmentId);
            $oldSlot = AppointmentSlot::with('doctor')->lockForUpdate()->findOrFail($appointment->slot_id);
            $isActive = $appointment->status !== 'cancelled';

            if ($isActive) {
                if (array_key_exists('status', $credentials)) {
                    if ($credentials['status'] === 'cancelled') {
                        if (! $this->makeSlotAvailable($oldSlot)) {
                            DB::rollBack();
                            return false;
                        };
                        if (! $appointment->update($credentials)) {
                            DB::rollBack();
                            return false;
                        }
                        $appointment->refresh();
                        $appointment->load(['doctor', 'patient']);

                        DB::commit();
                        return $appointment;
                    }
                }

                if (array_key_exists('slot_id', $credentials) && array_key_exists('doctor_id', $credentials)) {
                    if ($oldSlot->slot_id !== $credentials['slot_id']) {
                        $newSlot = AppointmentSlot::with('doctor')->lockForUpdate()->findOrFail($credentials['slot_id']);
                        if (! $this->check_slot_is_valid($newSlot, $credentials['doctor_id'])) {
                            DB::rollBack();
                            return false;
                        }
                        $credentials['appointment_date'] = array_key_exists('appointment_date', $credentials) ? $credentials['appointment_date'] : $appointment->appointment_date;

                        if (! $credentials = $newSlot->max_patients_per_day($credentials)) {
                            DB::rollBack();
                            return false;
                        }
                        if (! $this->makeSlotAvailable($oldSlot) || ! $this->updateBookedCount($newSlot)) {
                            DB::rollBack();
                            return false;
                        };
                    }
                }

                if (! $appointment->update($credentials)) {
                    DB::rollBack();
                    return false;
                }

                $appointment->refresh();
                $appointment->load(['doctor', 'patient']);

                DB::commit();
                return $appointment;
            }
            DB::rollBack();
            return false;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updateAppointment', 'AppointmentService', $e);
            return false;
        }
    }

    public function deleteAppointment(int $appointmentId): bool
    {
        try {
            DB::beginTransaction();

            $appointment = Appointment::with('appointmentSlot')->findOrFail($appointmentId);

            if (!$appointment->appointmentSlot) {
                DB::rollBack();
                return false;
            }
            if (!$this->makeSlotAvailable($appointment->appointmentSlot)) {
                DB::rollBack();
                return false;
            };
            if (!$appointment->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deleteAppointment', 'AppointmentService', $e);
            return false;
        }
    }

    // for Patient
    public function getAllByPatient(Request $request, int $patientId)
    {
        try {
            $query = Appointment::query()->with(['doctor', 'patient'])->where('patient_id', $patientId);
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByPatient', 'AppointmentService', $e);
            return false;
        }
    }

    public function cancelAppointment(int $patientId, int $appointmentId): Appointment|false
    {
        try {
            DB::beginTransaction();

            $appointment = Appointment::with('appointmentSlot')->where('patient_id', $patientId)->findOrFail($appointmentId);

            if ($appointment->status === 'cancelled') {
                DB::rollBack();
                return false;
            }

            if (! $appointment->update(['status' => 'cancelled'])) {
                DB::rollBack();
                return false;
            }

            if (! $this->makeSlotAvailable($appointment->appointmentSlot)) {
                DB::rollBack();
                return false;
            };

            $appointment->refresh();
            $appointment->load(['doctor', 'patient']);

            DB::commit();
            return $appointment;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('cancelAppointment', 'AppointmentService', $e);
            return false;
        }
    }

    // for Doctor
    public function getAllByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = Appointment::query()->with(['doctor', 'patient'])->where('doctor_id', $doctorId);
            $query = self::whereQuery($query, $request, 'status', self::$validStatus);
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->WhereHas('patient.user', function ($uq) use ($term) {
                        $uq->where('firstname', 'like', $term)
                            ->orWhere('lastname',  'like', $term);
                    });
                });
            }
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllByDoctor', 'AppointmentService', $e);
            return false;
        }
    }

    public function getAppointmentForDoctor(int $doctorId, int $appointmentId): Appointment|false
    {
        try {
            return Appointment::with(['doctor', 'patient', 'record', 'invoices'])
                ->where('doctor_id', '=', $doctorId)
                ->where('appointment_id', '=', $appointmentId)
                ->firstOrFail();
        } catch (Throwable $e) {
            self::theLog('getAppointmentForDoctor', 'AppointmentService', $e);
            return false;
        }
    }

    public function updateStatusAppointment(int $doctorId, int $appointmentId, string $fnName, string $status): Appointment|false
    {
        try {
            DB::beginTransaction();

            if (! $appointment = $this->getAppointmentForDoctor($doctorId, $appointmentId)) {
                DB::rollBack();
                return false;
            };


            if (! $appointment->update(['status' => $status])) {
                DB::rollBack();
                return false;
            }

            $appointment->refresh();
            $appointment->load(['doctor', 'patient']);

            DB::commit();
            return $appointment;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog($fnName, 'AppointmentService', $e);
            return false;
        }
    }

    public function confirmeAppointment(int $doctorId, int $appointmentId): Appointment|false
    {
        return $this->updateStatusAppointment($doctorId, $appointmentId, 'confirmeAppointment', 'confirmed');
    }

    public function noShowAppointment(int $doctorId, int $appointmentId): Appointment|false
    {
        return $this->updateStatusAppointment($doctorId, $appointmentId, 'noShowAppointment', 'no_show');
    }

    public function completeAppointment(int $doctorId, int $appointmentId): Appointment|false
    {
        return $this->updateStatusAppointment($doctorId, $appointmentId, 'completeAppointment', 'completed');
    }

    private function makeSlotAvailable(AppointmentSlot $slot): bool
    {
        if ($slot->booked_count <= 0) {
            return false;
        }
        return $slot->update([
            'booked_count' => $slot->booked_count - 1,
        ]);
    }

    private function checkExpired(AppointmentSlot $slot): bool
    {
        if ($slot->isExpired()) {
            $slot->update(['status' => 'blocked']);
            return false;
        }
        return true;
    }

    private function updateBookedCount(AppointmentSlot $slot): bool
    {
        return $slot->update([
            'booked_count' => $slot->booked_count + 1,
        ]);
    }

    private function check_slot_is_valid(AppointmentSlot $slot, int $doctorId): bool
    {
        if (! $slot) {
            return false;
        }
        if ($slot->status !== 'available') {
            return false;
        }
        if (! $this->checkExpired($slot)) {
            DB::commit();
            return false;
        }
        if ($slot->doctor_id !== $doctorId) {
            return false;
        }
        return true;
    }
}

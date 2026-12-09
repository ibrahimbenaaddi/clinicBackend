<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use App\Traits\LogError;
use App\Traits\Searchable;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class PatientService
{
    use LogError, Searchable;

    public function getAllPatientsByAdmin(Request $request)
    {
        try {
            $query = Patient::query()->with('user');
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('phone', 'like', $term)
                        ->orWhere('insurance_info', 'like', $term)
                        ->orWhereHas('user', function ($uq) use ($term) {
                            $uq->where('firstname', 'like', $term)
                                ->orWhere('lastname',  'like', $term);
                        });
                });
            }
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllPatientsByAdmin', 'PatientService', $e);
            return false;
        }
    }

    public function getAllPatientsByDoctor(Request $request, int $doctorId)
    {
        try {
            $query = Patient::query()->with('user')->whereHas('appointments.doctor', function ($q) use ($doctorId) {
                $q->where('doctor_id', '=', $doctorId);
            });
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('phone', 'like', $term)
                        ->orWhere('insurance_info', 'like', $term)
                        ->orWhereHas('user', function ($uq) use ($term) {
                            $uq->where('firstname', 'like', $term)
                                ->orWhere('lastname',  'like', $term);
                        });
                });
            }
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllPatientsByDoctor', 'PatientService', $e);
            return false;
        }
    }

    public function createPatient(array $credentials): Patient|false
    {
        try {
            DB::beginTransaction();

            $userData = Arr::only($credentials, ['firstname', 'lastname', 'email', 'password']);
            $userData['password'] = Hash::make($userData['password']);
            $userData['role'] = 'patient';

            $patientData = Arr::only($credentials, ['date_birth', 'address', 'phone', 'insurance_info']);

            $patient = User::create($userData)->patient()->create($patientData); // one reason for using var $patient if some error through the creation , we can rollback
            DB::commit();
            return $patient;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createPatient', 'PatientService', $e);
            return false;
        }
    }

    public function getPatient(int $patientId): Patient|false
    {
        try {
            return Patient::with(['appointments.record.prescriptions', 'appointments.invoices', 'appointments.doctor'])->findOrFail($patientId);
        } catch (Throwable $e) {
            self::theLog('getPatient', 'PatientService', $e);
            return false;
        }
    }

    public function updatePatient(array $credentials, int $patientId): Patient|false
    {
        try {
            DB::beginTransaction();

            $patient = Patient::with('user')->findOrFail($patientId);

            $userData = Arr::only($credentials, ['firstname', 'lastname']);
            $patientData = Arr::only($credentials, ['date_birth', 'address', 'phone', 'insurance_info']);

            if (!empty($userData)) {
                if (! $patient->user()->update($userData)) {
                    DB::rollBack();
                    return false;
                }
            }

            if (!empty($patientData)) {
                if (! $patient->update($patientData)) {
                    DB::rollBack();
                    return false;
                }
            }

            $patient->refresh();

            DB::commit();
            return $patient;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updatePatient', 'PatientService', $e);
            return false;
        }
    }

    public function deletePatient(int $patientId): bool
    {
        try {
            DB::beginTransaction();

            $patient = Patient::with('user')->findOrFail($patientId);

            if (! $patient->user()->delete()) {
                DB::rollBack();
                return false;
            }
            if (! $patient->delete()) {
                DB::rollBack();
                return false;
            }
            
            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deletePatient', 'PatientService', $e);
            return false;
        }
    }
}

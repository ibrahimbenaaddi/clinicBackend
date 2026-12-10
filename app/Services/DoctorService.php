<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\User;
use App\Traits\Searchable;
use App\Traits\LogError;
use Throwable;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DoctorService
{
    use LogError, Searchable;

    private static array $validSpecializations = [
        'cardiology',
        'dermatology',
        'neurology',
        'pediatrics',
        'orthopedics',
        'ophthalmology',
    ];

    public function getAllDoctors(Request $request)
    {
        try {
            $query = Doctor::query()->with('user');
            $query = self::whereQuery($query, $request, 'specialization', self::$validSpecializations);
            if ($request->filled('search')) {
                $term = '%' . $request->query('search') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('license_number', 'like', $term)
                        ->orWhere('phone', 'like', $term)
                        ->orWhereHas('user', function ($uq) use ($term) {
                            $uq->where('firstname', 'like', $term)
                                ->orWhere('lastname',  'like', $term);
                        });
                });
            }
            $page = self::limitThePages($query, $request);
            return $query->latest()->paginate(self::$perPage, ['*'], 'page', $page);
        } catch (Throwable $e) {
            self::theLog('getAllDoctors', 'DoctorService', $e);
            return false;
        }
    }

    public function createDoctor(array $credentials): Doctor|false
    {
        try {
            DB::beginTransaction();

            $userData = Arr::only($credentials, ['firstname', 'lastname', 'email', 'password']);
            $userData['password'] = Hash::make($userData['password']);
            $userData['role'] = 'doctor';

            $doctorData = Arr::only($credentials, ['specialization', 'license_number', 'phone']);
            $doctor = User::create($userData)->doctor()->create($doctorData);

            DB::commit();
            return $doctor;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('createDoctor', 'DoctorService', $e);
            return false;
        }
    }

    public function getDoctor(int $doctorId): Doctor|false
    {
        try {
            return Doctor::with('user')->findOrFail($doctorId);
        } catch (Throwable $e) {
            self::theLog('getDoctor', 'DoctorService', $e);
            return false;
        }
    }

    public function updateDoctor(array $credentials, int $doctorId): Doctor|false
    {
        try {
            DB::beginTransaction();

            $doctor = Doctor::with('user')->findOrFail($doctorId);

            $userData = Arr::only($credentials, ['firstname', 'lastname']);
            $doctorData = Arr::only($credentials, ['specialization', 'license_number', 'phone']);

            if (!empty($userData)) {
                if (! $doctor->user()->update($userData)) {
                    DB::rollBack();
                    return false;
                }
            }
            if (!empty($doctorData)) {
                if (! $doctor->update($doctorData)) {
                    DB::rollBack();
                    return false;
                }
            }

            $doctor->refresh();
            DB::commit();
            return $doctor;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('updateDoctor', 'DoctorService', $e);
            return false;
        }
    }

    public function deleteDoctor(int $doctorId): bool
    {
        try {
            DB::beginTransaction();

            $doctor = Doctor::with('user')->findOrFail($doctorId);

            if ($doctor->appointmentSlots()->exists()) {
                if (! $doctor->appointmentSlots()->delete()) {
                    DB::rollBack();
                    return false;
                }
            }
            if (! $doctor->user()->delete()) {
                DB::rollBack();
                return false;
            }
            if (! $doctor->delete()) {
                DB::rollBack();
                return false;
            }

            DB::commit();
            return true;
        } catch (Throwable $e) {
            DB::rollBack();
            self::theLog('deleteDoctor', 'DoctorService', $e);
            return false;
        }
    }
}

<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use App\Traits\LogError;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Throwable;

class AuthPatientService
{
    use LogError;

    public function register(array $credentials): Patient|false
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
            self::theLog('register', 'AuthPatientService', $e);
            return false;
        }
    }

    public function login(array $credentials): Patient|false
    {
        try {
            if (! Auth::attempt($credentials)) {
                return false;
            }

            $user = Auth::user();
            if (! $user || $user->role !== 'patient') {
                Auth::logout();
                return false;
            }

            $patient = $user->patient;
            if (! $patient) {
                Auth::logout();
                return false;
            }

            return $patient;
        } catch (Throwable $e) {
            self::theLog('login', 'AuthPatientService', $e);
            return false;
        }
    }
}

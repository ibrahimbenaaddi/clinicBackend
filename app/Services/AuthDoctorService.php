<?php

namespace App\Services;

use App\Models\Doctor;
use App\Models\User;
use App\Traits\LogError;
use Throwable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthDoctorService
{
    use LogError;

    public function register(array $credentials): Doctor|false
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
            self::theLog('register', 'AuthDoctorService', $e);
            return false;
        }
    }

    public function login(array $credentials): Doctor|false
    {
        try {
            if (! Auth::attempt($credentials)) {
                return false;
            }

            $user = Auth::user();
            if (! $user || $user->role !== 'doctor') {
                Auth::logout();
                return false;
            }

            $doctor = $user->doctor;
            if (! $doctor) {
                Auth::logout();
                return false;
            }

            return $doctor;
        } catch (Throwable $e) {
            self::theLog('login', 'AuthDoctorService', $e);
            return false;
        }
    }
}

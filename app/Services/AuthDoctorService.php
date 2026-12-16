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
            $user = User::where('email', $credentials['email'])->first();

            if (! $user || ! Hash::check($credentials['password'], $user->password)) {
                return false;
            }

            if ($user->role !== 'doctor' || ! $user->doctor) {
                return false;
            }

            return $user->doctor;
        } catch (Throwable $e) {
            self::theLog('login', 'AuthDoctorService', $e);
            return false;
        }
    }
}

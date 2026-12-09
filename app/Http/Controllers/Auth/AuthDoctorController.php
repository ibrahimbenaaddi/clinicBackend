<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\StoreDoctorRequest;
use App\Http\Resources\DoctorResource;
use App\Services\AuthDoctorService;
use App\Traits\ApiResponse;
use App\Traits\LogError;
use Illuminate\Http\JsonResponse;
use Throwable;
use Illuminate\Http\Request;

class AuthDoctorController extends Controller
{

    use ApiResponse, LogError;

    private AuthDoctorService $service;

    public function __construct()
    {
        $this->service = new AuthDoctorService();
    }

    public function register(StoreDoctorRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $doctor = $this->service->register($credentials)) {
                return self::failedRegister();
            }

            $token = $doctor->createToken('doctorToken', ['doctor'])->plainTextToken;
            return self::registered(new DoctorResource($doctor), $token);
        } catch (Throwable $e) {
            self::theLog('register', 'AuthDoctorController', $e);
            return self::failedRegister();
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $doctor = $this->service->login($credentials)) {
                return self::failedLogin();
            }
            $token = $doctor->createToken('doctorToken', ['doctor'])->plainTextToken;
            return self::logged(new DoctorResource($doctor), $token);
        } catch (Throwable $e) {
            self::theLog('login', 'AuthDoctorController', $e);
            return self::failedLogin();
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return self::successLogout();
        } catch (Throwable $e) {
            self::theLog('logout', 'AuthDoctorController', $e);
            return self::failedLogout();
        }
    }
}

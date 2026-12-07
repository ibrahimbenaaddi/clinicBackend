<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\StorePatientRequest;
use App\Http\Resources\PatientResource;
use App\Services\AuthPatientService;
use App\Traits\ApiResponse;
use App\Traits\LogError;
use Throwable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthPatientController extends Controller
{

    use ApiResponse, LogError;

    private AuthPatientService $service;

    public function __construct()
    {
        $this->service = new AuthPatientService();
    }

    public function register(StorePatientRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $patient = $this->service->register($credentials)) {
                return self::failedRegister();
            }
            $token = $patient->createToken('patientToken', ['patient'])->plainTextToken;
            return self::registered(new PatientResource($patient), $token);
        } catch (Throwable $e) {
            self::theLog('register', 'AuthPatientController', $e);
            return self::failedRegister();
        }
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $patient = $this->service->login($credentials)) {
                return self::failedLogin();
            }
            $token = $patient->createToken('patientToken', ['patient'])->plainTextToken;
            return self::logged(new PatientResource($patient), $token);
        } catch (Throwable $e) {
            self::theLog('login', 'AuthPatientController', $e);
            return self::failedLogin();
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return self::successLogout();
        } catch (Throwable $e) {
            self::theLog('logout', 'AuthPatientController', $e);
            return self::failedLogout();
        }
    }
}

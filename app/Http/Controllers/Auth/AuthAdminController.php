<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Services\AuthAdminService;
use App\Traits\ApiResponse;
use App\Traits\LogError;
use Illuminate\Http\JsonResponse;
use Throwable;
use Illuminate\Http\Request;

class AuthAdminController extends Controller
{
    use ApiResponse, LogError;
    
    private AuthAdminService $service;

    public function __construct(){
        $this->service = new AuthAdminService();
    }

    public function login(LoginRequest $request): JsonResponse
    {
        try {
            $credentials = $request->validated();
            if (! $doctor = $this->service->login($credentials)) {
                return self::failedLogin();
            }
            $token = $doctor->createToken('adminToken', ['admin'])->plainTextToken;
            return self::logged(new UserResource($doctor), $token);
        } catch (Throwable $e) {
            self::theLog('login', 'AuthAdminController', $e);
            return self::failedLogin();
        }
    }

    public function logout(Request $request): JsonResponse
    {
        try {
            $request->user()->currentAccessToken()->delete();
            return self::successLogout();
        } catch (Throwable $e) {
            self::theLog('logout', 'AuthAdminController', $e);
            return self::failedLogout();
        }
    }
}

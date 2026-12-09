<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Guard;
use Symfony\Component\HttpFoundation\Response;

class isDoctor extends Guard
{
    use ApiResponse;
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $doctor = $this->__invoke($request);
        if (!$doctor) {
            return self::unAuth();
        }

        if ($doctor->user?->role === 'doctor' && $doctor->tokenCan('doctor')) {
            Auth::setUser($doctor);
            return $next($request);
        }

        return self::unAuth();
    }
}

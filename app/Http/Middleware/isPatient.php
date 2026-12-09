<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Laravel\Sanctum\Guard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class isPatient extends Guard
{
    use ApiResponse;

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $patient = $this->__invoke($request);
        if (! $patient) {
            return self::unAuth();
        }

        if ($patient->user?->role  === 'patient' && $patient->tokenCan('patient')) {
            Auth::setUser($patient);
            return $next($request);
        }

        return self::unAuth();
    }
}

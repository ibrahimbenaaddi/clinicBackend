<?php

namespace App\Http\Middleware;

use App\Traits\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\Guard;
use Symfony\Component\HttpFoundation\Response;

class isAdmin extends Guard
{
    use ApiResponse;
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $admin = $this->__invoke($request);
        if (!$admin) {
            return self::unAuth();
        }

        if ($admin->role === 'admin' && $admin->tokenCan('admin')) {
            Auth::setUser($admin);
            return $next($request);
        }

        return self::unAuth();
    }
}

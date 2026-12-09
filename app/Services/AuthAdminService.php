<?php

namespace App\Services;

use App\Models\User;
use App\Traits\LogError;
use Exception;
use Illuminate\Support\Facades\Auth;

class AuthAdminService
{
    use LogError;
    
    public function login(array $credentials): User|false
    {
        try {
            if (! Auth::attempt($credentials)) { 
                return false;
            }

            $admin = Auth::user();
            if (! $admin || $admin->role !== 'admin') {
                Auth::logout();
                return false;
            }

            return $admin;
        } catch (Exception $e) {
            self::theLog('login', 'AuthAdminService', $e);
            return false;
        }
    }
}
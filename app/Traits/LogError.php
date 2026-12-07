<?php

namespace App\Traits;

use Illuminate\Support\Facades\Log;
use Throwable;

trait LogError
{

    public static function theLog(string $functionName, string $className, Throwable $error): void
    {
        Log::error('error in ' . $functionName . '@' . $className);
        if(!is_null($error)){
            Log::error('error is : ' . $error->getMessage());
        }
    }
}
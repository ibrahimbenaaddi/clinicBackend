<?php

namespace App\Traits;

use App\Constants\ApiMessages;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

trait ApiResponse
{

    public static function read(JsonResource $resource): JsonResponse
    {
        $response = [
            'status' => true,
            'message' => ApiMessages::READ->success(),
            'data' => $resource,
        ];

        if ($resource->resource instanceof Paginator) {
            $response['pagination'] = [
                'current_page' => $resource->resource->currentPage(),
                'per_page' => $resource->resource->perPage(),
                'total' => $resource->resource->total(),
                'last_page' => $resource->resource->lastPage(),
            ];
        }
        return response()->json($response, 200);
    }

    public static function create(JsonResource $resource): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::CREATE->success(),
            'data' => $resource,
        ], 201);
    }

    public static function updateSuccess(JsonResource $resource): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::UPDATE->success(),
            'data' => $resource,
        ], 200);
    }

    public static function delete(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::DELETE->success(),
        ], 200);
    }

    public static function failedRead(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::READ->error(),
        ], 500);
    }

    public static function logged(JsonResource $user, string $token): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::LOGIN->success(),
            'data' => [
                'user ' => $user,
                'token' => $token,
            ]
        ], 200);
    }

    public static function registered(JsonResource $user, string $token): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::REGISTER->success(),
            'data' => [
                'user ' => $user,
                'token' => $token,
            ]
        ], 200);
    }

    public static function failedRegister(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::REGISTER->error(),
        ], 500);
    }

    public static function failedLogin(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::LOGIN->error(),
        ], 401);
    }

    public static function successLogout(): JsonResponse
    {
        return response()->json([
            'status' => true,
            'message' => ApiMessages::LOGOUT->success(),
        ], 200);
    }

    public static function failedLogout(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::LOGOUT->error(),
        ], 500);
    }

    public static function unAuth(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::AUTH->error(),
        ], 401);
    }

    public static function failedUpdate(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::UPDATE->error(),
        ], 500);
    }

    public static function failedCreate(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::CREATE->error(),
        ], 500);
    }

    public static function failedDelete(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::DELETE->error(),
        ], 500);
    }

    public static function unAuthorize(): JsonResponse
    {
        return response()->json([
            'status' => false,
            'message' => ApiMessages::AUTHORIZATION->error(),
        ],403);
    }
}

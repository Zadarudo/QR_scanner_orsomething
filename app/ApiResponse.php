<?php

namespace App;

use Symfony\Component\HttpFoundation\JsonResponse;

trait ApiResponse
{
    // success response
    protected function successResponse($data, $message = null, $code = 200): JsonResponse
    {
        return response()->json([
            'status' => 'success',
            'message' => $message,
            'data' => $data
        ], $code);
    }

    //error response
    protected function errorResponse($message = null, $code = 400): JsonResponse
    {
        return response()->json([
            'status' => 'error',
            'message' => $message,
            'data' => null,
        ], $code);
    }
}

<?php

namespace App\Helpers\Koperasi;

class ResponseHelper
{
    public static function response(bool $success, string $message, $data = null): array
    {
        $response = [
            'success' => $success,
            'message' => $message,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        return $response;
    }

    public static function json(bool $success, string $message, $data = null)
    {
        return response()->json(self::response($success, $message, $data));
    }
}

<?php

//app/Helpers/RespFmt.php

namespace App\Helpers;

class RespFmt
{
    public const SUCCESS = 'success';
    public const FAIL = 'fail';
    public const ERROR = 'error';

    // 2xx Success
    public const HTTP_OK = 200;
    public const HTTP_CREATED = 201;
    public const HTTP_NO_CONTENT = 204;

    // 4xx Client Errors
    public const HTTP_BAD_REQUEST = 400;
    public const HTTP_UNAUTHORIZED = 401;
    public const HTTP_PAYMENT_REQUIRED = 402;
    public const HTTP_FORBIDDEN = 403;
    public const HTTP_NOT_FOUND = 404;
    public const HTTP_METHOD_NOT_ALLOWED = 405;
    public const HTTP_CONFLICT = 409;
    public const HTTP_UNPROCESSABLE_ENTITY = 422; // Validation errors
    public const HTTP_TOO_MANY_REQUESTS = 429;    // Rate limiting

    // 5xx Server Errors
    public const HTTP_INTERNAL_SERVER_ERROR = 500;
    public const HTTP_BAD_GATEWAY = 502;
    public const HTTP_SERVICE_UNAVAILABLE = 503;


    public static function success(string $message = 'success', $data = null, int $code = self::HTTP_OK)
    {
        return self::render(self::SUCCESS, $code, $message, $data);
    }

    public static function fail(string $message = 'fail', $data = null, int $code = self::HTTP_BAD_REQUEST)
    {
        return self::render(self::FAIL, $code, $message, $data);
    }

    public static function error(string $message = 'error', $data = null, int $code = self::HTTP_INTERNAL_SERVER_ERROR)
    {
        return self::render(self::ERROR, $code, $message, $data);
    }

    public static function render(string $status, int $code, string $message, $data = null)
    {
        $res = [
            'status' => $status,
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ];

        return response()->json($res, $code);
    }
}

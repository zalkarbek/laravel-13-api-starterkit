<?php

namespace App\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ApiErrorResponse
{
    public static function matches(Request $request): bool
    {
        return $request->is('api', 'api/*');
    }

    public static function render(Response $response, Throwable $exception, Request $request): Response
    {
        $status = $response->getStatusCode();

        if (! self::matches($request) || $status < 400) {
            return $response;
        }

        $code = match ($status) {
            400 => 'bad_request',
            401 => 'unauthenticated',
            403 => 'forbidden',
            404 => 'not_found',
            405 => 'method_not_allowed',
            409 => 'conflict',
            422 => $exception instanceof ValidationException ? 'validation_failed' : 'unprocessable_content',
            429 => 'rate_limit_exceeded',
            default => $status >= 500 ? 'server_error' : 'request_failed',
        };

        $error = [
            'code' => $code,
            'message' => $status >= 500 ? 'Server error.' : (Response::$statusTexts[$status] ?? 'Request failed.'),
        ];

        if ($exception instanceof ValidationException) {
            $error['details'] = $exception->errors();
        }

        $headers = array_intersect_key($response->headers->all(), array_flip([
            'allow', 'retry-after', 'www-authenticate', 'x-ratelimit-limit', 'x-ratelimit-remaining',
        ]));

        if ($status === 401 && ! isset($headers['www-authenticate'])) {
            $headers['www-authenticate'] = ['Bearer'];
        }

        return new JsonResponse(['error' => $error], $status, $headers);
    }
}

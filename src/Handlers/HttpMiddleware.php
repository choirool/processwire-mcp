<?php
namespace App\Handlers;

/**
 * Minimal middleware helpers used by the server HTTP transport.
 */
class HttpMiddleware
{
    // $request is expected to be a PSR-7 request when used with an HTTP transport.
    // We avoid hard typing to keep the scaffold usable when PSR interfaces are not installed.
    public static function requireAuth($request, string $token): ?array
    {
        $auth = $request->getHeaderLine('Authorization');
        if (!$auth) {
            return self::forbiddenResponse('missing authorization header');
        }

        // Accept 'Bearer <token>' or raw token
        if (stripos($auth, 'Bearer ') === 0) {
            $headerToken = trim(substr($auth, 7));
        } else {
            $headerToken = trim($auth);
        }

        if ($headerToken !== $token) {
            return self::forbiddenResponse('invalid token');
        }

        return null; // ok
    }

    public static function forbiddenResponse(string $reason): array
    {
        return ['status' => 403, 'headers' => ['Content-Type' => 'application/json'], 'body' => json_encode(['error' => 'forbidden', 'reason' => $reason])];
    }
}

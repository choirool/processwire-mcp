<?php
namespace App\Utils;

use RuntimeException;

class PermissionGuard
{
    /**
     * Assert the current context is allowed to perform write operations.
     * When ProcessWire is available this checks the current user roles.
     * Otherwise it checks for a valid server auth token provided in $opts['auth_token'].
     *
     * @param mixed $page The page object or null
     * @param array $opts Options, e.g. ['auth_token' => '...']
     * @param array $config Optional server config (can contain auth_token)
     * @throws RuntimeException when permission is denied
     * @return bool true when allowed
     */
    public static function assertCanWrite($page = null, array $opts = [], array $config = []): bool
    {
        // If ProcessWire user available, check role
        if (function_exists('wire')) {
            $wire = \wire();
            if (is_object($wire) && isset($wire->user)) {
                $user = $wire->user;
                // try common checks: isSuperuser or hasRole('admin') or hasRole('editor')
                if (method_exists($user, 'isSuperuser') && $user->isSuperuser()) return true;
                if (method_exists($user, 'hasRole')) {
                    if ($user->hasRole('admin') || $user->hasRole('editor') || $user->hasRole('developer')) return true;
                }
            }
        }

        // Fallback: check server-level auth token (config or env)
        $expected = $config['auth_token'] ?? getenv('MCP_AUTH_TOKEN') ?: null;
        $provided = $opts['auth_token'] ?? null;

        if ($expected && $provided && hash_equals((string)$expected, (string)$provided)) {
            return true;
        }

        throw new RuntimeException('permission_denied');
    }
}

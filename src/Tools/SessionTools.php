<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\SessionService;

class SessionTools
{
    protected static function svc(): SessionService
    {
        static $s = null;
        if ($s === null) $s = new SessionService();
        return $s;
    }

    #[McpTool(name: 'get_session_variable', description: 'Get session variable by key')]
    public static function getSessionVariable(array $input): array
    {
        $key = $input['key'] ?? null; $default = $input['default'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => true, 'value' => self::svc()->getSessionVariable($key, $default)];
    }

    #[McpTool(name: 'set_session_variable', description: 'Set session variable')]
    public static function setSessionVariable(array $input): array
    {
        $key = $input['key'] ?? null; $value = $input['value'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => (bool)self::svc()->setSessionVariable($key, $value)];
    }

    #[McpTool(name: 'remove_session_variable', description: 'Remove session variable')]
    public static function removeSessionVariable(array $input): array
    {
        $key = $input['key'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => (bool)self::svc()->removeSessionVariable($key)];
    }

    #[McpTool(name: 'login_user', description: 'Login user (simulate or attempt real)')]
    public static function loginUser(array $input): array
    {
        $username = $input['username'] ?? null; $password = $input['password'] ?? null; $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        if (!$username || !$password) return ['success' => false, 'error' => 'missing_credentials'];
        return self::svc()->loginUser($username, $password, $simulate);
    }

    #[McpTool(name: 'logout_user', description: 'Logout current user')]
    public static function logoutUser(array $input = []): array
    {
        return ['success' => (bool)self::svc()->logoutUser()];
    }

    #[McpTool(name: 'is_user_logged_in', description: 'Is a user logged in?')]
    public static function isUserLoggedIn(array $input = []): array
    {
        return ['success' => true, 'value' => self::svc()->isUserLoggedIn()];
    }

    #[McpTool(name: 'redirect_to', description: 'Request a redirect')]
    public static function redirectTo(array $input): array
    {
        $url = $input['url'] ?? null;
        if (!$url) return ['success' => false, 'error' => 'missing_url'];
        $res = self::svc()->redirectTo($url);
        return ['success' => true, 'redirect' => $res];
    }
}

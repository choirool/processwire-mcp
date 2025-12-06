<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\UserService;
use App\Utils\PermissionGuard;

class UserTools
{
    protected static function service(): UserService
    {
        static $s = null;
        if ($s === null) $s = new UserService();
        return $s;
    }

    #[McpTool(name: 'get_current_user', description: 'Return current user info')]
    public static function getCurrentUser(array $input = []): array
    {
        return ['success' => true, 'user' => self::service()->getCurrentUser()];
    }

    #[McpTool(name: 'list_users', description: 'List user accounts')]
    public static function listUsers(array $input = []): array
    {
        $limit = isset($input['limit']) ? (int)$input['limit'] : 50;
        return self::service()->listUsers($limit);
    }

    #[McpTool(name: 'create_user', description: 'Create a new user (requires permissions)')]
    public static function createUser(array $input): array
    {
        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::service()->createUser(['name' => $input['name'] ?? null, 'email' => $input['email'] ?? null, 'password' => $input['password'] ?? null], $simulate);
    }

    #[McpTool(name: 'update_user_fields', description: 'Update fields on a user (requires permissions)')]
    public static function updateUserFields(array $input): array
    {
        $id = $input['id'] ?? null;
        $fields = $input['fields'] ?? null;
        if (!$id || !is_array($fields)) return ['success' => false, 'error' => 'missing_id_or_fields'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $user = self::service()->getUserById($id);
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        return self::service()->updateUserFields($user, $fields, $simulate);
    }

    #[McpTool(name: 'change_user_password', description: 'Change a user password (requires permissions)')]
    public static function changeUserPassword(array $input): array
    {
        $id = $input['id'] ?? null;
        $password = $input['password'] ?? null;
        if (!$id || !$password) return ['success' => false, 'error' => 'missing_id_or_password'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $user = self::service()->getUserById($id);
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        return self::service()->changeUserPassword($user, $password, $simulate);
    }

    #[McpTool(name: 'delete_user', description: 'Delete a user (requires permissions)')]
    public static function deleteUser(array $input): array
    {
        $id = $input['id'] ?? null;
        if (!$id) return ['success' => false, 'error' => 'missing_id'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $user = self::service()->getUserById($id);
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        return self::service()->deleteUser($user, $simulate);
    }

    #[McpTool(name: 'add_role_to_user', description: 'Add a role to a user (requires permissions)')]
    public static function addRoleToUser(array $input): array
    {
        $id = $input['id'] ?? null; $role = $input['role'] ?? null;
        if (!$id || !$role) return ['success' => false, 'error' => 'missing_id_or_role'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $user = self::service()->getUserById($id);
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        return self::service()->addRoleToUser($user, $role);
    }

    #[McpTool(name: 'remove_role_from_user', description: 'Remove a role from a user (requires permissions)')]
    public static function removeRoleFromUser(array $input): array
    {
        $id = $input['id'] ?? null; $role = $input['role'] ?? null;
        if (!$id || !$role) return ['success' => false, 'error' => 'missing_id_or_role'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $user = self::service()->getUserById($id);
        if (!$user) return ['success' => false, 'error' => 'not_found'];
        return self::service()->removeRoleFromUser($user, $role);
    }
}

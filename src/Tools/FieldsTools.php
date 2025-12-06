<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\FieldService;
use App\Utils\PermissionGuard;

class FieldsTools
{
    protected static function svc(): FieldService
    {
        static $s = null;
        if ($s === null) $s = new FieldService();
        return $s;
    }

    #[McpTool(name: 'list_fields', description: 'List available fields')]
    public static function listFields(array $input = []): array
    {
        return self::svc()->listFields();
    }

    #[McpTool(name: 'get_field', description: 'Get field metadata by name')]
    public static function getField(array $input): array
    {
        $name = $input['name'] ?? null;
        if (!$name) return ['success' => false, 'error' => 'missing_name'];
        return self::svc()->getField($name);
    }

    #[McpTool(name: 'create_field', description: 'Create field (requires permission)')]
    public static function createField(array $input): array
    {
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $name = $input['name'] ?? null;
        $type = $input['type'] ?? 'Text';
        return self::svc()->createField(['name' => $name, 'type' => $type], $simulate);
    }

    #[McpTool(name: 'update_field', description: 'Update field (requires permission)')]
    public static function updateField(array $input): array
    {
        $name = $input['name'] ?? null; $props = $input['props'] ?? [];
        if (!$name || !is_array($props)) return ['success' => false, 'error' => 'missing_name_or_props'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->updateField($name, $props, $simulate);
    }

    #[McpTool(name: 'delete_field', description: 'Delete field (requires permission)')]
    public static function deleteField(array $input): array
    {
        $name = $input['name'] ?? null;
        if (!$name) return ['success' => false, 'error' => 'missing_name'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->deleteField($name, $simulate);
    }

    #[McpTool(name: 'clone_field', description: 'Clone a field (requires permission)')]
    public static function cloneField(array $input): array
    {
        $name = $input['name'] ?? null; $newName = $input['new_name'] ?? null;
        if (!$name || !$newName) return ['success' => false, 'error' => 'missing_name_or_new_name'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->cloneField($name, $newName, $simulate);
    }
}

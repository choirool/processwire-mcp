<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\TemplateService;
use App\Utils\PermissionGuard;

class TemplatesTools
{
    protected static function svc(): TemplateService
    {
        static $s = null;
        if ($s === null) $s = new TemplateService();
        return $s;
    }

    #[McpTool(name: 'list_templates', description: 'List templates')]
    public static function listTemplates(array $input = []): array
    {
        return self::svc()->listTemplates();
    }

    #[McpTool(name: 'get_template', description: 'Get template metadata')]
    public static function getTemplate(array $input): array
    {
        $id = $input['id'] ?? ($input['name'] ?? null);
        if (!$id) return ['success' => false, 'error' => 'missing_identifier'];
        return self::svc()->getTemplate($id);
    }

    #[McpTool(name: 'create_template', description: 'Create template (requires permission)')]
    public static function createTemplate(array $input): array
    {
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->createTemplate(['name' => $input['name'] ?? null], $simulate);
    }

    #[McpTool(name: 'update_template', description: 'Update template (requires permission)')]
    public static function updateTemplate(array $input): array
    {
        $id = $input['id'] ?? ($input['name'] ?? null);
        $props = $input['props'] ?? [];
        if (!$id || !is_array($props)) return ['success' => false, 'error' => 'missing_identifier_or_props'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->updateTemplate($id, $props, $simulate);
    }

    #[McpTool(name: 'delete_template', description: 'Delete template (requires permission)')]
    public static function deleteTemplate(array $input): array
    {
        $id = $input['id'] ?? ($input['name'] ?? null);
        if (!$id) return ['success' => false, 'error' => 'missing_identifier'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->deleteTemplate($id, $simulate);
    }

    #[McpTool(name: 'add_fields_to_template', description: 'Add fields to a template (requires permission)')]
    public static function addFieldsToTemplate(array $input): array
    {
        $template = $input['template'] ?? null; $fields = $input['fields'] ?? [];
        if (!$template || !is_array($fields)) return ['success' => false, 'error' => 'missing_template_or_fields'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->addFieldsToTemplate($template, $fields, $simulate);
    }

    #[McpTool(name: 'remove_field_from_template', description: 'Remove field from template (requires permission)')]
    public static function removeFieldFromTemplate(array $input): array
    {
        $template = $input['template'] ?? null; $field = $input['field'] ?? null;
        if (!$template || !$field) return ['success' => false, 'error' => 'missing_template_or_field'];
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $input['auth_token'] ?? null], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::svc()->removeFieldFromTemplate($template, $field, $simulate);
    }
}

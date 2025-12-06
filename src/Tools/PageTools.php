<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\PageService;
use App\Utils\PermissionGuard;

/**
 * PageTools — MCP tool implementations for $page operations.
 */
class PageTools
{
    protected static function service(): PageService
    {
        static $s = null;
        if ($s === null) $s = new PageService();
        return $s;
    }

    #[McpTool(name: 'get_current_page', description: 'Return canonical page information')]
    public static function getCurrentPage(array $input = []): array
    {
        $id = $input['id'] ?? ($input['page_id'] ?? null);
        $path = $input['path'] ?? null;
        $selector = $input['selector'] ?? null;

        $identifier = $id ?: $path ?: $selector ?: null;
        if (!$identifier) {
            // If ProcessWire is available try to return $page
            if (function_exists('wire')) {
                $wire = \wire();
                if (isset($wire->page)) {
                    return PageTools::service()->toArray($wire->page);
                }
            }
            return ['success' => false, 'error' => 'missing_identifier'];
        }

        $page = PageTools::service()->getPage($identifier);
        return PageTools::service()->toArray($page);
    }

    #[McpTool(name: 'get_page_parent', description: 'Return parent information for a page')]
    public static function getPageParent(array $input): array
    {
        $identifier = $input['id'] ?? $input['path'] ?? $input['selector'] ?? null;
        if (!$identifier) return ['success' => false, 'error' => 'missing_identifier'];

        $page = PageTools::service()->getPage($identifier);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        $parent = PageTools::service()->getParent($page);
        if (!$parent) return ['success' => false, 'error' => 'parent_not_found'];
        return ['success' => true, 'parent' => PageTools::service()->toArray($parent)['page'] ?? $parent];
    }

    #[McpTool(name: 'get_page_children', description: 'Return children for a page')]
    public static function getPageChildren(array $input): array
    {
        $identifier = $input['id'] ?? $input['path'] ?? $input['selector'] ?? null;
        $depth = isset($input['depth']) ? (int)$input['depth'] : 1;
        $limit = isset($input['limit']) ? (int)$input['limit'] : 50;
        $selector = $input['selector'] ?? null;

        if (!$identifier) return ['success' => false, 'error' => 'missing_identifier'];

        $page = PageTools::service()->getPage($identifier);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        $children = PageTools::service()->getChildren($page, $depth, $limit, $selector);
        return ['success' => true, 'total' => count($children), 'children' => $children];
    }

    #[McpTool(name: 'get_page_template', description: 'Return template metadata for a page')]
    public static function getPageTemplate(array $input): array
    {
        $identifier = $input['id'] ?? $input['path'] ?? $input['selector'] ?? null;
        if (!$identifier) return ['success' => false, 'error' => 'missing_identifier'];

        $page = PageTools::service()->getPage($identifier);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        return PageTools::service()->getTemplateMeta($page);
    }

    #[McpTool(name: 'get_page_fields', description: 'Return field values for a page')]
    public static function getPageFields(array $input): array
    {
        $identifier = $input['id'] ?? $input['path'] ?? $input['selector'] ?? null;
        $fields = $input['fields'] ?? null;
        $includeMeta = isset($input['include_field_meta']) ? (bool)$input['include_field_meta'] : false;

        if (!$identifier) return ['success' => false, 'error' => 'missing_identifier'];

        $page = PageTools::service()->getPage($identifier);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        if (is_string($fields)) $fields = array_map('trim', explode(',', $fields));

        return PageTools::service()->getFields($page, $fields, $includeMeta);
    }

    #[McpTool(name: 'update_page_field', description: 'Update a single field on a page (requires permission)')]
    public static function updatePageField(array $input): array
    {
        $identifier = $input['id'] ?? $input['path'] ?? $input['selector'] ?? null;
        $field = $input['field'] ?? null;
        $value = $input['value'] ?? null;
        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;

        if (!$identifier || !$field) return ['success' => false, 'error' => 'missing_identifier_or_field'];

        $page = PageTools::service()->getPage($identifier);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        // Check permissions — allow override by passing auth_token in request
        try {
            PermissionGuard::assertCanWrite($page, $input, $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        return PageTools::service()->updateField($page, $field, $value, $simulate);
    }
}

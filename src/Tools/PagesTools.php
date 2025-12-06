<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\PageService;
use App\Utils\PermissionGuard;

class PagesTools
{
    protected static function service(): PageService
    {
        static $s = null;
        if ($s === null) $s = new PageService();
        return $s;
    }

    #[McpTool(name: 'get_page_by_id', description: 'Retrieve a page by id')]
    public static function getPageById(array $input): array
    {
        $id = $input['id'] ?? null;
        if (!$id) return ['success' => false, 'error' => 'missing_id'];

        $page = self::service()->getPage($id);
        return self::service()->toArray($page);
    }

    #[McpTool(name: 'get_page_by_path', description: 'Retrieve a page by path')]
    public static function getPageByPath(array $input): array
    {
        $path = $input['path'] ?? null;
        if (!$path) return ['success' => false, 'error' => 'missing_path'];

        $page = self::service()->getPage($path);
        return self::service()->toArray($page);
    }

    #[McpTool(name: 'find_pages', description: 'Find pages by selector or query')]
    public static function findPages(array $input): array
    {
        $selector = $input['selector'] ?? null;
        $limit = isset($input['limit']) ? (int)$input['limit'] : 50;
        if (!$selector) return ['success' => false, 'error' => 'missing_selector'];

        // In absence of real PW, treat selector as path prefix
        if (function_exists('wire') && method_exists(\wire()->pages, 'find')) {
            try {
                $pages = \wire()->pages->find($selector);
                $out = [];
                $count = 0;
                foreach ($pages as $p) {
                    if ($count++ >= $limit) break;
                    $out[] = self::service()->toArray($p)['page'] ?? null;
                }
                return ['success' => true, 'total' => count($out), 'pages' => $out];
            } catch (\Throwable $e) {
                return ['success' => false, 'error' => 'find_failed', 'details' => $e->getMessage()];
            }
        }

        // Shim response: if selector is a path prefix, simulate pages
        $out = [];
        for ($i = 1; $i <= min(3, $limit); $i++) {
            $out[] = ['id' => 100 + $i, 'title' => "Found {$i}", 'path' => rtrim($selector, '/') . '/found-' . $i];
        }
        return ['success' => true, 'total' => count($out), 'pages' => $out];
    }

    #[McpTool(name: 'create_page', description: 'Create a new page')]
    public static function createPage(array $input): array
    {
        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $data = ['title' => $input['title'] ?? null, 'template' => $input['template'] ?? null, 'parent' => $input['parent'] ?? null];
        return self::service()->createPage($data, $simulate);
    }

    #[McpTool(name: 'update_page_fields', description: 'Update multiple fields on a page')]
    public static function updatePageFields(array $input): array
    {
        $id = $input['id'] ?? null;
        $fields = $input['fields'] ?? null;
        if (!$id || !$fields || !is_array($fields)) return ['success' => false, 'error' => 'missing_id_or_fields'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        $page = self::service()->getPage($id);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        return self::service()->updateFields($page, $fields, $simulate);
    }

    #[McpTool(name: 'delete_page', description: 'Delete a page')]
    public static function deletePage(array $input): array
    {
        $id = $input['id'] ?? null;
        if (!$id) return ['success' => false, 'error' => 'missing_id'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $page = self::service()->getPage($id);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::service()->deletePage($page, $simulate);
    }

    #[McpTool(name: 'duplicate_page', description: 'Duplicate a page')]
    public static function duplicatePage(array $input): array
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
        $page = self::service()->getPage($id);
        if (!$page) return ['success' => false, 'error' => 'not_found'];
        return self::service()->duplicatePage($page, $simulate);
    }

    #[McpTool(name: 'move_page', description: 'Move a page to a new parent')]
    public static function movePage(array $input): array
    {
        $id = $input['id'] ?? null;
        $newParent = $input['new_parent'] ?? null; // id or path
        if (!$id || !$newParent) return ['success' => false, 'error' => 'missing_id_or_parent'];

        $token = $input['auth_token'] ?? null;
        try {
            PermissionGuard::assertCanWrite(null, ['auth_token' => $token], $GLOBALS['config'] ?? (file_exists(__DIR__ . '/../../config.php') ? require __DIR__ . '/../../config.php' : []));
        } catch (\Throwable $e) {
            return ['success' => false, 'error' => 'permission_denied'];
        }

        $page = self::service()->getPage($id);
        if (!$page) return ['success' => false, 'error' => 'not_found'];

        $simulate = isset($input['simulate']) ? (bool)$input['simulate'] : false;
        return self::service()->movePage($page, $newParent, $simulate);
    }
}

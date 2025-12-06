<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\InputService;

class InputTools
{
    protected static function svc(): InputService
    {
        static $s = null;
        if ($s === null) $s = new InputService();
        return $s;
    }

    #[McpTool(name: 'get_query_param', description: 'Get a query string parameter')]
    public static function getQueryParam(array $input): array
    {
        $key = $input['key'] ?? null;
        $default = $input['default'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => true, 'value' => self::svc()->getQueryParam($key, $default)];
    }

    #[McpTool(name: 'get_post_param', description: 'Get a POST body parameter')]
    public static function getPostParam(array $input): array
    {
        $key = $input['key'] ?? null;
        $default = $input['default'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => true, 'value' => self::svc()->getPostParam($key, $default)];
    }

    #[McpTool(name: 'get_cookie_param', description: 'Get a cookie parameter')]
    public static function getCookieParam(array $input): array
    {
        $key = $input['key'] ?? null;
        $default = $input['default'] ?? null;
        if (!$key) return ['success' => false, 'error' => 'missing_key'];
        return ['success' => true, 'value' => self::svc()->getCookieParam($key, $default)];
    }

    #[McpTool(name: 'get_url_segment', description: 'Get a URL segment (0-indexed)')]
    public static function getUrlSegment(array $input): array
    {
        $index = isset($input['index']) ? (int)$input['index'] : 0;
        return ['success' => true, 'value' => self::svc()->getUrlSegment($index)];
    }

    #[McpTool(name: 'get_page_number', description: 'Get current page number from input')]
    public static function getPageNumber(array $input): array
    {
        $default = isset($input['default']) ? (int)$input['default'] : 1;
        return ['success' => true, 'value' => self::svc()->getPageNumber($default)];
    }
}

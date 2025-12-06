<?php
namespace App\Tools;

use Mcp\Server\Attribute\McpTool;
use App\Services\SanitizerService;

class SanitizerTools
{
    protected static function svc(): SanitizerService
    {
        static $s = null;
        if ($s === null) $s = new SanitizerService();
        return $s;
    }

    #[McpTool(name: 'sanitize_text', description: 'Sanitize text')]
    public static function sanitizeText(array $input): array
    {
        $value = $input['value'] ?? '';
        $max = isset($input['max']) ? (int)$input['max'] : 0;
        return ['success' => true, 'value' => self::svc()->sanitizeText($value, $max)];
    }

    #[McpTool(name: 'sanitize_int', description: 'Sanitize int')]
    public static function sanitizeInt(array $input): array
    {
        $value = $input['value'] ?? null; $default = $input['default'] ?? 0;
        return ['success' => true, 'value' => self::svc()->sanitizeInt($value, $default)];
    }

    #[McpTool(name: 'sanitize_float', description: 'Sanitize float')]
    public static function sanitizeFloat(array $input): array
    {
        $value = $input['value'] ?? null; $default = (float)($input['default'] ?? 0.0);
        return ['success' => true, 'value' => self::svc()->sanitizeFloat($value, $default)];
    }

    #[McpTool(name: 'sanitize_email', description: 'Sanitize email')]
    public static function sanitizeEmail(array $input): array
    {
        $value = $input['value'] ?? null;
        $res = self::svc()->sanitizeEmail($value);
        return ['success' => (bool)$res, 'value' => $res];
    }

    #[McpTool(name: 'sanitize_url', description: 'Sanitize URL')]
    public static function sanitizeUrl(array $input): array
    {
        $value = $input['value'] ?? null;
        $res = self::svc()->sanitizeUrl($value);
        return ['success' => (bool)$res, 'value' => $res];
    }

    #[McpTool(name: 'sanitize_boolean', description: 'Sanitize boolean')]
    public static function sanitizeBoolean(array $input): array
    {
        $value = $input['value'] ?? null;
        return ['success' => true, 'value' => self::svc()->sanitizeBoolean($value)];
    }

    #[McpTool(name: 'sanitize_date', description: 'Sanitize date')]
    public static function sanitizeDate(array $input): array
    {
        $value = $input['value'] ?? null;
        $res = self::svc()->sanitizeDate($value);
        return ['success' => (bool)$res, 'value' => $res];
    }
}

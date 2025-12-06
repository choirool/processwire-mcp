<?php
namespace App\Services;

/**
 * SanitizerService — wraps ProcessWire sanitizer when present, otherwise uses native PHP filters
 */
class SanitizerService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    protected function hasSanitizer(): bool
    {
        return is_object($this->wire) && property_exists($this->wire, 'sanitizer');
    }

    public function sanitizeText($value, int $maxLen = 0)
    {
        if ($this->hasSanitizer()) return $this->wire->sanitizer->text($value);
        $v = strip_tags((string)$value);
        if ($maxLen > 0) $v = mb_substr($v, 0, $maxLen);
        return $v;
    }

    public function sanitizeInt($value, int $default = 0)
    {
        if ($this->hasSanitizer()) return (int)$this->wire->sanitizer->int($value);
        if (filter_var($value, FILTER_VALIDATE_INT) === false) return $default;
        return (int)$value;
    }

    public function sanitizeFloat($value, float $default = 0.0)
    {
        if ($this->hasSanitizer()) return (float)$this->wire->sanitizer->float($value);
        if (!is_numeric($value)) return $default;
        return (float)$value;
    }

    public function sanitizeEmail($value)
    {
        if ($this->hasSanitizer()) return $this->wire->sanitizer->email($value);
        return filter_var($value, FILTER_VALIDATE_EMAIL) ? (string)$value : null;
    }

    public function sanitizeUrl($value)
    {
        if ($this->hasSanitizer()) return $this->wire->sanitizer->url($value);
        return filter_var($value, FILTER_VALIDATE_URL) ? (string)$value : null;
    }

    public function sanitizeBoolean($value)
    {
        if ($this->hasSanitizer()) return (bool)$this->wire->sanitizer->boolean($value);
        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? false;
    }

    public function sanitizeDate($value)
    {
        if ($this->hasSanitizer()) return $this->wire->sanitizer->date($value);
        // basic ISO date validation
        $ts = strtotime((string)$value);
        if ($ts === false) return null;
        return date('Y-m-d', $ts);
    }
}

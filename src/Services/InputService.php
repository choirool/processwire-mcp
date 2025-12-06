<?php
namespace App\Services;

/**
 * InputService — abstraction to read query/post/cookie params and URL segments.
 * Uses ProcessWire's input API when available, otherwise falls back to PHP globals.
 */
class InputService
{
    protected $wire;

    public function __construct()
    {
        $this->wire = function_exists('wire') ? \wire() : null;
    }

    public function getQueryParam(string $key, $default = null)
    {
        if ($this->wire && isset($this->wire->input) && method_exists($this->wire->input, 'get')) {
            return $this->wire->input->get($key) ?? $default;
        }
        return $_GET[$key] ?? $default;
    }

    public function getPostParam(string $key, $default = null)
    {
        if ($this->wire && isset($this->wire->input) && method_exists($this->wire->input, 'post')) {
            return $this->wire->input->post($key) ?? $default;
        }
        return $_POST[$key] ?? $default;
    }

    public function getCookieParam(string $key, $default = null)
    {
        if ($this->wire && isset($this->wire->input) && method_exists($this->wire->input, 'cookie')) {
            return $this->wire->input->cookie($key) ?? $default;
        }
        return $_COOKIE[$key] ?? $default;
    }

    public function getUrlSegment(int $index)
    {
        if ($this->wire && isset($this->wire->input) && method_exists($this->wire->input, 'urlSegment')) {
            return $this->wire->input->urlSegment($index);
        }

        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $parts = array_values(array_filter(explode('/', parse_url($uri, PHP_URL_PATH))));
        return $parts[$index] ?? null;
    }

    public function getPageNumber(int $default = 1): int
    {
        if ($this->wire && isset($this->wire->input) && method_exists($this->wire->input, 'pageNum')) {
            return (int)$this->wire->input->pageNum();
        }
        $pn = $_GET['pagenum'] ?? $_GET['page'] ?? null;
        return $pn ? (int)$pn : $default;
    }
}

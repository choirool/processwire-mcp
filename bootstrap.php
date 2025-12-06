<?php
// Minimal bootstrap to bring ProcessWire's API into scope when the project
// is installed next to a ProcessWire site. This file is intentionally defensive
// so the scaffold can be used for development/test without a full ProcessWire instance.

declare(strict_types=1);

// optionally use a vendor autoload if present
if (file_exists(__DIR__ . '/vendor/autoload.php')) {
    require __DIR__ . '/vendor/autoload.php';
}

$pwSiteIndex = __DIR__ . '/site/index.php';
if (file_exists($pwSiteIndex)) {
    // Boot ProcessWire if available — this will populate the global API variables
    require $pwSiteIndex;
    // expose a shorthand if the ProcessWire environment loaded
    if (function_exists('wire')) {
        $wire = wire();
    }
} else {
    // ProcessWire not found — provide a lightweight shim for local tests.
    // The php-mcp server tools should treat absence of ProcessWire as a no-op
    // until developers point the scaffold at a real ProcessWire installation.
    if (!function_exists('wire')) {
        function wire() {
            static $fake = null;
            if ($fake === null) {
                $fake = new \stdClass();
            }
            return $fake;
        }
    }
    $wire = wire();
}

return $wire;

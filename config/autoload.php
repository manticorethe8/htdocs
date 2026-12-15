<?php
/**
 * PSR-4 Style Autoloader
 * Washington Healthcare EMDM
 * Maps class names directly to file paths in core/ and config/ directories.
 */

spl_autoload_register(function (string $class): void {
    // Define directories to search for classes
    $searchDirs = [
        __DIR__ . '/../core/',
        __DIR__ . '/',
    ];

    foreach ($searchDirs as $dir) {
        $file = $dir . $class . '.php';
        if (file_exists($file)) {
            require_once $file;
            return;
        }
    }

    // Class not found — log for debugging (optional)
    // error_log("[AUTOLOAD] Class not found: {$class}");
});

<?php

declare(strict_types=1);

(static function (): void {
    $files = [
        __DIR__ . '/Generation/functions.php',
        __DIR__ . '/Migration/functions.php',
    ];

    foreach ($files as $file) {
        require_once $file;
    }
})();

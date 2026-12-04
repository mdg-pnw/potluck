<?php
/**
 * Potluck front controller. Every request that is not a real file under
 * assets/ is routed here by .htaccess (Apache) or by PHP's built-in server.
 */
declare(strict_types=1);

// PHP built-in dev server (php -S localhost:8000 index.php):
// serve real static files directly, but never app/, data/ or lib/.
if (PHP_SAPI === 'cli-server') {
    $p = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
    if (preg_match('#^/(app|data|lib|docs)(/|$)#', $p) || str_contains($p, '..') || str_ends_with($p, '.md') || str_contains($p, '/.')) {
        http_response_code(403);
        exit('Forbidden');
    }
    if ($p !== '/' && is_file(__DIR__ . $p)) {
        return false;
    }
}

require __DIR__ . '/app/bootstrap.php';
require __DIR__ . '/app/routes.php';

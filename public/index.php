<?php
declare(strict_types=1);

// Con el servidor de desarrollo de PHP (php -S), deja que sirva los archivos estáticos.
if (PHP_SAPI === 'cli-server') {
    $archivo = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if ($archivo !== __DIR__ . '/' && is_file($archivo)) {
        return false;
    }
}

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/rutas.php';

header('X-Robots-Tag: noindex, nofollow, noarchive');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self'; script-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'");

atender_peticion($_SERVER['REQUEST_METHOD'] ?? 'GET', (string) ($_SERVER['REQUEST_URI'] ?? '/'));

<?php

$public = dirname(__DIR__).'/public';
$chemin = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
$fichier = realpath($public.$chemin);

if (false !== $fichier && is_file($fichier) && str_starts_with($fichier, $public.'/') && !str_ends_with($fichier, '.php')) {
    $types = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'text/javascript; charset=UTF-8',
        'mjs' => 'text/javascript; charset=UTF-8',
        'json' => 'application/json',
        'map' => 'application/json',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'avif' => 'image/avif',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'txt' => 'text/plain; charset=UTF-8',
        'xml' => 'application/xml',
        'webmanifest' => 'application/manifest+json',
    ];
    $extension = strtolower(pathinfo($fichier, PATHINFO_EXTENSION));

    header('Content-Type: '.($types[$extension] ?? mime_content_type($fichier) ?: 'application/octet-stream'));
    header('Content-Length: '.filesize($fichier));
    header('X-Content-Type-Options: nosniff');
    header(str_starts_with($chemin, '/assets/')
        ? 'Cache-Control: public, max-age=31536000, immutable'
        : 'Cache-Control: public, max-age=3600');

    readfile($fichier);

    return;
}

$_SERVER += getenv();
$_ENV += getenv();

$_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $public.'/index.php';

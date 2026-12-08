<?php

$public = dirname(__DIR__).'/public';
$chemin = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

if ('/' !== $chemin && !str_ends_with($chemin, '.php') && is_file($public.$chemin)) {
    return false;
}

$_SERVER += getenv();
$_ENV += getenv();

$_SERVER['SCRIPT_FILENAME'] = $public.'/index.php';
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['PHP_SELF'] = '/index.php';

require $public.'/index.php';

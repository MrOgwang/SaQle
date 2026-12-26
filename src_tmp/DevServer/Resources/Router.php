<?php

declare(strict_types=1);

$public_dir = getenv('SAQLE_DEV_PUBLIC_DIR');
$entrypoint = getenv('SAQLE_DEV_ENTRYPOINT');

if(!$public_dir || !$entrypoint){
     http_response_code(500);
     echo 'SaQle development server configuration is missing.';
     return true;
}

$public_root = realpath($public_dir);
$entry = realpath($entrypoint);

if(!$public_root || !$entry || !is_file($entry)){
     http_response_code(500);
     echo 'SaQle application entry point is unavailable.';
     return true;
}

//Allow the built-in server to serve existing public files directly.
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);

if($uri === '/__saqle/live-reload') {

    $project_root = dirname($public_dir ?: '');

    $version_file = $project_root
        . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'saqle-dev'
        . DIRECTORY_SEPARATOR . 'reload.version';

    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');

    $version = 0;

    if(is_file($version_file)) {
        $version = (int) file_get_contents($version_file);
    }

    echo json_encode([
        'version' => $version
    ]);

    exit;
}

if($uri === '/__saqle/live-reload.js') {

     $script = __DIR__ . DIRECTORY_SEPARATOR . 'live-reload.js';

    if(!is_file($script)) {
        http_response_code(404);
        exit;
    }

    header('Content-Type: application/javascript; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

    readfile($script);

    exit;
}

$path = rawurldecode($uri ?: '/');

$file = realpath($public_root.DIRECTORY_SEPARATOR.ltrim(str_replace('/', DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR));

$prefix = rtrim($public_root, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;

$is_inside_public = $file !== false && str_starts_with(
     PHP_OS_FAMILY === 'Windows' ? strtolower($file) : $file,
     PHP_OS_FAMILY === 'Windows' ? strtolower($prefix) : $prefix
);

if($is_inside_public && is_file($file)){
     return false;
}

//All other requests go through the application.
require $entry;

return true;

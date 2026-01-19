<?php
// Router robusto para PHP built-in server + Laminas
if (php_sapi_name() === 'cli-server') {
    $uri  = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    $file = __DIR__ . '/public' . $uri;

    // Si existe archivo o carpeta real dentro de /public, servirlo directo
    if ($uri !== '/' && (is_file($file) || is_dir($file))) {
        return false;
    }
}

require __DIR__ . '/public/index.php';

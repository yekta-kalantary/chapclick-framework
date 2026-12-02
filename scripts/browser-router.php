<?php

// Router for the disposable PHP built-in server ONLY; not part of the production ZIP.
$root = getenv('CHAPCLICK_TEST_DOCROOT');
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
if (! is_string($root) || ! is_string($path) || ! str_starts_with($path, '/wp/')) {
    http_response_code(404);
    return true;
}
$absolute = realpath($root . $path);
if ($absolute !== false && str_starts_with($absolute, $root . '/wp/') && (is_file($absolute) || is_dir($absolute))) {
    return false;
}
if (str_starts_with($path, '/wp/wp-json/')) {
    // Emulate an internal rewrite rather than a PATH_INFO request to the CLI server.
    unset($_SERVER['PATH_INFO'], $_SERVER['ORIG_PATH_INFO']);
    $_SERVER['SCRIPT_NAME'] = '/wp/index.php';
    $_SERVER['PHP_SELF'] = '/wp/index.php';
    $_SERVER['SCRIPT_FILENAME'] = $root . '/wp/index.php';
    require $root . '/wp/index.php';
    return true;
}
http_response_code(404);
return true;

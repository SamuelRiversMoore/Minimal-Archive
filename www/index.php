<?php

$extensions = array("bmp", "webp", "jpg", "jpeg", "png", "gif", "css", "js", "sqlite", "eot", "svg", "otf", "ttf", "woff", "woff2", "avif");

$path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
$ext = pathinfo($path, PATHINFO_EXTENSION);

// Thumbnail requests must not start a session or send session cache headers.
if (basename(rtrim($path, '/')) === 'thumb') {
    require __DIR__ . DIRECTORY_SEPARATOR . "minimalarchive" . DIRECTORY_SEPARATOR . "thumb.php";
    return true;
}

if (in_array(strtolower($ext), $extensions)) {
    // let the server handle the request as-is
    return false;
} else {
    include_once "minimalarchive" . DIRECTORY_SEPARATOR . "engine" . DIRECTORY_SEPARATOR . "bootstrap.php";
    return true;
}

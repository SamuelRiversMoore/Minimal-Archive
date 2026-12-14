<?php
require_once 'constants.php';

$secureCookie = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 0) === 443);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    'domain' => '',
    'secure' => $secureCookie,
    'httponly' => true,
    'samesite' => 'Strict'
]);
session_start();

include_once 'functions.php';
include_once 'class_loader.php';

protect_var_folder();

// order matters
new Router(array(
    array(
        "match" => "/(^$|^\b$|\bindex|\bhome|\bhomepage|\bindex\.php|\bindex\.html)\/?$/",
        "script" => BASE_FOLDER . DS . 'index.php'
    ),
    array(
        "match" => "/(\binstall)\/?$/",
        "script" => BASE_FOLDER . DS . 'install.php'
    ),
    array(
        "match" => "/(\buninstall)\/?$/",
        "script" => BASE_FOLDER . DS . 'uninstall.php'
    ),
    array(
        "match" => "/(\bedit)\/?$/",
        "script" => BASE_FOLDER . DS . 'edit.php'
    ),
    array(
        "match" => "/(\bapi)\/?$/",
        "script" => BASE_FOLDER . DS . 'api.php'
    ),
    array(
        "match" => "/./",
        "script" => BASE_FOLDER . DS . '404.php'
    ),
));

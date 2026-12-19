<?php
declare(strict_types=1);
ini_set('display_errors','0');
$sessions = dirname(__DIR__).'/var/sessions';
if (!is_dir($sessions)) mkdir($sessions,0700,true);
session_save_path($sessions);
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>isset($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off']);
session_start();
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'");
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
require dirname(__DIR__).'/mvc/Bridge.php';
(new App())->run();

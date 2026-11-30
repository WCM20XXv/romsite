<?php
// Starts the login session with safer cookie settings.
// Every page that uses $_SESSION should  require 'session.php';  instead
// of calling session_start() itself.

if (session_status() !== PHP_SESSION_ACTIVE) {
    $isHttps = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

    // Only accept session IDs that this server created.
    ini_set('session.use_strict_mode', '1');

    session_set_cookie_params([
        'lifetime' => 0,          // cookie is deleted when the browser closes
        'path'     => '/',
        'secure'   => $isHttps,   // only send over HTTPS when the site uses HTTPS
        'httponly' => true,       // JavaScript can't read the cookie (blocks cookie theft via XSS)
        'samesite' => 'Lax',      // other websites can't submit our forms with your login
    ]);
    session_start();
}

// "Flash" messages: set one before redirecting, show it once on the next page.
function flash_set(string $key, $value): void
{
    $_SESSION['flash'][$key] = $value;
}

function flash_get(string $key, $default = null)
{
    $value = $_SESSION['flash'][$key] ?? $default;
    unset($_SESSION['flash'][$key]);
    return $value;
}

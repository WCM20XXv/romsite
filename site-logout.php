<?php
require 'session.php';

// Logging out changes things, so it only happens from the Log Out button (a POST).
// A plain link or an image on another site can't log you out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#join');
    exit;
}

// Empty the session, delete its cookie, then destroy it on the server.
$_SESSION = [];
$params = session_get_cookie_params();
setcookie(session_name(), '', [
    'expires'  => time() - 3600,
    'path'     => $params['path'],
    'domain'   => $params['domain'],
    'secure'   => $params['secure'],
    'httponly' => $params['httponly'],
    'samesite' => $params['samesite'],
]);
session_destroy();

header('Location: index.php#join');
exit;

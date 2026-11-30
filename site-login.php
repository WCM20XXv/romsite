<?php
require 'session.php';
require 'database.php';

// Only the login form should come here. Anyone else goes back to the home page.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#join');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

// Sends the visitor back to the form with an error message,
// and keeps the username they typed so they don't have to retype it.
function back_to_login(string $message, string $username): void
{
    flash_set('login_error', $message);
    flash_set('login_username', $username);
    header('Location: index.php#join');
    exit;
}

if ($username === '' || $password === '') {
    back_to_login('Please enter your username and password.', $username);
}

try {
    $stmt = $pdo->prepare('SELECT user_id, username, password_hash FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    error_log('Login query failed: ' . $e->getMessage());
    back_to_login('Something went wrong on our end. Please try again in a minute.', $username);
}

// Same message whether the username or the password was wrong,
// so nobody can use this form to find out which usernames exist.
if (!$user || !password_verify($password, $user['password_hash'])) {
    back_to_login('Wrong username or password.', $username);
}

// Give the visitor a brand-new session ID now that they are logged in.
// This stops "session fixation", where an attacker plants a session ID
// on you before you log in and then reuses it afterwards.
session_regenerate_id(true);

$_SESSION['user_id']  = $user['user_id'];
$_SESSION['username'] = $user['username'];
flash_set('notice', 'Welcome back, ' . $user['username'] . '!');

header('Location: index.php#join');
exit;

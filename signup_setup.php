<?php
require 'session.php';
require 'database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php#join');
    exit;
}

$username = trim($_POST['username'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';

// Sends the visitor back to the sign-up form with an error message,
// keeping what they typed (but never the password).
function back_to_signup(string $message, string $username, string $email): void
{
    flash_set('signup_error', $message);
    flash_set('signup_username', $username);
    flash_set('signup_email', $email);
    header('Location: index.php#join');
    exit;
}

// 1. Check the form before touching the database.
if ($username === '' || $email === '' || $password === '') {
    back_to_signup('Please fill in username, email and password.', $username, $email);
}
if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
    back_to_signup('Usernames are 3 to 30 characters: letters, numbers and _ only.', $username, $email);
}
if (strlen($email) > 255 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    back_to_signup('That email address doesn\'t look right.', $username, $email);
}
if (strlen($password) < 8) {
    back_to_signup('Passwords need at least 8 characters.', $username, $email);
}
if (strlen($password) > 72) {
    // The bcrypt hashing PHP uses ignores anything after 72 bytes.
    back_to_signup('Passwords can be at most 72 characters.', $username, $email);
}

try {
    // 2. Say exactly which one is taken, so the visitor knows what to change.
    $stmt = $pdo->prepare('SELECT username, email FROM users WHERE username = ? OR email = ?');
    $stmt->execute([$username, $email]);
    foreach ($stmt->fetchAll() as $row) {
        if (strcasecmp($row['username'], $username) === 0) {
            back_to_signup('That username is already taken. Try another one.', $username, $email);
        }
        if (strcasecmp($row['email'], $email) === 0) {
            back_to_signup('An account with that email already exists. Try logging in instead.', $username, $email);
        }
    }

    // 3. Save the new user. We store only a hash of the password, never the password itself.
    $hash = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('INSERT INTO users (username, email, password_hash) VALUES (?, ?, ?)');
    $stmt->execute([$username, $email, $hash]);
} catch (PDOException $e) {
    // 23000 = a UNIQUE rule was broken (someone grabbed the name a moment ago).
    if ($e->getCode() === '23000') {
        back_to_signup('That username or email is already taken.', $username, $email);
    }
    // Anything else is a real database problem: log it, show a friendly message.
    error_log('Sign-up failed: ' . $e->getMessage());
    back_to_signup('Something went wrong on our end. Please try again in a minute.', $username, $email);
}

flash_set('notice', 'Welcome to the club! Your account has been created. You can log in below.');
flash_set('login_username', $username);
header('Location: index.php#join');
exit;

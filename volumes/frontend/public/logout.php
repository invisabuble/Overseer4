<?php

ini_set('session.use_strict_mode', 1);
ini_set('session.use_only_cookies', 1);
session_set_cookie_params([
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

require '/private/ODB_Util.php';

// Forget the remember token in the database, while we still know who the user is.
if (isset($_SESSION['USER'])) {
    try {
        Execute_Procedure('clear_remember_token', $_SESSION['USER']);
    } catch (Throwable $e) {
        error_log("Logout: could not clear remember token: " . $e->getMessage());
    }
}

// Clear the session.
$_SESSION = [];
session_destroy();

// Delete both remember cookies in the browser.
foreach (['remember_token', 'USER'] as $cookie) {
    setcookie($cookie, '', ['expires' => time() - 3600, 'path' => '/']);
}

// Back to the login page.
header('Location: index.php');
exit;
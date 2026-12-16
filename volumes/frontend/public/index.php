<?php

// Set to false once login is working, so error details aren't shown to users.
$DEBUG = true;

if ($DEBUG) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
}

session_set_cookie_params([
    'secure'   => true,
    'httponly' => true,
    'samesite' => 'Strict',
]);
session_start();

require '/private/ODB_Util.php';

// Always defined, so the page works on a normal GET as well as a POST.
$status = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['Username'] ?? '');
    $password = $_POST['Password'] ?? '';

    try {
        if (Validate_Login($username, $password)) {
            session_regenerate_id(true);       // new session ID on login
            $_SESSION['user'] = $username;
            $status = "Logged in!";            // later: header('Location: dashboard.php'); exit;
        } else {
            $status = "Incorrect login...";
        }
    } catch (Throwable $e) {
        error_log("Login error: " . $e->getMessage());
        $status = $DEBUG ? "Error: " . $e->getMessage() : "Something went wrong, please try again.";
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Overseer4</title>
    <link rel="stylesheet" href="css/index.css">
</head>
<body>

    <form method="post">
        <input type="text" name="Username" placeholder="Username" autocomplete="username" required>
        <input type="password" name="Password" placeholder="Password" autocomplete="current-password" required>
        <button type="submit">Login</button>
    </form>

    <?php if ($status !== ""): ?>
        <p><?= htmlspecialchars($status) ?></p>
    <?php endif; ?>

</body>
</html>
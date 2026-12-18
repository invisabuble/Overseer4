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

// Check if a remember token has been set.
if (isset($_COOKIE['remember_token'], $_COOKIE['USER'])) {
    $row = Execute_Procedure('check_remember_token', $_COOKIE['USER'], $_COOKIE['remember_token']);

    if ($row) {
        $_SESSION['USER'] = $row['username'];
        header('Location: dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (Validate_Login($username, $password)) {
        # If the login is valid then store the required variables in the session and log the user in.
        $_SESSION['USER'] = $username;
        header('Location: dashboard.php');
        exit;

    } else {
        $status = "Incorrect login...";
    }
}

?>

<!DOCTYPE html>
<hmtl>
<head>
    <title>Overseer4</title>
    <link rel="stylesheet" href="css/Overseer.css">
</head>
<body>

    <login>

        <logo>
            <logo_icon>
                <img src="svg/eye.svg">
            </logo_icon>
            <logo_text>Overseer</logo_text>
        </logo>

        <form method="POST" action="index.php">
            <input type="text" name="username" placeholder="Username">
            <input type="text" name="password" placeholder="Password">
            <button type="submit">Login</button>
        </form>

        <span style="color:white;">
            <?php if (isset($status)): ?>
                <span class="_font"><?= htmlspecialchars($status) ?></span>  
            <?php endif; ?>
        </span>

    </login>

</body>
</html>
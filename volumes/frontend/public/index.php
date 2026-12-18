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
        session_regenerate_id(true);
        $_SESSION['USER'] = $row['username'];

        header('Location: dashboard.php');
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    // Get the remember token status.
    $remember_me = !empty($_POST['remember_me']);

    if (Validate_Login($username, $password)) {
        # If the login is valid then store the required variables in the session and log the user in.
        session_regenerate_id(true); // Keep this before $_SESSION['USER']
        $_SESSION['USER'] = $username;

        if ($remember_me) {
            Set_Remember_Token();
        }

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

    <login class="f_disp">

        <logo class="f_disp">
            <logo_icon>
                <img src="svg/eye.svg">
            </logo_icon>
            <logo_text class="OS_Text">Overseer</logo_text>
        </logo>

        <form method="POST" class="f_disp" action="index.php">
            <input type="text" name="username" placeholder="Username">
            <input type="text" name="password" placeholder="Password">
            <label>
                <input type="checkbox" name="remember_me"> Remember Me
            </label>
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
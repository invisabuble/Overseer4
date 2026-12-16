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

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'];
    $password = $_POST['password'];

    if (Validate_Login($username, $password)) {
        # If the login is valid then retrieve the users key.
        $user_key = Execute_Procedure("get_user_property", $username, "secret_key");
        if (!$user_key) {
            $status = "Unable to retrieve user key.";
            exit;
        }

        # Store the required variables in the session.
        $_SESSION['USER'] = $username;
        $_SESSION['KEY']  = $user_key;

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

</body>
</html>
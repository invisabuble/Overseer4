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

if (!isset($_SESSION['USER'])) {
    header('Location: index.php');
    exit;
}

# If we get here then we're successfully logged in. Create an access token for wss access.
$row = Execute_Procedure("generate_token", $_SESSION['USER'], 30);
$token = $row['token'];

?>
<html>
    <head>
        <link rel="stylesheet" href="css/Overseer.css">
        <title>Overseer 4 | Dashboard</title>
    </head>
    <body>

    </body>
</html>
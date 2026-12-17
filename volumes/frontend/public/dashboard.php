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
$token = Generate_Token();

?>
<html>
    <head>
        <link rel="stylesheet" href="css/Overseer.css">
        <title>Overseer 4 | Dashboard</title>
    </head>
    <body>

        <span style="color:white;">
            <?php if (isset($token)): ?>
                <span class="_font">wscat -c "wss://osn.local:8765/?USER=<?= htmlspecialchars($_SESSION['USER'])?>&TOKEN=<?= htmlspecialchars($token) ?>" --no-check</span>  
            <?php endif; ?>
        </span>

        <script type="module">
            
            import { start_OSN } from "./js/Overseer.js";

            start_OSN({ user: <?= json_encode($_SESSION['USER']) ?>, token: <?= json_encode($token) ?> });

        </script>

    </body>
</html>
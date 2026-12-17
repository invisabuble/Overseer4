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
        <script type="module" src="js/Overseer.js"></script>
        <link rel="stylesheet" href="css/Overseer.css">
        <title>Overseer 4 | Dashboard</title>
    </head>
    <body>

        <span style="color:white;">
            <?php if (isset($token)): ?>
                <span class="_font">wscat -c "wss://osn.local:8765/?USER=<?= htmlspecialchars($_SESSION['USER'])?>&TOKEN=<?= htmlspecialchars($token) ?>" --no-check</span>  
            <?php endif; ?>
        </span>

        <script>
            const session_host    = <?= json_encode($_SERVER['SERVER_ADDR']) ?>;
            const session_user = <?= json_encode($_SESSION['USER']) ?>;
            const session_token = <?= json_encode($token) ?>;

            window.OSN_Client.connect(session_host, 8765, session_user, session_token);
        
        </script>

    </body>
</html>
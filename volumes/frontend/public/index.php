<?php

session_start();

require '/private/ODB_Util.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['Username'];
    $password = $_POST['Password'];

    $status = "";

    if (Validate_Login($username, $password)) {
        $status = "Logged in!";
    } else {
        $status = "Incorrect login...";
    }
}

?>

<!DOCTYPE html>
<hmtl>
<head>
    <title>Overseer4</title>
    <link rel="stylesheet" href="css/index.css">
</head>
<body>

    <form method="post">
        <input type="text" name="Username" placeholder="Username">
        <input type="text" name="Password" placeholder="Password">
        <button type="submit">Login</button>
    </form>

    <?php if ($status): ?>
        <p><?= htmlspecialchars($status) ?></p>
    <?php endif; ?>

</body>
</html>
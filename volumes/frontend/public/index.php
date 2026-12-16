<?php

session_start();

require '/private/ODB_Util.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['Username'];
    $password = $_POST['Password'];

    if (Validate_Login($username, $password)) {
        echo "Logged in!";
    } else {
        echo "Incorrect login...";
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
    <input type="text" name="Username" placeholder="Username">
    <input type="text" name="Password" placeholder="Password">
    <button type="submit">Login</button>
</body>
</html>
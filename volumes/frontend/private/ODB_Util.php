<?php

// getenv() always sees the container's environment; $_ENV is often empty in PHP images.
$host = getenv("DB_NAME") . "_DB";
$db   = getenv("DB_NAME");
$user = getenv("DB_NAME");
$pass = getenv("MASTER_PASSWORD");

// Paths inside the container where the certificates are mounted
$ssl_ca   = "/certs/root/SSL-root.crt";            // Root CA
$ssl_cert = "/certs/apache/apache-client.crt";     // Overseer client certificate
$ssl_key  = "/certs/apache/apache-client.key";     // Overseer client private key

$options = [
    PDO::MYSQL_ATTR_SSL_CA   => $ssl_ca,
    PDO::MYSQL_ATTR_SSL_CERT => $ssl_cert,
    PDO::MYSQL_ATTR_SSL_KEY  => $ssl_key,
    PDO::ATTR_ERRMODE        => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

$OS_DB = null;
$OS_DB_ERROR = null;

try {
    $OS_DB = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8",
        $user,
        $pass,
        $options
    );
} catch (PDOException $e) {
    // Don't redirect here: keep the error so the calling page can show it.
    $OS_DB_ERROR = $e->getMessage();
    error_log("DB connection failed: " . $OS_DB_ERROR);
}


function Execute_Procedure ($procedure, ...$args) {
    # Execute a stored procedure within the database.
    global $OS_DB, $OS_DB_ERROR;

    if ($OS_DB === null) {
        throw new RuntimeException("No database connection: " . $OS_DB_ERROR);
    }

    # Generate the CALL query.
    $placeholders = implode(', ', array_fill(0, count($args), '?'));
    $query = "CALL " . $procedure . "(" . $placeholders . ")";

    # Execute the constructed query.
    $stmt = $OS_DB->prepare($query);
    $stmt->execute($args);
    $row  = $stmt->fetch(PDO::FETCH_ASSOC);
    $stmt->closeCursor();

    return $row;
}


function Validate_Login ($username, $password) {
    # Return True if the username and password are valid, False otherwise.

    # Get the users hash from the database.
    $row = Execute_Procedure("get_user_property", $username, "password_hash");

    # The procedure returns one column; take it whatever it is called.
    $stored_hash = $row ? reset($row) : null;
    if (!$stored_hash) {return False;}

    # Validate the password hash.
    return password_verify($password, $stored_hash);
}


function Generate_Token () {
    # Generate a token for the sessions user.
    $row = Execute_Procedure("generate_token", $_SESSION['USER'], 30);
    return $row['token'];
}


function Set_Remember_Token () {
    // Set a remember token in the browser and the database for automatic login when accessed over https.
    $expiry = 60 * 60 * 24 *30;
    $row = Execute_Procedure("set_remember_token", $_SESSION['USER'], $expiry);
    
    // Set the remember token in the browser only if using https.
    $secure = isset($_SERVER['HTTPS']);
    setcookie('remember_token', $row['r_token'], [
        'expires' => time() + $expiry,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
    setcookie('USER', $_SESSION['USER'], [
        'expires' => time() + $expiry,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Strict'
    ]);
}


?>
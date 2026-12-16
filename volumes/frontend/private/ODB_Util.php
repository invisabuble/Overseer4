<?php

$host = $_ENV["DB_NAME"] . "_DB";
$db   = $_ENV["DB_NAME"];
$user = $_ENV["DB_NAME"];
$pass = $_ENV["MASTER_PASSWORD"];

// Paths inside the container where the certificates are mounted
$ssl_ca   = "/certs/root/SSL-root.crt";       // Root CA
$ssl_cert = "/certs/apache/apache-client.crt";       // Overseer client certificate
$ssl_key  = "/certs/apache/apache-client.key";       // Overseer client private key

$options = [
    PDO::MYSQL_ATTR_SSL_CA   => $ssl_ca,
    PDO::MYSQL_ATTR_SSL_CERT => $ssl_cert,
    PDO::MYSQL_ATTR_SSL_KEY  => $ssl_key,
    PDO::ATTR_ERRMODE        => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
];

try {
    $OS_DB = new PDO(
        "mysql:host=$host;dbname=$db;charset=utf8",
        $user,
        $pass,
        $options
    );
} catch (PDOException $e) {
    $Err = "Could not connect to MySQL over SSL: " . $e->getMessage();
    header("Location: issue.php?issue=" . urlencode($Err));
}


function Execute_Procedure ($procedure, ...$args) {
    # Execute a stored procedure within the database.
    global $OS_DB;

    # Generate the CALL query.
    $placeholders = implode(', ', array_fill(0, count($args), '?'));
    $query = "CALL " . $procedure . "(" . $placeholders . ")";

    # Execute the constructed query.
    $stmt = $OS_DB->prepare($query);
    $stmt->execute($args);
    return $stmt;
}


function Validate_Login ($username, $password) {
    # Return True if the username and password are valid, False otherwise.
    global $db;

    # Get the users hash from the database.
    $stmt = Execute_Procedure("get_user_property", $username, "password_hash");
    $stored_hash = $stmt->fetch(PDO::FETCH_ASSOC);

    # Validate the password hash.
    if (!$stored_hash) {return False;}
    return password_verify($password, $stored_hash['password_hash']);
}


?>
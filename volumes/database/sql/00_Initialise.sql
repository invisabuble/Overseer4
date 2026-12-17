/* Alter the root and Overseer users to require SSL to connect to the DB */
ALTER USER 'root'@'%' REQUIRE X509;
ALTER USER 'Overseer'@'%' REQUIRE X509;

/* Create the users table */

CREATE TABLE Overseer_users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    permissions VARCHAR(50) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    secret_key VARCHAR(255) NOT NULL,
    remember_token CHAR(64),
    remember_token_expiration DATETIME,
    devices INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

/* Create the OSN tokens table */

CREATE TABLE IF NOT EXISTS OSN_tokens (
    token_hash  CHAR(64)    PRIMARY KEY,
    username    CHAR(64)    NOT NULL,
    revoked     TINYINT(1)  NOT NULL DEFAULT 0,
    expiry      DATETIME    NULL,                     -- Expiry reserved for browser connections.
    created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

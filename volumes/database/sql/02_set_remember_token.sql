/* Generate a token for a passed user. */
 
DROP PROCEDURE IF EXISTS set_remember_token;
 
DELIMITER $$
 
CREATE PROCEDURE set_remember_token(
    IN p_username VARCHAR(64),
    IN p_expiry   INT
)
BEGIN

    -- Create a random token and hash it.
    SET @r_token  = HEX(RANDOM_BYTES(32));
    
    UPDATE Overseer_users
    SET remember_token = SHA2(@r_token, 256),
        remember_token_expiration = NOW() + INTERVAL p_expiry SECOND
    WHERE username = p_username;

    -- Return the created token to the caller.
    SELECT @r_token AS r_token;

END$$
 
DELIMITER ;
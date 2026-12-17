/* Generate a token for a passed user. */
 
DROP PROCEDURE IF EXISTS generate_token;
 
DELIMITER $$
 
CREATE PROCEDURE generate_token(
    IN p_username VARCHAR(64),
    IN p_expiry   INT
)
BEGIN

    -- Create a random token and hash it.
    SET @token = HEX(RANDOM_BYTES(32));
    SET @token_hash = SHA2(@token, 256);

    INSERT INTO OSN_tokens (token_hash, username, revoked, expiry)
    VALUES (@token_hash, p_username, 0,
        IF(p_expiry IS NULL, NULL, NOW() + INTERVAL p_expiry SECOND));

    -- Return the created token to the caller.
    SELECT @token AS token;

END$$
 
DELIMITER ;
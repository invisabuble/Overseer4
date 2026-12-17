/* Check a token belongs to a user. */
 
DROP PROCEDURE IF EXISTS check_token;
 
DELIMITER $$
 
CREATE PROCEDURE check_token(
    IN p_token    VARCHAR(255),
    IN p_username VARCHAR(64)
)
BEGIN

    -- Hash the passed token
    SET @token_hash = SHA2(p_token, 256);

    SELECT username
    FROM OSN_tokens
    WHERE token_hash = @token_hash
        AND username = p_username
        AND revoked = 0
        AND (expiry IS NULL OR expiry > NOW());  -- Check the token is valid and not expired.

END$$
 
DELIMITER ;
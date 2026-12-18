/* Clear a remember token from the database. */

DROP PROCEDURE IF EXISTS clear_remember_token;

DELIMITER $$

CREATE PROCEDURE clear_remember_token(IN p_username VARCHAR(64))
BEGIN

    UPDATE Overseer_users
    SET remember_token = NULL, remember_token_expiration = NULL
    WHERE username = p_username;

    SELECT 'SUCCESS' AS message;
    
END$$

DELIMITER ;
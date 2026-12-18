/* Check a passed token and username. */

DROP PROCEDURE IF EXISTS check_remember_token;

DELIMITER $$

CREATE PROCEDURE check_remember_token(
    IN p_username VARCHAR(64),
    IN p_token    VARCHAR(255)
)
BEGIN

    SELECT username
    FROM Overseer_users
    WHERE username = p_username
      AND remember_token = SHA2(p_token, 256)
      AND remember_token_expiration > NOW();

END$$

DELIMITER ;
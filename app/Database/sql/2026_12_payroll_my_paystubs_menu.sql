-- Payroll: enlace "My Paystubs" en el menu superior "User Profile" (id_menu 10),
-- con los mismos roles que ya tienen el enlace "User Profile" (employee/profile)
UPDATE param_menu_links SET `order` = 3 WHERE fk_id_menu = 10 AND link_url = 'login/logout';

INSERT INTO param_menu_links (fk_id_menu, link_name, link_url, link_icon, `order`, date_issue, link_state, link_type)
VALUES (10, 'My Paystubs', 'payroll/myPaystubs', 'fa-money', 2, NOW(), 1, 1);

SET @idLink = LAST_INSERT_ID();

INSERT INTO param_menu_permisos (fk_id_menu, fk_id_link, fk_id_rol)
SELECT P.fk_id_menu, @idLink, P.fk_id_rol
FROM param_menu_permisos P
INNER JOIN param_menu_links L ON L.id_link = P.fk_id_link
WHERE L.fk_id_menu = 10 AND L.link_url = 'employee/profile';

-- Payroll: T4 slips
-- 1) Datos del empleado que van en el T4 (casilla 45 dental y casilla 28 exenciones)
ALTER TABLE user
	ADD COLUMN t4_dental_code TINYINT NULL DEFAULT NULL COMMENT 'T4 box 45: 1 no access, 2 payee only, 3 payee+spouse+dependents, 4 payee+spouse, 5 payee+dependents',
	ADD COLUMN t4_cpp_exempt TINYINT NOT NULL DEFAULT 0 COMMENT 'T4 box 28: 1 = exempt from CPP',
	ADD COLUMN t4_ei_exempt TINYINT NOT NULL DEFAULT 0 COMMENT 'T4 box 28: 1 = exempt from EI';

-- 2) Enlace "T4 Slips" en el menu Accounting, solo para Super Admin (99) y Accounting (3)
INSERT INTO param_menu_links (fk_id_menu, link_name, link_url, link_icon, `order`, date_issue, link_state, link_type)
VALUES (29, 'T4 Slips', 'payroll/t4', 'fa-file-text-o', 26, NOW(), 1, 1);

SET @idLink = LAST_INSERT_ID();

INSERT INTO param_menu_permisos (fk_id_menu, fk_id_link, fk_id_rol) VALUES
(29, @idLink, 99),
(29, @idLink, 3);

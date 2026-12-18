-- Payroll: menu lateral "Payroll Package" con los enlaces de nomina (antes en Accounting, menu 29)
-- y los enlaces de configuracion de nomina en Settings (menu 8).
-- Busca los enlaces por link_url (los id cambian entre ambientes) y se puede correr varias veces:
-- crea lo que falta y mueve/actualiza lo que ya existe, sin duplicar.

-- 1) Menu "Payroll Package" (lateral, despues de Accounting)
INSERT INTO param_menu (menu_name, menu_url, menu_icon, menu_order, menu_type, menu_state)
SELECT 'Payroll Package', '', 'fa-bomb', 7, 1, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM param_menu WHERE menu_name = 'Payroll Package' AND menu_type = 1);

SET @idMenu = (SELECT id_menu FROM param_menu WHERE menu_name = 'Payroll Package' AND menu_type = 1 ORDER BY id_menu LIMIT 1);

-- 2) Enlaces: url, menu, nombre, icono, orden, roles minimos (super admin 99, accounting 3)
DROP TEMPORARY TABLE IF EXISTS tmp_payroll_links;
CREATE TEMPORARY TABLE tmp_payroll_links (
	link_url VARCHAR(200) NOT NULL,
	fk_id_menu INT NOT NULL,
	link_name VARCHAR(100) NOT NULL,
	link_icon VARCHAR(50) NOT NULL,
	link_order INT NOT NULL,
	roles VARCHAR(20) NOT NULL
);

INSERT INTO tmp_payroll_links VALUES
('payroll/payrollSearchTimeSheet',            @idMenu, 'Payroll Report by Period', 'fa-book',        1,  '99,3'),
('report/searchByDateRange/payrollByAdmin',   @idMenu, 'Payroll Report - General', 'fa-book',        3,  '99,3'),
('payroll/payrollSearchForm',                 @idMenu, 'Generate Paystubs',        'fa-bar-chart-o', 6,  '99,3'),
('payroll/bankTime',                          @idMenu, 'Bank Time',                'fa-clock-o',     8,  '99,3'),
('payroll/remittance',                        @idMenu, 'Remittance',               'fa-university',  10, '99,3'),
('payroll/t4',                                @idMenu, 'T4 Slips',                 'fa-file-text-o', 18, '99,3'),
('payroll/cppSettings',                       8,       'CPP Settings',             'fa-money',       24, '99'),
('payroll/periods',                           8,       'Payroll Periods',          'fa-money',       24, '99'),
('payroll/eiSettings',                        8,       'EI Settings',              'fa-money',       24, '99'),
('payroll/taxTables',                         8,       'Tax Tables',               'fa-money',       24, '99');

-- 2a) Actualiza (y mueve de menu) los enlaces que ya existen
UPDATE param_menu_links L
INNER JOIN tmp_payroll_links T ON T.link_url = L.link_url
SET L.fk_id_menu = T.fk_id_menu, L.link_name = T.link_name, L.link_icon = T.link_icon,
	L.`order` = T.link_order, L.link_state = 1, L.link_type = 1;

-- 2b) Crea los que no existen
INSERT INTO param_menu_links (fk_id_menu, link_name, link_url, link_icon, `order`, date_issue, link_state, link_type)
SELECT T.fk_id_menu, T.link_name, T.link_url, T.link_icon, T.link_order, NOW(), 1, 1
FROM tmp_payroll_links T
WHERE NOT EXISTS (SELECT 1 FROM param_menu_links L WHERE L.link_url = T.link_url);

-- 3) Permisos: los que ya tenia cada enlace pasan al menu nuevo (se conservan los roles)
UPDATE param_menu_permisos P
INNER JOIN param_menu_links L ON L.id_link = P.fk_id_link
INNER JOIN tmp_payroll_links T ON T.link_url = L.link_url
SET P.fk_id_menu = L.fk_id_menu;

-- 3b) Y se asegura el acceso de los roles minimos
INSERT INTO param_menu_permisos (fk_id_menu, fk_id_link, fk_id_rol)
SELECT L.fk_id_menu, L.id_link, R.id_rol
FROM tmp_payroll_links T
INNER JOIN param_menu_links L ON L.link_url = T.link_url
INNER JOIN (SELECT 99 AS id_rol UNION SELECT 3) R ON FIND_IN_SET(R.id_rol, T.roles)
WHERE NOT EXISTS (SELECT 1 FROM param_menu_permisos P WHERE P.fk_id_link = L.id_link AND P.fk_id_rol = R.id_rol);

DROP TEMPORARY TABLE tmp_payroll_links;

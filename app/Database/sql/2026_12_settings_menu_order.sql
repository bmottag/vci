-- Menu superior Settings (menu 8): orden, nombres, iconos y estado de los enlaces, igual que en local.
-- Correr despues de 2026_12_payroll_package_menu.sql. Se puede correr varias veces.
-- Los enlaces normales se buscan por link_url. Los separadores (link_url = 'DIVIDER') no tienen
-- una url unica, asi que se buscan por id: son registros de 2020-2022 que deben tener el mismo id
-- en todos los ambientes; si alguno no existe con ese id en el menu 8, simplemente no se toca.

UPDATE param_menu_links L
INNER JOIN (
	SELECT 'template/templates' AS link_url, 'Templates' AS link_name, 'fa-users' AS link_icon, 1 AS link_order, 1 AS link_state
	UNION ALL SELECT 'enlaces/videos',       'Videos links',           'fa-hand-o-up',   7,  1
	UNION ALL SELECT 'enlaces/manuals',      'Manuals links',          'fa-hand-o-up',   9,  1
	UNION ALL SELECT 'admin/stock',          'Vehicle stock',          'fa-slack',       13, 2
	UNION ALL SELECT 'admin/notifications',  'Notifications Settings', 'fa-link',        18, 1
	UNION ALL SELECT 'template/valves',      'Valves',                 'fa-stumbleupon', 19, 1
	UNION ALL SELECT 'admin/tags',           'Fire Watch Tags',        'fa-tag',         20, 1
	UNION ALL SELECT 'payroll/cppSettings',  'CPP Settings',           'fa-money',       24, 1
	UNION ALL SELECT 'payroll/periods',      'Payroll Periods',        'fa-money',       24, 1
	UNION ALL SELECT 'payroll/eiSettings',   'EI Settings',            'fa-money',       24, 1
	UNION ALL SELECT 'payroll/taxTables',    'Tax Tables',             'fa-money',       24, 1
) T ON T.link_url = L.link_url
SET L.link_name = T.link_name, L.link_icon = T.link_icon, L.`order` = T.link_order, L.link_state = T.link_state
WHERE L.fk_id_menu = 8;

-- Separadores
UPDATE param_menu_links L
INNER JOIN (
	SELECT 31 AS id_link, 5 AS link_order, 1 AS link_state
	UNION ALL SELECT 40, 11, 1
	UNION ALL SELECT 38, 17, 2
	UNION ALL SELECT 77, 22, 1
) T ON T.id_link = L.id_link
SET L.`order` = T.link_order, L.link_state = T.link_state
WHERE L.fk_id_menu = 8 AND L.link_url = 'DIVIDER';

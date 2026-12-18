-- Payroll: "Crew Hours", el supervisor ajusta la hora real de inicio y fin de los trabajadores
-- que empezaron en su proyecto (hoy o ayer). Correr en produccion antes de desplegar el codigo.

-- Historial de ajustes (old_finish NULL = el trabajador no habia cerrado)
CREATE TABLE task_supervisor_adjustment (
	id_adjustment    INT NOT NULL AUTO_INCREMENT,
	fk_id_task       INT NOT NULL,
	fk_id_supervisor INT NOT NULL,
	fk_id_job        INT NOT NULL,
	old_start        DATETIME NOT NULL,
	old_finish       DATETIME NULL,
	new_start        DATETIME NOT NULL,
	new_finish       DATETIME NOT NULL,
	date_issue       DATETIME NOT NULL,
	PRIMARY KEY (id_adjustment),
	KEY idx_tsa_task (fk_id_task),
	KEY idx_tsa_supervisor (fk_id_supervisor),
	KEY idx_tsa_job (fk_id_job)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Enlace en el menu "Record Task(s)" (id_menu 1) para Supervisor (6) y Super Admin (99)
INSERT INTO param_menu_links (fk_id_menu, link_name, link_url, link_icon, `order`, date_issue, link_state, link_type)
VALUES (1, 'Crew Hours', 'payroll/supervisorHours', 'fa-clock-o', 5, NOW(), 1, 1);

SET @idLink = LAST_INSERT_ID();

INSERT INTO param_menu_permisos (fk_id_menu, fk_id_link, fk_id_rol)
VALUES (1, @idLink, 6), (1, @idLink, 99);

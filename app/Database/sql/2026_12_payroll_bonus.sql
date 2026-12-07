-- Payroll: paystubs de bonificacion (un empleado puede tener mas de un paystub por periodo)
-- 1) Tipo de paystub: 1 regular (horas del periodo), 2 bonus, 3 bank time bonus (paga horas del bank time)
ALTER TABLE payroll_paystub
	ADD COLUMN paystub_type TINYINT NOT NULL DEFAULT 1 COMMENT '1 regular, 2 bonus, 3 bank time bonus' AFTER fk_id_employee;

-- 2) Movimiento del bank time ligado al paystub que lo genero (un movimiento por paystub)
ALTER TABLE payroll_bank_time
	ADD COLUMN fk_id_paystub INT NULL DEFAULT NULL COMMENT 'paystub that made the movement' AFTER fk_id_employee,
	ADD KEY fk_id_paystub (fk_id_paystub);

-- 3) Los movimientos existentes de paystubs generados quedan ligados a su paystub regular
UPDATE payroll_bank_time B
INNER JOIN payroll_paystub P ON P.fk_id_employee = B.fk_id_employee AND P.fk_id_period = B.fk_id_period AND P.paystub_type = 1
SET B.fk_id_paystub = P.id_paystub
WHERE B.observation = 'Paystub generated' AND B.fk_id_period != 0;

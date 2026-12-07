<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Datos del empleador para los T4 (se pueden cambiar en .env: t4.businessNumber, t4.employerName, ...)
 * @since 25/11/2026
 */
class T4 extends BaseConfig
{
	public string $employerName = 'V Contracting Inc';

	/** Una linea por renglon, separadas con | */
	public string $employerAddress = 'P.O. Box 84209 Market Mall|Calgary AB T3A 2H4';

	/** Casilla 54: Business Number + RP + numero de cuenta de payroll, ej. 123456789RP0001 */
	public string $businessNumber = '';
}

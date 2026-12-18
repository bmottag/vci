<?php

namespace App\Libraries;

/**
 * Casillas del T4 de un empleado a partir de los totales del ano de sus paystubs generados
 *
 * - 14 Employment income      = gross salary del ano (incluye vacation pay)
 * - 16 / 16A                  = EE CPP / EE CPP2
 * - 18                        = EE EI
 * - 22                        = TAX (Federal + Provincial)
 * - 24 EI insurable earnings  = gross hasta el maximo asegurable del ano (vacio si es exento de EI)
 * - 26 CPP pensionable earn.  = gross hasta el YAMPE del ano (vacio si es exento de CPP)
 * - 28                        = exenciones CPP / EI
 * - 45                        = codigo de beneficios dentales (obligatorio)
 * - 85 (opcional)             = Canada Life (employee-paid premiums for private health services plans)
 *
 * @since 25/11/2026
 */
class T4Calculator
{
	public const DENTAL_CODES = [
		1 => 'Not eligible to access any dental care insurance or coverage',
		2 => 'Payee only',
		3 => 'Payee, spouse and dependent children',
		4 => 'Payee and their spouse',
		5 => 'Payee and their dependent children',
	];

	/**
	 * @param array      $employee  totales del ano (gross_salary, ee_cpp, ee_cpp2, ee_ei, tax, gwl_deductions, drafts)
	 *                              y datos del empleado (social_insurance, address, t4_dental_code, t4_cpp_exempt, t4_ei_exempt)
	 * @param array|null $cpp       fila de payroll_cpp_settings del ano
	 * @param array|null $ei        fila de payroll_ei_settings del ano
	 * @param bool       $box85     incluir Canada Life en la casilla 85
	 * @return array{boxes: array, other: array, warnings: string[]}
	 */
	public static function calculate(array $employee, ?array $cpp, ?array $ei, bool $box85 = false): array
	{
		$money = fn($key) => round((float)($employee[$key] ?? 0), 2);

		$gross     = $money('gross_salary');
		$cppExempt = (int)($employee['t4_cpp_exempt'] ?? 0) === 1;
		$eiExempt  = (int)($employee['t4_ei_exempt'] ?? 0) === 1;
		$dental    = (int)($employee['t4_dental_code'] ?? 0);

		$boxes = [
			'14'  => $gross,
			'16'  => $money('ee_cpp'),
			'16A' => $money('ee_cpp2'),
			'18'  => $money('ee_ei'),
			'22'  => $money('tax'),
			'24'  => null,
			'26'  => null,
			'10'  => 'AB',
			'12'  => preg_replace('/\D/', '', (string)($employee['social_insurance'] ?? '')),
			'28'  => ['cpp' => $cppExempt, 'ei' => $eiExempt],
			'45'  => isset(self::DENTAL_CODES[$dental]) ? $dental : null,
		];

		if (!$eiExempt && $ei) {
			$boxes['24'] = round(min($gross, (float)$ei['max_insurable_earnings']), 2);
		}
		if (!$cppExempt && $cpp) {
			$boxes['26'] = round(min($gross, (float)$cpp['yampe']), 2);
		}

		$other = [];
		if ($box85 && $money('gwl_deductions') > 0) {
			$other['85'] = $money('gwl_deductions');
		}

		return [
			'boxes'    => $boxes,
			'other'    => $other,
			'warnings' => self::warnings($employee, $boxes, $cpp, $ei),
		];
	}

	/**
	 * Revisiones antes de entregar el T4
	 * @return string[]
	 */
	private static function warnings(array $employee, array $boxes, ?array $cpp, ?array $ei): array
	{
		$warnings = [];
		$gross    = $boxes['14'];

		if ($gross <= 0) {
			$warnings[] = 'No employment income in the year: a T4 is not needed.';
		}
		if ((int)($employee['drafts'] ?? 0) > 0) {
			$warnings[] = $employee['drafts'] . ' draft paystub(s) not generated yet (not included).';
		}
		if (strlen($boxes['12']) !== 9) {
			$warnings[] = 'The Social Insurance Number must have 9 digits.';
		}
		if (trim((string)($employee['address'] ?? '')) === '') {
			$warnings[] = 'The employee has no address.';
		}
		if ($boxes['45'] === null) {
			$warnings[] = 'Box 45 (dental benefits code) is required.';
		}
		if (!$cpp) {
			$warnings[] = 'There is no CPP configuration for the year (box 26).';
		}
		if (!$ei) {
			$warnings[] = 'There is no EI configuration for the year (box 24).';
		}

		$cppExempt = $boxes['28']['cpp'];
		$eiExempt  = $boxes['28']['ei'];

		if ($gross > 0 && !$cppExempt && $boxes['16'] == 0) {
			$warnings[] = 'EE CPP is 0. If the employee is exempt from CPP, mark it in box 28.';
		}
		if ($gross > 0 && !$eiExempt && $boxes['18'] == 0) {
			$warnings[] = 'EE EI is 0. If the employee is exempt from EI, mark it in box 28.';
		}
		if ($cppExempt && ($boxes['16'] > 0 || $boxes['16A'] > 0)) {
			$warnings[] = 'The employee is marked as exempt from CPP but has CPP contributions.';
		}
		if ($eiExempt && $boxes['18'] > 0) {
			$warnings[] = 'The employee is marked as exempt from EI but has EI premiums.';
		}

		// Mas de lo que permite la CRA en el ano
		if ($cpp && $boxes['16'] > (float)$cpp['max_contribution'] + 0.005) {
			$warnings[] = 'EE CPP is above the yearly maximum (' . number_format((float)$cpp['max_contribution'], 2) . ').';
		}
		if ($cpp && $boxes['16A'] > (float)$cpp['cpp2_max_contribution'] + 0.005) {
			$warnings[] = 'EE CPP2 is above the yearly maximum (' . number_format((float)$cpp['cpp2_max_contribution'], 2) . ').';
		}
		if ($ei) {
			$maxEi = round((float)$ei['max_insurable_earnings'] * (float)$ei['rate'] / 100, 2);
			if ($boxes['18'] > $maxEi + 0.005) {
				$warnings[] = 'EE EI is above the yearly maximum (' . number_format($maxEi, 2) . ').';
			}
		}

		return $warnings;
	}
}

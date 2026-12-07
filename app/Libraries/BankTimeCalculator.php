<?php

namespace App\Libraries;

/**
 * Bank Time por periodo de pago.
 *
 * El empleado con bank time no cobra overtime: se le pagan como horas regulares
 * hasta PAID_HOURS por periodo.
 *  - Si trabaja mas, el exceso va al banco.
 *  - Si trabaja menos, se toma del banco lo que falta (hasta donde alcance el saldo).
 * @since 25/11/2026
 */
class BankTimeCalculator
{
	public const PAID_HOURS = 88;

	public const MOVEMENT_ADD      = 'add';
	public const MOVEMENT_SUBTRACT = 'subtract';

	/**
	 * @param float $workedHours  horas trabajadas en el periodo
	 * @param float $balance      saldo del banco antes del periodo
	 * @return array{paid_hours: float, to_bank: float, from_bank: float, balance: float, new_balance: float, movement: string}
	 */
	public static function calculate(float $workedHours, float $balance): array
	{
		$workedHours = round(max(0, $workedHours), 3);
		$balance     = round(max(0, $balance), 3);
		$toBank      = 0.0;
		$fromBank    = 0.0;

		if ($workedHours >= self::PAID_HOURS) {
			$paidHours = (float)self::PAID_HOURS;
			$toBank    = round($workedHours - self::PAID_HOURS, 3);
		} else {
			$fromBank  = round(min($balance, self::PAID_HOURS - $workedHours), 3);
			$paidHours = round($workedHours + $fromBank, 3);
		}

		$movement = '';
		if ($toBank > 0) {
			$movement = self::MOVEMENT_ADD;
		} elseif ($fromBank > 0) {
			$movement = self::MOVEMENT_SUBTRACT;
		}

		return [
			'paid_hours'  => $paidHours,
			'to_bank'     => $toBank,
			'from_bank'   => $fromBank,
			'balance'     => $balance,
			'new_balance' => round($balance + $toBank - $fromBank, 3),
			'movement'    => $movement,
		];
	}

	/**
	 * % de vacaciones sobre el salario regular segun el tipo de empleado (1 Field = 9.6%, 2 Admin = 4%)
	 * @since 06/12/2026
	 */
	public static function vacationRate($employeeType): float
	{
		return $employeeType == 1 ? 0.096 : 0.04;
	}

	/**
	 * Bank Time Bonus: con el Gross Salary se calculan para atras las horas que salen del banco.
	 * Gross = horas x rate x (1 + % vacaciones): Regular = Gross / (1 + %), Vacation = Gross - Regular.
	 * @since 06/12/2026
	 * @return array{hours: float, cost_regular: float, cost_vacation: float, balance: float, new_balance: float, error: ?string}
	 */
	public static function bonus(float $gross, float $rate, float $vacationRate, float $balance): array
	{
		$gross       = round(max(0, $gross), 2);
		$balance     = round(max(0, $balance), 3);
		$costRegular = round($gross / (1 + $vacationRate), 2);
		$hours       = $rate > 0 ? round($costRegular / $rate, 3) : 0.0;

		$error = null;
		if ($rate <= 0) {
			$error = 'The employee has no hour rate.';
		} elseif ($gross <= 0) {
			$error = 'Enter the Gross Salary.';
		} elseif ($hours > $balance) {
			$error = 'The bonus needs ' . number_format($hours, 3) . ' h and the bank time balance is ' . number_format($balance, 3) . ' h.';
		}

		return [
			'hours'         => $hours,
			'cost_regular'  => $costRegular,
			'cost_vacation' => round($gross - $costRegular, 2),
			'balance'       => $balance,
			'new_balance'   => round($balance - $hours, 3),
			'error'         => $error,
		];
	}
}

<?php

namespace App\Libraries;

/**
 * Calendario de periodos de payroll (regla de QuickBooks, desde 2026).
 *
 * - Periodos de 14 dias de domingo a sabado: la semana 1 son los primeros 7 dias y la semana 2 los ultimos 7.
 * - Un periodo pertenece al ano en que termina (su sabado final). Normalmente son 26 periodos por ano,
 *   pero algunos anos tienen 27 (ej: 2028, del 1-ene al 30-dic).
 * - 2026 es el ano del cambio: su primer periodo es especial, del 14-dic-2025 al 3-ene-2026
 *   (semana 1: 14 al 31 de diciembre, semana 2: 1 al 3 de enero). Desde el 4-ene-2026 se sigue la regla.
 * @since 10/12/2026
 */
class PayPeriodCalendar
{
	public const FIRST_YEAR = 2026;

	/** Domingo en que empieza el primer periodo regular (periodo 2 de 2026) */
	public const ANCHOR = '2026-01-04';

	public const PERIOD_DAYS = 14;

	/** Periodo especial de transicion de 2026 */
	public const TRANSITION = ['start' => '2025-12-14', 'weak1End' => '2025-12-31', 'finish' => '2026-01-03'];

	/**
	 * Periodos del ano ordenados por fecha
	 * @return list<array{start: string, finish: string, weak1End: string, weak2Start: string}>
	 */
	public static function forYear(int $year): array
	{
		if ($year < self::FIRST_YEAR) {
			return [];
		}

		$periods = [];

		if ($year == self::FIRST_YEAR) {
			$periods[] = self::period(self::TRANSITION['start'], self::TRANSITION['finish'], self::TRANSITION['weak1End']);
		}

		$anchor = new \DateTimeImmutable(self::ANCHOR);
		// Primer periodo regular que termina dentro del ano (o el ancla, para el ano del cambio)
		$jan1 = new \DateTimeImmutable($year . '-01-01');
		$k = max(0, (int)ceil(((int)$anchor->diff($jan1)->format('%r%a') - (self::PERIOD_DAYS - 1)) / self::PERIOD_DAYS));

		while (true) {
			$start  = $anchor->modify('+' . ($k * self::PERIOD_DAYS) . ' days');
			$finish = $start->modify('+' . (self::PERIOD_DAYS - 1) . ' days');
			if ((int)$finish->format('Y') > $year) {
				break;
			}
			if ((int)$finish->format('Y') == $year) {
				$periods[] = self::period($start->format('Y-m-d'), $finish->format('Y-m-d'), $start->modify('+6 days')->format('Y-m-d'));
			}
			$k++;
		}

		return $periods;
	}

	private static function period(string $start, string $finish, string $weak1End): array
	{
		return [
			'start'      => $start,
			'finish'     => $finish,
			'weak1End'   => $weak1End,
			'weak2Start' => date('Y-m-d', strtotime('+1 day', strtotime($weak1End))),
		];
	}
}

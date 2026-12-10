<?php

use App\Libraries\PayPeriodCalendar;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class PayPeriodCalendarTest extends CIUnitTestCase
{
	public function test2026EmpiezaConElPeriodoDeTransicion(): void
	{
		$periods = PayPeriodCalendar::forYear(2026);

		$this->assertCount(26, $periods);
		$this->assertSame(
			['start' => '2025-12-14', 'finish' => '2026-01-03', 'weak1End' => '2025-12-31', 'weak2Start' => '2026-01-01'],
			$periods[0]
		);
		$this->assertSame(
			['start' => '2026-01-04', 'finish' => '2026-01-17', 'weak1End' => '2026-01-10', 'weak2Start' => '2026-01-11'],
			$periods[1]
		);
		$this->assertSame(['2026-01-18', '2026-01-31'], [$periods[2]['start'], $periods[2]['finish']]);
		$this->assertSame(['2026-12-06', '2026-12-19'], [$periods[25]['start'], $periods[25]['finish']]);
	}

	public function testPeriodosContinuosDeDomingoASabado(): void
	{
		foreach ([2026, 2027, 2028, 2029] as $year) {
			$periods = PayPeriodCalendar::forYear($year);
			foreach ($periods as $i => $p) {
				$this->assertSame('6', date('w', strtotime($p['finish'])), "$year: termina en sabado");
				$this->assertSame($year, (int)substr($p['finish'], 0, 4), "$year: pertenece al ano en que termina");
				if ($i > 0) {
					$this->assertSame(date('Y-m-d', strtotime('+1 day', strtotime($periods[$i - 1]['finish']))), $p['start']);
				}
			}
			// el siguiente ano empieza el dia despues del ultimo periodo
			$next = PayPeriodCalendar::forYear($year + 1);
			$this->assertSame(date('Y-m-d', strtotime('+1 day', strtotime(end($periods)['finish']))), $next[0]['start']);
		}
	}

	public function test2027Y2028(): void
	{
		$p2027 = PayPeriodCalendar::forYear(2027);
		$this->assertCount(26, $p2027);
		$this->assertSame(['2026-12-20', '2027-01-02'], [$p2027[0]['start'], $p2027[0]['finish']]);

		// 2028 tiene 27 periodos: del 1-ene al 30-dic
		$p2028 = PayPeriodCalendar::forYear(2028);
		$this->assertCount(27, $p2028);
		$this->assertSame('2028-01-01', $p2028[0]['finish']);
		$this->assertSame('2028-12-30', end($p2028)['finish']);
	}

	public function testAntesDe2026NoHayPeriodos(): void
	{
		$this->assertSame([], PayPeriodCalendar::forYear(2025));
	}
}

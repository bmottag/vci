<?php

use App\Libraries\BankTimeCalculator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class BankTimeCalculatorTest extends CIUnitTestCase
{
	public function testExcesoVaAlBanco(): void
	{
		$result = BankTimeCalculator::calculate(95.5, 10);

		$this->assertSame(88.0, $result['paid_hours']);
		$this->assertSame(7.5, $result['to_bank']);
		$this->assertSame(0.0, $result['from_bank']);
		$this->assertSame(17.5, $result['new_balance']);
		$this->assertSame(BankTimeCalculator::MOVEMENT_ADD, $result['movement']);
	}

	public function testExactamente88NoMueveElBanco(): void
	{
		$result = BankTimeCalculator::calculate(88, 10);

		$this->assertSame(88.0, $result['paid_hours']);
		$this->assertSame(10.0, $result['new_balance']);
		$this->assertSame('', $result['movement']);
	}

	public function testFaltanHorasYElSaldoAlcanza(): void
	{
		$result = BankTimeCalculator::calculate(80, 20);

		$this->assertSame(88.0, $result['paid_hours']);
		$this->assertSame(8.0, $result['from_bank']);
		$this->assertSame(12.0, $result['new_balance']);
		$this->assertSame(BankTimeCalculator::MOVEMENT_SUBTRACT, $result['movement']);
	}

	public function testFaltanHorasYElSaldoNoAlcanza(): void
	{
		$result = BankTimeCalculator::calculate(70, 5.25);

		$this->assertSame(75.25, $result['paid_hours']);
		$this->assertSame(5.25, $result['from_bank']);
		$this->assertSame(0.0, $result['new_balance']);
	}

	public function testSinSaldoSePaganLasTrabajadas(): void
	{
		$result = BankTimeCalculator::calculate(60.333, 0);

		$this->assertSame(60.333, $result['paid_hours']);
		$this->assertSame(0.0, $result['from_bank']);
		$this->assertSame('', $result['movement']);
	}

	public function testBonusCalculaLasHorasParaAtras(): void
	{
		// $1,000 a $35/h con 9.6% de vacaciones: 912.41 regular + 87.59 vacaciones = 26.069 h
		$result = BankTimeCalculator::bonus(1000, 35, 0.096, 40);

		$this->assertNull($result['error']);
		$this->assertSame(912.41, $result['cost_regular']);
		$this->assertSame(87.59, $result['cost_vacation']);
		$this->assertSame(26.069, $result['hours']);
		$this->assertSame(13.931, $result['new_balance']);
	}

	public function testBonusNoPuedePasarDelSaldo(): void
	{
		$result = BankTimeCalculator::bonus(1000, 35, 0.04, 20);

		$this->assertNotNull($result['error']);
	}

	public function testVacationRatePorTipo(): void
	{
		$this->assertSame(0.096, BankTimeCalculator::vacationRate(1));
		$this->assertSame(0.04, BankTimeCalculator::vacationRate(2));
	}
}

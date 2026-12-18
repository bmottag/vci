<?php

use App\Libraries\T4Calculator;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class T4CalculatorTest extends CIUnitTestCase
{
	private array $cpp = [
		'max_contribution'      => 4230.45,
		'ympe'                  => 74600,
		'yampe'                 => 85000,
		'cpp2_max_contribution' => 416,
	];

	private array $ei = [
		'max_insurable_earnings' => 68900,
		'rate'                   => 1.64,
	];

	private function employee(array $data = []): array
	{
		return $data + [
			'gross_salary'     => 39674.28,
			'ee_cpp'           => 2308.56,
			'ee_cpp2'          => 0,
			'ee_ei'            => 650.66,
			'tax'              => 11035.74,
			'gwl_deductions'   => 2329.98,
			'drafts'           => 0,
			'social_insurance' => '536 468 093',
			'address'          => '55 - 4740 Dalton Dr NW',
			't4_dental_code'   => 2,
			't4_cpp_exempt'    => 0,
			't4_ei_exempt'     => 0,
		];
	}

	public function testCasillasPrincipales(): void
	{
		$t4 = T4Calculator::calculate($this->employee(), $this->cpp, $this->ei);

		$this->assertSame(39674.28, $t4['boxes']['14']);
		$this->assertSame(2308.56, $t4['boxes']['16']);
		$this->assertSame(650.66, $t4['boxes']['18']);
		$this->assertSame(11035.74, $t4['boxes']['22']);
		$this->assertSame(39674.28, $t4['boxes']['24']);
		$this->assertSame(39674.28, $t4['boxes']['26']);
		$this->assertSame('536468093', $t4['boxes']['12']);
		$this->assertSame(2, $t4['boxes']['45']);
		$this->assertSame([], $t4['other']);
		$this->assertSame([], $t4['warnings']);
	}

	public function testGananciasAseguradasYPensionablesConTope(): void
	{
		$t4 = T4Calculator::calculate($this->employee(['gross_salary' => 120000]), $this->cpp, $this->ei);

		$this->assertSame(68900.0, $t4['boxes']['24']);
		$this->assertSame(85000.0, $t4['boxes']['26']);
	}

	public function testExentoDeEiDejaVaciaLaCasilla24(): void
	{
		$t4 = T4Calculator::calculate($this->employee(['ee_ei' => 0, 't4_ei_exempt' => 1]), $this->cpp, $this->ei);

		$this->assertNull($t4['boxes']['24']);
		$this->assertTrue($t4['boxes']['28']['ei']);
		$this->assertSame([], $t4['warnings']);
	}

	public function testEiEnCeroSinExencionAvisa(): void
	{
		$t4 = T4Calculator::calculate($this->employee(['ee_ei' => 0]), $this->cpp, $this->ei);

		$this->assertCount(1, $t4['warnings']);
		$this->assertStringContainsString('EE EI is 0', $t4['warnings'][0]);
	}

	public function testCasilla85Opcional(): void
	{
		$t4 = T4Calculator::calculate($this->employee(), $this->cpp, $this->ei, true);

		$this->assertSame(['85' => 2329.98], $t4['other']);
	}

	public function testDatosFaltantes(): void
	{
		$t4 = T4Calculator::calculate($this->employee(['t4_dental_code' => null, 'social_insurance' => '123', 'drafts' => 1]), null, null);

		$this->assertNull($t4['boxes']['24']);
		$this->assertNull($t4['boxes']['26']);
		$this->assertNull($t4['boxes']['45']);
		$this->assertCount(5, $t4['warnings']);
	}
}

<?php

namespace App\Libraries;

use TCPDF;

/**
 * T4 - Statement of Remuneration Paid, con el diseno de las casillas de la CRA.
 * Una pagina carta por empleado con dos copias del slip.
 * @since 25/11/2026
 */
class T4SlipPdf
{
	private TCPDF $pdf;

	private const FONT   = 'dejavusans';
	private const MARGIN = 8;
	private const WIDTH  = 199.9; // 215.9 - 2 margenes
	private const ROW    = 10.5;

	/** Casillas de dinero de la derecha, de a dos por renglon, como en el formulario */
	private const MONEY_ROWS = [
		[['14', "Employment income\nRevenus d'emploi"], ['22', "Income tax deducted\nImpôt sur le revenu retenu"]],
		[['16', "Employee's CPP contributions\nCotisations de l'employé au RPC"], ['17', "Employee's QPP contributions\nCotisations de l'employé au RRQ"]],
		[['16A', "Employee's second CPP contributions\nDeuxièmes cotisations de l'employé au RPC"], ['17A', "Employee's second QPP contributions\nDeuxièmes cotisations de l'employé au RRQ"]],
		[['24', "EI insurable earnings\nGains assurables d'AE"], ['26', "CPP/QPP pensionable earnings\nGains ouvrant droit à pension – RPC/RRQ"]],
		[['18', "Employee's EI premiums\nCotisations de l'employé à l'AE"], ['44', "Union dues\nCotisations syndicales"]],
		[['20', "RPP contributions\nCotisations à un RPA"], ['46', "Charitable donations\nDons de bienfaisance"]],
		[['52', "Pension adjustment\nFacteur d'équivalence"], ['50', "RPP or DPSP registration number\nN° d'agrément d'un RPA ou d'un RPDB"]],
		[['55', "Employee's PPIP premiums\nCotisations de l'employé au RPAP"], ['56', "PPIP insurable earnings\nGains assurables du RPAP"]],
	];

	private const COPIES = [
		'Copy 2 – Employee: attach to your federal tax return if you file on paper – Copie 2',
		'Copy 3 – Employee: keep for your records – Copie 3',
	];

	public function __construct(string $title)
	{
		$this->pdf = new TCPDF('P', 'mm', 'LETTER', true, 'UTF-8');
		$this->pdf->SetCreator('VCI');
		$this->pdf->SetAuthor('VCI');
		$this->pdf->SetTitle($title);
		$this->pdf->setPrintHeader(false);
		$this->pdf->setPrintFooter(false);
		$this->pdf->SetMargins(self::MARGIN, self::MARGIN, self::MARGIN);
		$this->pdf->SetAutoPageBreak(false);
		$this->pdf->SetLineWidth(0.2);
	}

	/**
	 * @param array $employer ['name', 'address' => string[], 'businessNumber']
	 * @param array $employee ['first_name', 'last_name', 'address', 'postal_code']
	 * @param array $t4       resultado de T4Calculator::calculate()
	 */
	public function addSlip(int $year, array $employer, array $employee, array $t4): void
	{
		$this->pdf->AddPage();
		$this->drawSlip(self::MARGIN, self::MARGIN, self::COPIES[0], $year, $employer, $employee, $t4);
		$this->pdf->SetLineStyle(['width' => 0.2, 'dash' => '2,2']);
		$this->pdf->Line(self::MARGIN, 141, self::MARGIN + self::WIDTH, 141);
		$this->pdf->SetLineStyle(['width' => 0.2, 'dash' => 0]);
		$this->drawSlip(self::MARGIN, 145, self::COPIES[1], $year, $employer, $employee, $t4);
	}

	public function output(string $fileName): string
	{
		return $this->pdf->Output($fileName, 'S');
	}

	private function drawSlip(float $x, float $y, string $copy, int $year, array $employer, array $employee, array $t4): void
	{
		$pdf   = $this->pdf;
		$boxes = $t4['boxes'];

		// Copia y Protected B
		$pdf->SetFont(self::FONT, '', 6);
		$pdf->SetXY($x, $y);
		$pdf->Cell(self::WIDTH / 2, 4, $copy, 0, 0, 'L');
		$pdf->SetFont(self::FONT, 'B', 6.5);
		$pdf->Cell(self::WIDTH / 2, 4, 'Protected B when completed / Protégé B une fois rempli', 0, 0, 'R');

		// Encabezado: empleador, ano y titulo
		$top = $y + 5;
		$pdf->Rect($x, $top, 92, 20);
		$this->label($x + 1, $top + 0.8, 90, "Employer's name – Nom de l'employeur");
		$pdf->SetFont(self::FONT, 'B', 8.5);
		$pdf->SetXY($x + 2, $top + 4.5);
		$pdf->Cell(88, 4, $employer['name'], 0, 2, 'L');
		$pdf->SetFont(self::FONT, '', 7.5);
		foreach ($employer['address'] as $line) {
			$pdf->Cell(88, 3.6, $line, 0, 2, 'L');
		}

		$pdf->Rect($x + 94, $top, 22, 20);
		$this->label($x + 95, $top + 0.8, 20, "Year\nAnnée", 'C');
		$pdf->SetFont(self::FONT, 'B', 14);
		$pdf->SetXY($x + 94, $top + 9);
		$pdf->Cell(22, 8, (string)$year, 0, 0, 'C');

		$pdf->SetFont(self::FONT, '', 6.5);
		$pdf->SetXY($x + 118, $top);
		$pdf->Cell(60, 3.5, 'Canada Revenue Agency   Agence du revenu du Canada', 0, 0, 'L');
		$pdf->SetFont(self::FONT, 'B', 22);
		$pdf->SetXY($x + 176, $top - 1);
		$pdf->Cell(self::WIDTH - 176, 10, 'T4', 0, 0, 'R');
		$pdf->SetFont(self::FONT, 'B', 8.5);
		$pdf->SetXY($x + 118, $top + 9);
		$pdf->MultiCell(self::WIDTH - 118, 4, "Statement of Remuneration Paid\nÉtat de la rémunération payée", 0, 'L');

		// Columna izquierda
		$body = $top + 22;
		$r    = self::ROW;
		$this->box($x, $body, 92, $r, '54', "Employer's account number / Numéro de compte de l'employeur", $employer['businessNumber'], 'L');

		$this->box($x, $body + $r, 27, $r, '10', "Province of employment\nProvince d'emploi", $boxes['10'], 'C');
		$this->box($x + 27, $body + $r, 31, $r, '12', "Social insurance number\nN° d'assurance sociale", $this->formatSin($boxes['12']), 'C');
		$this->exemptBox($x + 58, $body + $r, 34, $r, $boxes['28']);

		$this->box($x, $body + 2 * $r, 30, $r, '29', "Employment code\nCode d'emploi", '', 'C');
		$dental = $boxes['45'] !== null ? $boxes['45'] . ' – ' . T4Calculator::DENTAL_CODES[$boxes['45']] : '';
		$this->box($x + 30, $body + 2 * $r, 62, $r, '45', "Employer-offered dental benefits\nPrestations dentaires offertes par l'employeur", $dental, 'L', 6.5);

		$this->employeeBox($x, $body + 3 * $r, 92, 5 * $r, $employee);

		// Columna derecha: casillas de dinero
		$colX = $x + 94;
		$colW = (self::WIDTH - 94) / 2;
		foreach (self::MONEY_ROWS as $i => $row) {
			foreach ($row as $j => [$number, $label]) {
				$this->box($colX + $j * $colW, $body + $i * $r, $colW, $r, $number, $label, $this->amount($number, $boxes[$number] ?? null));
			}
		}

		// Otra informacion
		$this->otherInformation($x, $body + 8 * $r + 2, $t4['other']);
	}

	/** Casilla con numero, etiqueta y valor */
	private function box(float $x, float $y, float $w, float $h, string $number, string $label, string $value, string $align = 'R', float $size = 9): void
	{
		$pdf = $this->pdf;
		$pdf->Rect($x, $y, $w, $h);

		$tagW = 2 + 1.6 * strlen($number);
		$pdf->SetFillColor(225, 225, 225);
		$pdf->SetFont(self::FONT, 'B', 6.5);
		$pdf->SetXY($x, $y);
		$pdf->Cell($tagW, 3.4, $number, 1, 0, 'C', true);

		$this->label($x + $tagW + 0.5, $y + 0.3, $w - $tagW - 1, $label);

		if ($value !== '') {
			$pdf->SetFont(self::FONT, 'B', $size);
			$pdf->SetXY($x + 1, $y + $h - 4.6);
			$pdf->Cell($w - 2, 4.2, $value, 0, 0, $align);
		}
	}

	/** Casilla 28: exenciones CPP/QPP, EI y PPIP */
	private function exemptBox(float $x, float $y, float $w, float $h, array $exempt): void
	{
		$pdf = $this->pdf;
		$pdf->Rect($x, $y, $w, $h);
		$pdf->SetFillColor(225, 225, 225);
		$pdf->SetFont(self::FONT, 'B', 6.5);
		$pdf->SetXY($x, $y);
		$pdf->Cell(5.2, 3.4, '28', 1, 0, 'C', true);
		$this->label($x + 6, $y + 0.3, $w - 7, 'Exempt – Exemption');

		$checks = [['CPP/QPP', $exempt['cpp']], ['EI', $exempt['ei']], ['PPIP', false]];
		$cellW  = ($w - 2) / 3;
		foreach ($checks as $i => [$name, $checked]) {
			$cx = $x + 1 + $i * $cellW;
			$pdf->SetFont(self::FONT, '', 5.5);
			$pdf->SetXY($cx, $y + 4);
			$pdf->Cell($cellW, 2.5, $name, 0, 0, 'C');
			$sx = $cx + $cellW / 2 - 1.5;
			$pdf->Rect($sx, $y + 6.8, 3, 3);
			if ($checked) {
				$pdf->SetFont(self::FONT, 'B', 8);
				$pdf->SetXY($sx, $y + 6.6);
				$pdf->Cell(3, 3.4, 'X', 0, 0, 'C');
			}
		}
	}

	/** Nombre y direccion del empleado */
	private function employeeBox(float $x, float $y, float $w, float $h, array $employee): void
	{
		$pdf = $this->pdf;
		$pdf->Rect($x, $y, $w, $h);
		$pdf->SetFont(self::FONT, 'B', 6.5);
		$pdf->SetXY($x + 1, $y + 0.8);
		$pdf->Cell($w - 2, 3, "Employee's name and address – Nom et adresse de l'employé", 0, 0, 'L');

		$this->label($x + 1, $y + 4.5, 50, "Last name (in capital letters) – Nom de famille (en lettres moulées)");
		$this->label($x + 56, $y + 4.5, 26, 'First name – Prénom');
		$this->label($x + 82, $y + 4.5, 10, "Initial\nInitiale");

		$pdf->SetFont(self::FONT, 'B', 9);
		$pdf->SetXY($x + 2, $y + 10);
		$pdf->Cell(53, 5, mb_strtoupper($this->cleanName($employee['last_name'])), 0, 0, 'L');
		$pdf->Cell(36, 5, $this->cleanName($employee['first_name']), 0, 0, 'L');

		$address = trim((string)$employee['address']);
		$postal  = trim((string)($employee['postal_code'] ?? ''));
		if ($postal !== '' && stripos(str_replace(' ', '', $address), str_replace(' ', '', $postal)) === false) {
			$address .= ($address !== '' ? "\n" : '') . $postal;
		}
		$pdf->SetFont(self::FONT, '', 8.5);
		$pdf->SetXY($x + 2, $y + 18);
		$pdf->MultiCell($w - 4, 4, $address, 0, 'L', false, 1, '', '', true, 0, false, true, $h - 20);
	}

	/** Otra informacion: 6 pares casilla / monto */
	private function otherInformation(float $x, float $y, array $other): void
	{
		$pdf = $this->pdf;
		$pdf->Rect($x, $y, 30, 16);
		$this->label($x + 1, $y + 1.5, 28, "Other information\n(see over)\n\nAutres renseignements\n(voir au verso)", 'L', 5.8);

		$pairs = [];
		foreach ($other as $number => $value) {
			$pairs[] = [(string)$number, number_format((float)$value, 2)];
		}

		$pairW = (self::WIDTH - 30) / 3;
		for ($i = 0; $i < 6; $i++) {
			$px = $x + 30 + ($i % 3) * $pairW;
			$py = $y + intdiv($i, 3) * 8;
			[$number, $value] = $pairs[$i] ?? ['', ''];

			$pdf->Rect($px, $py, 14, 8);
			$pdf->Rect($px + 14, $py, $pairW - 14, 8);
			$this->label($px + 0.5, $py + 0.3, 13, 'Box – Case', 'C');
			$this->label($px + 14.5, $py + 0.3, $pairW - 15, 'Amount – Montant');

			$pdf->SetFont(self::FONT, 'B', 9);
			$pdf->SetXY($px, $py + 3.4);
			$pdf->Cell(14, 4.2, $number, 0, 0, 'C');
			$pdf->SetXY($px + 14, $py + 3.4);
			$pdf->Cell($pairW - 15, 4.2, $value, 0, 0, 'R');
		}
	}

	private function label(float $x, float $y, float $w, string $text, string $align = 'L', float $size = 5): void
	{
		$this->pdf->SetFont(self::FONT, '', $size);
		$this->pdf->SetXY($x, $y);
		$this->pdf->MultiCell($w, 2.1, $text, 0, $align);
	}

	/** Monto de una casilla: vacio si no aplica o es cero (la 14 siempre se llena) */
	private function amount(string $number, $value): string
	{
		if ($value === null || (!is_numeric($value)) || ((float)$value == 0 && $number !== '14')) {
			return '';
		}
		return number_format((float)$value, 2);
	}

	private function formatSin(string $sin): string
	{
		return strlen($sin) === 9 ? substr($sin, 0, 3) . ' ' . substr($sin, 3, 3) . ' ' . substr($sin, 6) : $sin;
	}

	/** Quita las notas entre parentesis que se usan en la app, ej. "Beraki (ERENA)" */
	private function cleanName(string $name): string
	{
		return trim(preg_replace('/\s+/', ' ', preg_replace('/\([^)]*\)/', '', $name)));
	}
}

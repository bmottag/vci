<?php
	/**
	 * Paystub PDF (TCPDF writeHTML)
	 * El logo lo dibuja PdfBuilder en la esquina superior izquierda (x = 10, y = 8, 30 mm)
	 * $paystub: fila de get_paystub_by_period | $ytd: acumulados del año hasta este periodo
	 */

	$blue  = '#3274B8';
	$navy  = '#1E3A5F';
	$grey  = '#6B7280';
	$soft  = '#EEF4FB';
	$line  = '#D5DEE8';

	$n     = fn($v) => number_format((float)$v, 2);
	$money = fn($v) => '$' . number_format((float)$v, 2);
	$fecha = fn($d) => $d ? date('d-m-Y', strtotime($d)) : '';

	$employee     = esc($paystub['employee']);
	$employeeAddr = esc($paystub['address']);
	$employeeCity = 'Calgary AB ' . esc($paystub['postal_code']);

	$employerName = 'V Contracting Inc.';
	$employerAddr = 'P.O Box 84209 Market Mall';
	$employerCity = 'Calgary AB T3A5C4';

	$payDate  = $fecha($paystub['paystub_date_issue']);
	$netPay   = $money($paystub['net_pay']);
	$rate     = (float)$paystub['employee_rate_paystub'];
	//Bonus: el Gross Salary es el bono (sin horas); el Bank Time Bonus se paga como horas regulares + vacaciones
	$bonus    = $paystub['paystub_type'] == PAYSTUB_BONUS ? (float)$paystub['gross_salary'] : 0;
	//Bank Time Bonus: no hay horas trabajadas, se muestran las horas pagadas del banco
	$totalHours = $paystub['paystub_type'] == PAYSTUB_BANK_TIME_BONUS ? $paystub['total_regular_hours'] : $paystub['total_worked_hours'];

	//memo: "Payroll Period Aug 16 - 29, 2026" (con mes en ambos extremos si cambia)
	$start = strtotime($paystub['date_start']);
	$end   = strtotime($paystub['date_finish']);
	$memo  = ($paystub['paystub_type'] == PAYSTUB_BONUS ? 'Bonus - ' : ($paystub['paystub_type'] == PAYSTUB_BANK_TIME_BONUS ? 'Bank Time Bonus - ' : ''))
		. 'Payroll Period ' . date('M j', $start) . ' - '
		. (date('m', $start) == date('m', $end) ? date('j', $end) : date('M j', $end))
		. ', ' . date('Y', $end);

	//estilos reutilizables
	$sectionTitle = 'color:' . $navy . '; font-size:8.5pt; font-weight:bold; border-bottom:1px solid ' . $blue . ';';
	$colHead      = 'color:' . $grey . '; font-size:7pt; font-weight:bold; border-bottom:1px solid ' . $blue . ';';
	$label        = 'color:' . $grey . '; font-size:7.5pt;';
	$cell         = 'font-size:8pt; color:#1F2937; border-bottom:0.3px solid ' . $line . ';';

	//filas de una tabla de detalle; $cols = [[texto, ancho, align], ...]
	$row = function (array $cols) use ($cell) {
		$tr = '<tr>';
		foreach ($cols as [$text, $width, $align]) {
			$tr .= '<td width="' . $width . '" align="' . $align . '" style="' . $cell . '">' . $text . '</td>';
		}
		return $tr . '</tr>';
	};
	$head = function (string $title, array $cols) use ($sectionTitle, $colHead) {
		$tr = '<tr>';
		foreach ($cols as $i => [$text, $width, $align]) {
			$tr .= '<td width="' . $width . '" align="' . $align . '" style="' . ($i == 0 ? $sectionTitle : $colHead) . '">' . ($i == 0 ? $title : $text) . '</td>';
		}
		return $tr . '</tr>';
	};

	$html = '<style>
		td { font-family: helvetica; }
	</style>';

	/* ---------- CABECERA: logo + direccion de la empresa | titulo, pay date, net pay ---------- */
	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="55%"></td>
			<td width="45%" align="right">
				<span style="color:' . $navy . '; font-size:18pt; font-weight:bold;">PAY STUB</span><br>
				<span style="color:' . $blue . '; font-size:8pt; letter-spacing:1px;">Pay Stub Detail</span>
			</td>
		</tr>
	</table>';

	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="55%" style="font-size:8.5pt; color:#1F2937; line-height:1.35;">
				<br><br><br>
				' . $employerName . '<br>' . $employerAddr . '<br>' . $employerCity . '
			</td>
			<td width="45%">
				<table cellspacing="0" cellpadding="5" border="0">
					<tr>
						<td width="50%" style="background-color:' . $soft . '; color:' . $grey . '; font-size:7pt;">PAY DATE<br><span style="color:' . $navy . '; font-size:10pt; font-weight:bold;">' . $payDate . '</span></td>
						<td width="50%" align="right" style="background-color:' . $blue . '; color:#FFFFFF; font-size:7pt;">NET PAY<br><span style="font-size:12pt; font-weight:bold;">' . $netPay . '</span></td>
					</tr>
				</table>
			</td>
		</tr>
	</table>';

	$html .= '<br><br><table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="55%" style="font-size:9.5pt; color:#1F2937; line-height:1.4;">
				<b>' . $employee . '</b><br>' . $employeeAddr . '<br>' . $employeeCity . '
			</td>
			<td width="45%"></td>
		</tr>
	</table>';

	$html .= '<br><br><table cellspacing="0" cellpadding="0" border="0"><tr><td style="border-top:2.5px solid ' . $blue . '; font-size:2pt;">&nbsp;</td></tr></table>';

	/* ---------- EMPLOYER / PAY PERIOD ---------- */
	$block = function (string $title, string $body) use ($sectionTitle) {
		return '<table cellspacing="0" cellpadding="3" border="0">
			<tr><td style="' . $sectionTitle . '">' . $title . '</td></tr>
			<tr><td style="font-size:8pt; color:#1F2937; line-height:1.35;">' . $body . '</td></tr>
		</table>';
	};

	$periodo = '<table cellspacing="0" cellpadding="2" border="0">
		<tr><td colspan="2" style="' . $sectionTitle . '">PAY PERIOD</td></tr>
		<tr><td width="60%" style="' . $label . '">Period Beginning</td><td width="40%" align="right" style="font-size:8pt;">' . $fecha($paystub['date_start']) . '</td></tr>
		<tr><td width="60%" style="' . $label . '">Period Ending</td><td width="40%" align="right" style="font-size:8pt;">' . $fecha($paystub['date_finish']) . '</td></tr>
		<tr><td width="60%" style="' . $label . '">Pay Date</td><td width="40%" align="right" style="font-size:8pt;">' . $payDate . '</td></tr>
		<tr><td width="60%" style="' . $label . '">Total Hours</td><td width="40%" align="right" style="font-size:8pt; font-weight:bold;">' . $n($totalHours) . '</td></tr>
	</table>';

	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="47%">' . $block('EMPLOYER', $employerName . '<br>' . $employerAddr . '<br>' . $employerCity) . '</td>
			<td width="6%"></td>
			<td width="47%">' . $periodo . '</td>
		</tr>
	</table><br><br>';

	/* ---------- EMPLOYEE / MEMO ---------- */
	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="47%">' . $block('EMPLOYEE', $employee . '<br>' . $employeeAddr . '<br>' . $employeeCity) . '</td>
			<td width="6%"></td>
			<td width="47%">' . $block('MEMO', $memo) . '</td>
		</tr>
	</table><br><br>';

	/* ---------- BENEFITS / NET PAY ---------- */
	$benefits = '<table cellspacing="0" cellpadding="3" border="0">'
		. $head('BENEFITS', [['', '43%', 'left'], ['Accrued', '19%', 'right'], ['Used', '19%', 'right'], ['Available', '19%', 'right']])
		. $row([['Vacation', '43%', 'left'], [$n(0), '19%', 'right'], [$n(0), '19%', 'right'], [$n(0), '19%', 'right']])
		. '</table>';

	$netBox = '<table cellspacing="0" cellpadding="5" border="0">
		<tr>
			<td width="55%" style="background-color:' . $navy . '; color:#FFFFFF; font-size:9pt; font-weight:bold;">NET PAY:</td>
			<td width="45%" align="right" style="background-color:' . $navy . '; color:#FFFFFF; font-size:11pt; font-weight:bold;">' . $netPay . '</td>
		</tr>
		<tr>
			<td width="55%" style="background-color:' . $soft . '; color:' . $grey . '; font-size:8pt;">Acct#:</td>
			<td width="45%" align="right" style="background-color:' . $soft . '; font-size:8pt;">' . $netPay . '</td>
		</tr>
	</table>';

	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="47%">' . $benefits . '</td>
			<td width="6%"></td>
			<td width="47%">' . $netBox . '</td>
		</tr>
	</table>';

	/* ---------- linea de corte ---------- */
	$html .= '<br><br><table cellspacing="0" cellpadding="0" border="0"><tr><td style="border-top:0.5px dashed #9CA3AF; font-size:2pt;">&nbsp;</td></tr></table><br><br>';

	/* ---------- PAY / DEDUCTIONS ---------- */
	$payCols = fn($a, $b, $c, $d, $e) => [[$a, '45%', 'left'], [$b, '11%', 'right'], [$c, '11%', 'right'], [$d, '16.5%', 'right'], [$e, '16.5%', 'right']];

	$pay = '<table cellspacing="0" cellpadding="3" border="0">'
		. $head('PAY', $payCols('', 'Hours', 'Rate', 'Current', 'YTD'))
		. $row($payCols('Employee Taxes Paid by Employer', '-', '-', $n(0), $n(0)))
		. $row($payCols('Regular Pay', $n($paystub['total_regular_hours']), $n($rate), $n($paystub['cost_regular_salary']), $n($ytd['cost_regular_salary'])))
		. $row($payCols('Overtime Pay', $n($paystub['total_overtime_hours']), $n($rate * 1.5), $n($paystub['cost_over_time']), $n($ytd['cost_over_time'])))
		. $row($payCols('Vacation Pay', '-', '-', $n($paystub['cost_vacation_regular_salary']), $n($ytd['cost_vacation_regular_salary'])))
		. $row($payCols('Bonus', '-', '-', $n($bonus), $n($ytd['bonus'])))
		. '</table>';

	$dedCols = fn($a, $b, $c) => [[$a, '56%', 'left'], [$b, '22%', 'right'], [$c, '22%', 'right']];

	$deductions = '<table cellspacing="0" cellpadding="3" border="0">'
		. $head('DEDUCTIONS', $dedCols('', 'Current', 'YTD'))
		. $row($dedCols('GWL Deductions', $n($paystub['gwl_deductions']), $n($ytd['gwl_deductions'])))
		. '</table>';

	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="56%">' . $pay . '</td>
			<td width="4%"></td>
			<td width="40%">' . $deductions . '</td>
		</tr>
	</table><br><br>';

	/* ---------- TAXES / SUMMARY ---------- */
	$taxes = '<table cellspacing="0" cellpadding="3" border="0">'
		. $head('TAXES', $dedCols('', 'Current', 'YTD'))
		. $row($dedCols('Income Tax', $n($paystub['tax']), $n($ytd['tax'])))
		. $row($dedCols('Employment Insurance', $n($paystub['ee_ei']), $n($ytd['ee_ei'])))
		. $row($dedCols('Canada Pension Plan', $n($paystub['ee_cpp']), $n($ytd['ee_cpp'])))
		. $row($dedCols('Second Canada Pension Plan', $n($paystub['ee_cpp2']), $n($ytd['ee_cpp2'])))
		. '</table>';

	$sumRow = fn($a, $b, $c) => '<tr>
		<td width="44%" style="font-size:8pt; color:#1F2937;">' . $a . '</td>
		<td width="28%" align="right" style="font-size:8pt;">' . $b . '</td>
		<td width="28%" align="right" style="font-size:8pt; color:' . $grey . ';">' . $c . '</td>
	</tr>';

	$summary = '<table cellspacing="0" cellpadding="4" border="0" style="border:0.5px solid ' . $line . ';">
		<tr style="background-color:' . $soft . ';">
			<td width="44%" style="color:' . $navy . '; font-size:8.5pt; font-weight:bold;">SUMMARY</td>
			<td width="28%" align="right" style="color:' . $grey . '; font-size:7pt; font-weight:bold;">Current</td>
			<td width="28%" align="right" style="color:' . $grey . '; font-size:7pt; font-weight:bold;">YTD</td>
		</tr>'
		. $sumRow('Total Pay', $money($paystub['gross_salary']), $money($ytd['gross_salary']))
		. $sumRow('Taxes', $money($paystub['ee_total_taxes']), $money($ytd['ee_total_taxes']))
		. $sumRow('Deductions', $money($paystub['gwl_deductions']), $money($ytd['gwl_deductions']))
		. '<tr>
			<td width="44%" style="background-color:' . $blue . '; color:#FFFFFF; font-size:10pt; font-weight:bold;">Net Pay</td>
			<td width="28%" align="right" style="background-color:' . $blue . '; color:#FFFFFF; font-size:10pt; font-weight:bold;">' . $netPay . '</td>
			<td width="28%" style="background-color:' . $blue . ';"></td>
		</tr>
	</table>';

	$html .= '<table cellspacing="0" cellpadding="0" border="0">
		<tr>
			<td width="56%">' . $taxes . '</td>
			<td width="4%"></td>
			<td width="40%">' . $summary . '</td>
		</tr>
	</table>';

	echo $html;

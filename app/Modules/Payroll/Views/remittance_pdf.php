<?php
	// Remittance de un periodo para TCPDF (carta horizontal): detalle por empleado, resumen,
	// Gross Payroll del periodo y WCB acumulado del ano
	$money = fn($v) => '$' . number_format((float)$v, 2);
	$day   = fn($date) => date('M d, Y', strtotime($date));

	// Paleta
	$navy   = '#1f3864';
	$band   = '#e8edf5';
	$zebra  = '#f6f8fb';
	$accent = '#dbe8f7';
	$line   = '#c9d3e3';

	$columns = [
		'gross_salary'   => 'Gross Salary',
		'ee_cpp'         => 'EE CPP',
		'ee_cpp2'        => 'EE CPP2',
		'er_cpp'         => 'ER CPP',
		'er_cpp2'        => 'ER CPP2',
		'ee_ei'          => 'EE EI',
		'er_ei'          => 'ER EI',
		'tax'            => 'TAX',
		'gwl_deductions' => 'Canada Life',
		'remittance'     => 'Remittance',
		'net_pay'        => 'Net Pay',
	];
	// Anchos (%): iguales en todas las tablas para que las columnas queden alineadas
	$w1 = '15%';
	$w2 = '4.5%';
	$wm = '7.318%';

	$moneyCells = function ($row, $bold = false) use ($columns, $money, $wm, $accent) {
		$html = '';
		foreach ($columns as $c => $label) {
			$bg    = $c == 'remittance' ? ' bgcolor="' . $accent . '"' : '';
			$value = $bold ? '<b>' . $money($row[$c]) . '</b>' : $money($row[$c]);
			$html .= '<td width="' . $wm . '" align="right"' . $bg . '>' . $value . '</td>';
		}
		return $html;
	};

	$headerRow = function ($first, $second) use ($columns, $w1, $w2, $wm, $navy) {
		$html = '<tr bgcolor="' . $navy . '" color="#ffffff"><td width="' . $w1 . '"><b>' . $first . '</b></td><td width="' . $w2 . '" align="right"><b>' . $second . '</b></td>';
		foreach ($columns as $label) {
			$html .= '<td width="' . $wm . '" align="right"><b>' . $label . '</b></td>';
		}
		return $html . '</tr>';
	};

	$sectionRow = fn($text) => '<tr bgcolor="' . $band . '"><td width="100%" colspan="' . (count($columns) + 2) . '" color="' . $navy . '"><b>' . $text . '</b></td></tr>';

	$totalRow = fn($label, $second, $t) => '<tr bgcolor="' . $band . '"><td width="' . $w1 . '" style="border-top: 1px solid ' . $navy . ';"><b>' . $label . '</b></td>'
		. '<td width="' . $w2 . '" align="right" style="border-top: 1px solid ' . $navy . ';"><b>' . $second . '</b></td>'
		. str_replace('<td ', '<td style="border-top: 1px solid ' . $navy . ';" ', $moneyCells($t, true)) . '</tr>';

	$costRows = function ($direct, $admin, $total) use ($moneyCells, $totalRow, $w1, $w2, $zebra) {
		return '<tr><td width="' . $w1 . '">Direct Cost <span style="color: #888888;">(Field)</span></td><td width="' . $w2 . '" align="right">' . $direct['employees'] . '</td>' . $moneyCells($direct) . '</tr>'
			. '<tr bgcolor="' . $zebra . '"><td width="' . $w1 . '">Admin Cost</td><td width="' . $w2 . '" align="right">' . $admin['employees'] . '</td>' . $moneyCells($admin) . '</tr>'
			. $totalRow('Total', $total['employees'], $total);
	};

	// Tarjeta del resumen: titulo con color y filas etiqueta / valor
	$card = function ($title, $color, array $items, $totalLabel = null, $totalValue = null) use ($money, $line) {
		$html = '<table cellpadding="3" border="0" style="border: 1px solid ' . $line . ';">'
			. '<tr bgcolor="' . $color . '"><td colspan="2" color="#ffffff"><b>' . $title . '</b></td></tr>';
		foreach ($items as [$label, $note, $value]) {
			$html .= '<tr><td width="70%">' . $label . ($note ? ' <span style="color: #888888; font-size: 6.5pt;">' . $note . '</span>' : '') . '</td>'
				. '<td width="30%" align="right">' . $money($value) . '</td></tr>';
		}
		if ($totalLabel) {
			$html .= '<tr bgcolor="#eef6ee"><td style="border-top: 1px solid ' . $color . ';"><b>' . $totalLabel . '</b></td>'
				. '<td align="right" style="border-top: 1px solid ' . $color . ';"><b>' . $money($totalValue) . '</b></td></tr>';
		}
		return $html . '</table>';
	};

	$countField = count(array_unique(array_column(array_filter($rows, fn($r) => $r['employee_type_paystub'] != 2), 'fk_id_employee')));
	$countAdmin = count(array_unique(array_column(array_filter($rows, fn($r) => $r['employee_type_paystub'] == 2), 'fk_id_employee')));
?>
<style>
	table { font-size: 7pt; }
</style>

<table cellpadding="2" border="0">
	<thead>
		<?php echo $headerRow('Employee Name', '% Vac.'); ?>
	</thead>
	<tbody>
	<?php
		$currentType = null;
		$i = 0;
		foreach ($rows as $row) {
			if ($row['employee_type_paystub'] != $currentType) {
				$currentType = $row['employee_type_paystub'];
				$i = 0;
				echo $sectionRow($currentType == 2 ? 'ADMIN (' . $countAdmin . ')' : 'FIELD (' . $countField . ')');
			}
			$name = esc($row['employee'])
				. ($row['paystub_type'] != PAYSTUB_REGULAR ? ' <span style="color: #1f6fb2;">(BNS)</span>' : '')
				. ($row['commit'] == 2 ? ' <span style="color: #c0392b;">(Draft)</span>' : '');
			$vacation = $row['paystub_type'] == PAYSTUB_BONUS ? '-' : ($row['employee_type_paystub'] == 1 ? '9.60%' : '4.00%');
	?>
		<tr<?php echo $i++ % 2 ? ' bgcolor="' . $zebra . '"' : ''; ?>>
			<td width="<?php echo $w1; ?>"><?php echo $name; ?></td>
			<td width="<?php echo $w2; ?>" align="right"><?php echo $vacation; ?></td>
			<?php echo $moneyCells($row); ?>
		</tr>
	<?php } ?>
		<?php echo $totalRow('TOTAL', '', $total); ?>
	</tbody>
</table>

<br><br>

<table cellpadding="0" border="0" nobr="true">
	<tr>
		<td width="30%">
			<?php echo $card('Summary', '#2e7d32', [
				['CPP', '(EE + ER, incl. CPP2)', $summary['cpp']],
				['EI', '(EE + ER)', $summary['ei']],
				['Income Tax', '', $summary['tax']],
			], 'Total Remittance', $summary['total']); ?>
		</td>
		<td width="3%"></td>
		<td width="38%">
			<?php echo $card('QuickBooks Comparison', '#1f6fb2', [
				['Employee Summary', '(EE CPP + EE EI + Tax + Canada Life)', $summary['employee']],
				['Employer Summary', '(ER CPP + ER EI + Canada Life)', $summary['employer']],
			]); ?>
		</td>
		<td width="3%"></td>
		<td width="26%">
			<table cellpadding="3" border="0" style="border: 1px solid <?php echo $line; ?>;">
				<tr bgcolor="<?php echo $navy; ?>"><td color="#ffffff"><b>Employees in this period</b></td></tr>
				<tr><td align="center" style="font-size: 20pt;" color="<?php echo $navy; ?>"><b><?php echo $total['employees']; ?></b></td></tr>
				<tr><td align="center" style="color: #777777;">Field: <?php echo $countField; ?> &nbsp;&nbsp;|&nbsp;&nbsp; Admin: <?php echo $countAdmin; ?></td></tr>
			</table>
		</td>
	</tr>
</table>

<br><br>

<table cellpadding="2" border="0" nobr="true">
	<?php echo $headerRow('', 'Emp.'); ?>
	<?php echo $sectionRow('GROSS PAYROLL <span style="color: #777777; font-weight: normal;">- this period</span>'); ?>
	<?php echo $costRows($totalDirect, $totalAdmin, $total); ?>
	<?php echo $sectionRow('WCB - PERIOD ACCUMULATIVE SUMMARY <span style="color: #777777; font-weight: normal;">- ' . $day($wcb['dateStart']) . ' to ' . $day($wcb['dateFinish']) . '</span>'); ?>
	<?php echo $costRows($wcb['direct'], $wcb['admin'], $wcb['total']); ?>
</table>

<br>
<span style="font-size: 6pt; color: #888888;">Remittance = EE CPP + EE CPP2 + ER CPP + ER CPP2 + EE EI + ER EI + TAX. Subcontractors are not included.</span>

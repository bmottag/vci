<?php
	/**
	 * Paystub ③ Result: resumen del paystub guardado (Total Pay, Taxes, Deductions, Net Pay) y Remittance
	 * Requiere: $infoPaystub (guardado), $m, $ytdVal
	 */
?>
									<p class="text-muted small" style="margin-bottom:8px">
										<i class="fa fa-user"></i> Reviewed by <b><?php echo esc($infoPaystub[0]['name']); ?></b> · <?php echo $infoPaystub[0]['paystub_date_issue']; ?>
									</p>

									<table class="table table-condensed result-summary">
										<thead>
											<tr>
												<th></th>
												<th class="text-right">Current</th>
												<th class="text-right">YTD</th>
											</tr>
										</thead>
										<tbody>
											<tr>
												<td>Total Pay</td>
												<td class="text-right"><?php echo $m($infoPaystub[0]['gross_salary']); ?></td>
												<td class="text-right text-muted"><?php echo $m($ytdVal('total_year_gross_salary')); ?></td>
											</tr>
											<tr>
												<td>Taxes</td>
												<td class="text-right">− <?php echo $m($infoPaystub[0]['ee_total_taxes']); ?></td>
												<td class="text-right text-muted"><?php echo $m($ytdVal('total_year_ee_total_taxes')); ?></td>
											</tr>
											<tr>
												<td>Deductions</td>
												<td class="text-right">− <?php echo $m($infoPaystub[0]['gwl_deductions']); ?></td>
												<td class="text-right text-muted"><?php echo $m($ytdVal('total_year_gwl_deductions')); ?></td>
											</tr>
											<tr class="net-pay">
												<td>Net Pay</td>
												<td class="text-right"><?php echo $m($infoPaystub[0]['net_pay']); ?></td>
												<td></td>
											</tr>
										</tbody>
									</table>

									<div class="remittance-box">
										<div class="clearfix">
											<span class="pull-left"><b>Remittance</b></span>
											<span class="pull-right"><b><?php echo $m($infoPaystub[0]['remittance']); ?></b></span>
										</div>
										<div class="calc-formula">
											EE CPP + ER CPP + EE CPP2 + ER CPP2 + EE EI + ER EI + TAX<br>
											<?php echo implode(' + ', array_map(fn($k) => number_format((float)$infoPaystub[0][$k], 2), ['ee_cpp', 'er_cpp', 'ee_cpp2', 'er_cpp2', 'ee_ei', 'er_ei', 'tax'])); ?>
										</div>
									</div>

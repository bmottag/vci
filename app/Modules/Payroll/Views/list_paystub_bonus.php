<?php include __DIR__ . '/paystub_styles.php'; ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<?php
	/**
	 * Paystub de bonificacion: Bonus (Gross Salary sin horas) o Bank Time Bonus (horas del bank time)
	 * ① Gross Salary, ② Taxes & Deductions y ③ Result (② y ③ compartidos con list_payroll)
	 */
	$isBankBonus  = $paystubType == PAYSTUB_BANK_TIME_BONUS;
	$typeLabels   = [PAYSTUB_BONUS => 'Bonus', PAYSTUB_BANK_TIME_BONUS => 'Bank Time Bonus'];
	$title        = $typeLabels[$paystubType];
	$idUser       = $infoUser['id_user'];
	$employeeName = $infoUser['first_name'] . ' ' . $infoUser['last_name'];
	$idPeriod     = $infoPeriod[0]['id_period'];
	$pageUrl      = base_url('payroll/bonusPaystub/' . $paystubType . '/' . $idPeriod . '/' . $idUser);

	//el bono guardado conserva su rate y tipo; uno nuevo usa los actuales del empleado
	$employeeHourRate = $infoPaystub ? (float)$infoPaystub[0]['employee_rate_paystub'] : (float)$infoUser['employee_rate'];
	$employeeType     = $infoPaystub ? $infoPaystub[0]['employee_type_paystub'] : $infoUser['employee_type'];
	$vacationRate     = \App\Libraries\BankTimeCalculator::vacationRate($infoUser['employee_type']);

	$paystubCommitted = $infoPaystub && $infoPaystub[0]['commit'] == 1;
	$bonusGross       = $infoPaystub ? (float)$infoPaystub[0]['gross_salary'] : '';
	//bank time: saldo actual; si el bono ya se genero, el saldo con el que se genero
	$bankBalance      = $paystubCommitted ? (float)$infoPaystub[0]['actual_bank_time_balance'] : (float)$bankTimeBalance;
	$bankCalc         = $isBankBonus && $bonusGross !== ''
		? \App\Libraries\BankTimeCalculator::bonus($bonusGross, (float)$infoUser['employee_rate'], $vacationRate, $bankBalance)
		: null;

	//② taxes: sin Gross Salary guardado los valores se calculan (AJAX) al ingresarlo
	$grossForTaxes = $bonusGross === '' ? 0 : $bonusGross;
	[$keepCpp, $keepEi, $keepTables] = [$cppSettings, $eiSettings, $taxTablesReady];
	if (!$infoPaystub) {
		[$cppSettings, $eiSettings, $taxTablesReady] = [null, null, false];
	}
	include __DIR__ . '/paystub_taxes_calc.php';
	[$cppSettings, $eiSettings, $taxTablesReady] = [$keepCpp, $keepEi, $keepTables];

	//③ result
	$m      = fn($n) => '$ ' . number_format((float)$n, 2);
	$ytd    = $infoTotalYear ? $infoTotalYear[0] : [];
	$ytdVal = fn($key) => (float)($ytd[$key] ?? 0);
?>

<div id="page-wrapper">
	<br>

	<?php if (session()->getFlashdata('retornoExito')): ?>
		<div class="alert alert-success">
			<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>
			<?= session()->getFlashdata('retornoExito') ?>
		</div>
	<?php endif; ?>

	<?php if (session()->getFlashdata('retornoError')): ?>
		<div class="alert alert-danger">
			<span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span>
			<?= session()->getFlashdata('retornoError') ?>
		</div>
	<?php endif; ?>

	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-violeta">
				<div class="panel-heading">
					<a class="btn btn-violeta btn-xs" href="<?php echo base_url('payroll/payrollSearchForm'); ?>"><span class="glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a>
					<i class="fa fa-gift fa-fw"></i> <b><?php echo strtoupper($title); ?></b>
					<br><b>Period Beginning: </b> <?php echo date('F j, Y', strtotime($infoPeriod[0]['date_start'])); ?>
					<br><b>Period Ending: </b> <?php echo date('F j, Y', strtotime($infoPeriod[0]['date_finish'])); ?>
				</div>

				<div class="panel-body">
					<div class="alert alert-default">
						<h2><i class="fa fa-user"></i> <b>Employee: </b> <?php echo esc($employeeName); ?>
							<br><small><b>Hour rate: </b>$ <?php echo $employeeHourRate; ?></small>
							<br><small><b>Type: </b><?php echo $employeeType == 1 ? 'Field' : 'Admin'; ?></small>
							<?php if ($isBankBonus) { ?>
								<br><small><b>Bank Time balance: </b><?php echo number_format((float)$bankTimeBalance, 3); ?> h
									<a class="btn btn-info btn-xs" href="<?php echo base_url('payroll/bankTimeHistory/' . $idUser); ?>" target="_blank" rel="noopener">
										<i class="fa fa-university"></i> Bank Time history
									</a>
								</small>
							<?php } ?>
						</h2>
					</div>

					<!-- Bonos del empleado en el periodo -->
					<div class="panel panel-default">
						<div class="panel-heading">
							<i class="fa fa-list"></i> <b>Bonuses in this period</b>
						</div>
						<div class="panel-body">
						<?php if (!$bonuses) { ?>
							<p class="text-muted" style="margin:0">The employee has no bonuses in this period.</p>
						<?php } else { ?>
							<table class="table table-condensed table-hover" style="margin:0">
								<thead>
									<tr>
										<th>Type</th>
										<th class="text-right">Hours from Bank Time</th>
										<th class="text-right">Gross Salary</th>
										<th class="text-right">Net Pay</th>
										<th class="text-center">Status</th>
										<th class="text-center">Date</th>
										<th class="text-center">Actions</th>
									</tr>
								</thead>
								<tbody>
								<?php foreach ($bonuses as $bonus) {
									$isOpen  = $infoPaystub && $infoPaystub[0]['id_paystub'] == $bonus['id_paystub'];
									$openUrl = base_url('payroll/bonusPaystub/' . $bonus['paystub_type'] . '/' . $idPeriod . '/' . $idUser);
								?>
									<tr class="<?php echo $isOpen ? 'info' : ''; ?>">
										<td><?php echo $typeLabels[$bonus['paystub_type']] ?? ''; ?></td>
										<td class="text-right"><?php echo $bonus['paystub_type'] == PAYSTUB_BANK_TIME_BONUS ? number_format((float)$bonus['total_regular_hours'], 2) : '-'; ?></td>
										<td class="text-right"><?php echo $m($bonus['gross_salary']); ?></td>
										<td class="text-right"><?php echo $m($bonus['net_pay']); ?></td>
										<td class="text-center">
											<?php if ($bonus['commit'] == 1) { ?>
												<span class="label label-success">Generated</span>
											<?php } else { ?>
												<span class="label label-default">Draft</span>
											<?php } ?>
										</td>
										<td class="text-center"><?php echo $bonus['paystub_date_issue']; ?></td>
										<td class="text-center">
											<a class="btn btn-default btn-xs" href="<?php echo $openUrl; ?>"><i class="fa fa-folder-open-o"></i> Open</a>
											<?php if ($bonus['commit'] == 1) { ?>
												<a class="btn btn-default btn-xs" href="<?php echo base_url('payroll/generaPaystubPDF/' . $bonus['id_paystub']); ?>" target="_blank"><i class="fa fa-cloud-download"></i> PDF</a>
											<?php } else { ?>
												<button type="button" class="btn btn-danger btn-xs btn-delete-bonus" data-id="<?php echo $bonus['id_paystub']; ?>"><i class="fa fa-trash-o"></i> Delete</button>
											<?php } ?>
										</td>
									</tr>
								<?php } ?>
								</tbody>
							</table>
						<?php } ?>
						</div>
					</div>

					<div class="row">
						<!-- ① Gross Salary del bono; el campo pertenece al form paystub_<idUser> -->
						<div class="col-lg-12">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">1</span> Gross Salary
									<?php if ($infoPaystub) { ?>
										<small class="text-muted">· <?php echo $title; ?> #<?php echo $infoPaystub[0]['id_paystub']; ?></small>
									<?php } else { ?>
										<small class="text-muted">· New <?php echo $title; ?></small>
									<?php } ?>
								</div>
								<div class="panel-body">
									<div class="row">
										<div class="col-lg-4">
											<label for="bonus_gross_salary_<?php echo $idUser; ?>">Gross Salary of the bonus: *</label>
											<div class="input-group" style="max-width:250px">
												<span class="input-group-addon">$</span>
												<input type="number" step="any" min="0.01" name="bonus_gross_salary" id="bonus_gross_salary_<?php echo $idUser; ?>" form="paystub_<?php echo $idUser; ?>" class="form-control" placeholder="Gross Salary" value="<?php echo $bonusGross !== '' ? number_format($bonusGross, 2, '.', '') : ''; ?>" required <?php echo $paystubCommitted ? 'disabled' : ''; ?>>
											</div>
											<?php if ($isBankBonus) { ?>
												<p class="text-muted" style="margin-top:10px"><small>The hours taken from the Bank Time are calculated from this value: Gross = hours x rate + <?php echo $vacationRate * 100; ?>% vacation.</small></p>
											<?php } else { ?>
												<p class="text-muted" style="margin-top:10px"><small>The bonus has no hours. The CPP, CPP2, EI and taxes are calculated with this value.</small></p>
											<?php } ?>
										</div>

										<?php if ($isBankBonus) { ?>
										<div class="col-lg-8">
											<table width="100%" class="table table-condensed" id="bank_bonus_calc" data-rate="<?php echo (float)$infoUser['employee_rate']; ?>" data-vacation="<?php echo $vacationRate; ?>" data-balance="<?php echo $bankBalance; ?>">
												<thead>
													<tr>
														<th></th>
														<th class="text-center">Hours</th>
														<th class="text-center">Rate</th>
														<th class="text-right">Cost</th>
													</tr>
												</thead>
												<tbody>
													<tr>
														<td>Cost Regular Hours <small class="text-muted">(from Bank Time)</small></td>
														<td class="text-center bank-hours"><?php echo $bankCalc ? number_format($bankCalc['hours'], 3) : '—'; ?></td>
														<td class="text-center">$ <?php echo (float)$infoUser['employee_rate']; ?></td>
														<td class="text-right bank-regular"><?php echo $bankCalc ? $m($bankCalc['cost_regular']) : '—'; ?></td>
													</tr>
													<tr>
														<td>Cost Vacation Reg. Salary</td>
														<td></td>
														<td class="text-center"><?php echo $vacationRate * 100; ?>%</td>
														<td class="text-right bank-vacation"><?php echo $bankCalc ? $m($bankCalc['cost_vacation']) : '—'; ?></td>
													</tr>
													<tr style="border-top:2px solid #337ab7">
														<td colspan="3"><strong>Gross Salary</strong></td>
														<td class="text-right"><strong style="font-size:16px" class="bank-gross"><?php echo $bankCalc ? $m($bonusGross) : '—'; ?></strong></td>
													</tr>
													<tr style="background:#fdf7f7;color:#a94442">
														<td><i class="fa fa-university"></i> <b>BANK TIME</b></td>
														<td class="text-center"><small>Actual balance</small><br><b><?php echo number_format($bankBalance, 3); ?></b></td>
														<td class="text-center"><small>Subtract</small><br><b class="bank-subtract"><?php echo $bankCalc ? '-' . number_format($bankCalc['hours'], 3) : '—'; ?></b></td>
														<td class="text-right"><small>New balance</small><br><b class="bank-new"><?php echo $bankCalc ? number_format($bankCalc['new_balance'], 3) : '—'; ?></b></td>
													</tr>
												</tbody>
											</table>
											<div class="alert alert-danger bank-error" style="<?php echo $bankCalc && $bankCalc['error'] && !$paystubCommitted ? '' : 'display:none'; ?>"><small><?php echo esc($bankCalc['error'] ?? ''); ?></small></div>
										</div>
										<?php } ?>
									</div>
								</div>
							</div>
						</div>

						<!-- ② Taxes y deducciones (el servidor recalcula todo al guardar) -->
						<div class="paystub-eq">
						<div class="col-lg-7">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">2</span> Taxes &amp; Deductions
								</div>
								<div class="panel-body">

									<form name="paystub_<?php echo $idUser ?>" id="paystub_<?php echo $idUser; ?>" method="post" action="<?php echo base_url('payroll/save_bonus_paystub'); ?>">
										<input type="hidden" name="hddIdPaytsub" value="<?php echo $infoPaystub ? $infoPaystub[0]['id_paystub'] : ''; ?>" />
										<input type="hidden" name="hddIdPeriod" value="<?php echo $idPeriod; ?>" />
										<input type="hidden" name="hddYear" value="<?php echo $infoPeriod[0]['year_period']; ?>" />
										<input type="hidden" name="hddIdUser" value="<?php echo $idUser; ?>" />
										<input type="hidden" name="paystubType" value="<?php echo $paystubType; ?>" />

										<table class="table deductions-table">
											<thead>
												<tr>
													<th></th>
													<th class="text-right">Employee</th>
													<th class="text-right">Employer</th>
												</tr>
											</thead>
											<tbody>
												<?php include __DIR__ . '/paystub_taxes_rows.php'; ?>
											</tbody>
										</table>

									<?php
										$deshabilitar = $paystubCommitted ? 'disabled' : '';
										//el periodo debe estar aprobado para guardar paystubs
										if ($infoPeriod[0]['approved'] != 1) {
											$deshabilitar = 'disabled';
											echo '<div class="alert alert-warning"><small>The period is pending approval.</small></div>';
										}
										if (!$cppSettings) {
											$deshabilitar = 'disabled';
											echo '<div class="alert alert-warning"><small>There is no CPP configuration for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
										if (!$eiSettings) {
											$deshabilitar = 'disabled';
											echo '<div class="alert alert-warning"><small>There is no EI configuration for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
										if (!$taxTablesReady) {
											$deshabilitar = 'disabled';
											echo '<div class="alert alert-warning"><small>There are no Federal and Provincial tax tables for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
										if ($isBankBonus && $infoUser['bank_time'] != 1 && !$paystubCommitted) {
											$deshabilitar = 'disabled';
											echo '<div class="alert alert-warning"><small>The employee is not using Bank Time.</small></div>';
										}
									?>
										<div class="alert alert-danger tax-error" data-error="<?php echo esc($taxCalc['error'] ?? ''); ?>" style="<?php echo $taxCalc['error'] && !$taxesManual ? '' : 'display:none'; ?>"><small><?php echo esc($taxCalc['error'] ?? ''); ?></small></div>
										<div class="form-group" style="margin:0">
											<button type="submit" name="btnSubmit" class="btn btn-sm btn-primary" value="apply" <?php echo $deshabilitar; ?>>
												Apply <span class="glyphicon glyphicon-floppy-disk" aria-hidden="true"></span>
											</button>
											<?php if ($infoPaystub) { ?>
												<button type="submit" name="btnGenerate" class="btn btn-sm btn-success btn-generate-bonus" value="generate" <?php echo $deshabilitar; ?>>
													Generate Paystub <span class="fa fa-check-square-o" aria-hidden="true"></span>
												</button>
											<?php } ?>
											<?php if ($paystubCommitted) { ?>
												<a class="btn btn-sm btn-default" href="<?php echo base_url('payroll/generaPaystubPDF/' . $infoPaystub[0]['id_paystub']); ?>" title="Download Paystub" target="_blank">
													<span class="fa fa-cloud-download" aria-hidden="true"></span> PDF
												</a>
											<?php } ?>
										</div>
									</form>
								</div>
							</div>
						</div>

						<!-- ③ Resultado del bono guardado -->
						<div class="col-lg-5">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">3</span> Result
									<?php if ($infoPaystub) { ?>
										<span class="pull-right">
											<?php if ($paystubCommitted) { ?>
												<span class="label label-success">Generated</span>
											<?php } else { ?>
												<span class="label label-default">Draft - not generated</span>
											<?php } ?>
										</span>
									<?php } ?>
								</div>
								<div class="panel-body">
								<?php if ($infoPaystub) { ?>
									<?php include __DIR__ . '/paystub_result_summary.php'; ?>
								<?php } else { ?>
									<div class="text-center text-muted" style="padding:15px 10px">
										<i class="fa fa-file-text-o fa-2x"></i>
										<p style="margin-top:8px">Nothing saved yet.<br><small>Enter the Gross Salary, TAX and GWL Deductions, and click <b>Apply</b> to see the result.</small></p>
									</div>
								<?php } ?>
								</div>
							</div>
						</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
// Gross Salary del bono para calcular los taxes
function paystubGross(idUser) {
	return $('#bonus_gross_salary_' + idUser).val();
}

// Bank Time Bonus: horas = (Gross / (1 + % vacaciones)) / rate, con el saldo actual del banco (el servidor lo vuelve a calcular)
function updateBankBonus(gross) {
	var table = $('#bank_bonus_calc');
	if (!table.length) {
		return;
	}
	var rate = parseFloat(table.data('rate'));
	var vacation = parseFloat(table.data('vacation'));
	var balance = parseFloat(table.data('balance'));
	var money = function (n) { return '$ ' + n.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','); };
	var value = parseFloat(gross);

	if (isNaN(value) || value <= 0 || !(rate > 0)) {
		table.find('.bank-hours, .bank-regular, .bank-vacation, .bank-gross, .bank-subtract, .bank-new').text('—');
		$('.bank-error').hide();
		return;
	}
	var regular = Math.round(value / (1 + vacation) * 100) / 100;
	var hours = Math.round(regular / rate * 1000) / 1000;
	table.find('.bank-hours').text(hours.toFixed(3));
	table.find('.bank-regular').text(money(regular));
	table.find('.bank-vacation').text(money(Math.round((value - regular) * 100) / 100));
	table.find('.bank-gross').text(money(value));
	table.find('.bank-subtract').text('-' + hours.toFixed(3));
	table.find('.bank-new').text((balance - hours).toFixed(3));
	$('.bank-error')
		.toggle(hours > balance)
		.find('small').text('The bonus needs ' + hours.toFixed(3) + ' h and the bank time balance is ' + balance.toFixed(3) + ' h.');
}

var bonusTimer = null;
$(document).on('input', '[id^=bonus_gross_salary_]', function () {
	var idUser = this.id.replace('bonus_gross_salary_', '');
	var gross = $(this).val();
	updateBankBonus(gross);
	clearTimeout(bonusTimer);
	bonusTimer = setTimeout(function () { recalculateCpp(idUser); }, 400);
});

// Generate: confirmacion, el bono generado ya no se puede cambiar
$(document).on('click', '.btn-generate-bonus', function (e) {
	var button = this;
	if ($(button).data('confirmed')) {
		return;
	}
	e.preventDefault();
	Swal.fire({
		title: 'Generate the bonus?',
		text: <?php echo json_encode($isBankBonus ? 'The paystub is generated and the hours are subtracted from the Bank Time. It cannot be changed afterwards.' : 'The paystub is generated and cannot be changed afterwards.'); ?>,
		icon: 'question',
		showCancelButton: true,
		confirmButtonText: 'Generate'
	}).then(function (result) {
		if (result.isConfirmed) {
			$(button).data('confirmed', true).trigger('click');
		}
	});
});

// Borrar un bono en borrador
$(document).on('click', '.btn-delete-bonus', function () {
	var idPaystub = $(this).data('id');
	Swal.fire({
		title: 'Delete the bonus draft?',
		icon: 'warning',
		showCancelButton: true,
		confirmButtonColor: '#d33',
		confirmButtonText: 'Delete'
	}).then(function (result) {
		if (!result.isConfirmed) {
			return;
		}
		$.ajax({
			type: 'POST',
			url: base_url + 'payroll/delete_bonus_paystub',
			data: {'idPaystub': idPaystub},
			dataType: 'json',
			cache: false,
			success: function (resp) {
				if (resp.status === 'success') {
					window.location.href = <?php echo json_encode($pageUrl); ?>;
				} else {
					Swal.fire({icon: 'error', title: 'Error', text: resp.message});
				}
			}
		});
	});
});
</script>
<?php include __DIR__ . '/paystub_taxes_js.php'; ?>

<?php
	$money = fn($n) => '$' . number_format((float)$n, 2);
	$hours = fn($n) => number_format((float)$n, 2);

	$totals = ['gross' => 0.0, 'deductions' => 0.0, 'net' => 0.0];
	foreach ($paystubs as $p) {
		$totals['gross']      += (float)$p['gross_salary'];
		$totals['deductions'] += (float)$p['gross_salary'] - (float)$p['net_pay'];
		$totals['net']        += (float)$p['net_pay'];
	}
?>

<div id="page-wrapper">
	<br>
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-primary">
				<div class="panel-heading">
					<a class="btn btn-primary btn-xs" href="<?php echo base_url(session()->get('dashboardURL')); ?>">
						<span class="glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go to Dashboard
					</a>
					<i class="fa fa-money fa-fw"></i> <b>MY PAYSTUBS - <?php echo esc(strtoupper(trim($user['first_name'] . ' ' . $user['last_name']))); ?></b>
				</div>
				<div class="panel-body">

					<?php if (session()->getFlashdata('retornoError')): ?>
						<div class="alert alert-danger">
							<span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span>
							<?= session()->getFlashdata('retornoError') ?>
						</div>
					<?php endif; ?>

					<div class="row">
						<?php if ($bankTime) { ?>
							<div class="col-md-4">
								<div class="panel panel-info">
									<div class="panel-body text-center">
										<div class="text-muted text-uppercase"><small><i class="fa fa-university"></i> Bank time balance</small></div>
										<div style="font-size:36px;font-weight:bold;line-height:1.2" class="text-primary">
											<?php echo number_format($balance, 3); ?> <small>h</small>
										</div>
										<a class="btn btn-info btn-sm" href="<?php echo base_url('payroll/myBankTime'); ?>">
											<i class="fa fa-list"></i> View bank time records
										</a>
									</div>
								</div>
							</div>
						<?php } ?>

						<?php if ($user['employee_subcontractor'] != 1) { ?>
							<div class="col-md-<?php echo $bankTime ? 8 : 12; ?>">
								<div class="panel panel-default">
									<div class="panel-heading"><i class="fa fa-file-text-o"></i> <b>T4 Slips</b></div>
									<div class="panel-body">
										<?php if ($t4Years) { ?>
											<?php foreach ($t4Years as $t4) { ?>
												<a class="btn btn-default" href="<?php echo base_url('payroll/myT4PDF/' . (int)$t4['year']); ?>">
													<i class="fa fa-cloud-download"></i> T4 <?php echo (int)$t4['year']; ?>
												</a>
											<?php } ?>
										<?php } else { ?>
											<span class="text-muted">There are no T4 slips available yet.</span>
										<?php } ?>
										<p class="text-muted" style="margin:10px 0 0"><small>
											<i class="fa fa-info-circle"></i> The T4 of a year is available once the year has ended.
										</small></p>
									</div>
								</div>
							</div>
						<?php } ?>
					</div>

					<form method="get" class="form-inline" style="margin-bottom:15px">
						<label for="year">Year:</label>
						<select name="year" id="year" class="form-control" onchange="this.form.submit()">
							<?php foreach ($years as $y) { ?>
								<option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>><?php echo $y; ?></option>
							<?php } ?>
						</select>
					</form>

					<?php if (!$paystubs) { ?>
						<div class="alert alert-default text-center text-muted">There are no paystubs for <?php echo $year; ?>.</div>
					<?php } else { ?>
						<div class="table-responsive">
						<table width="100%" class="table table-striped table-bordered table-hover">
							<thead>
								<tr>
									<th class="text-center">Period</th>
									<th class="text-center">Type</th>
									<th class="text-right">Worked hours</th>
									<th class="text-right">Regular hours</th>
									<th class="text-right">Overtime hours</th>
									<th class="text-right">Gross pay</th>
									<th class="text-right">Deductions</th>
									<th class="text-right">Net pay</th>
									<th class="text-center">Paystub</th>
								</tr>
							</thead>
							<tbody>
							<?php foreach ($paystubs as $p) { ?>
								<tr>
									<td class="text-center"><small><?php echo date('M j', strtotime($p['date_start'])) . ' - ' . date('M j, Y', strtotime($p['date_finish'])); ?></small></td>
									<td class="text-center">
										<?php if ($p['paystub_type'] == PAYSTUB_BANK_TIME_BONUS) { ?>
											<span class="label label-info">Bank Time Bonus</span>
										<?php } elseif ($p['paystub_type'] == PAYSTUB_BONUS) { ?>
											<span class="label label-info">Bonus</span>
										<?php } else { ?>
											<span class="label label-default">Regular</span>
										<?php } ?>
									</td>
									<td class="text-right"><?php echo $hours($p['total_worked_hours']); ?></td>
									<td class="text-right"><?php echo $hours($p['total_regular_hours']); ?></td>
									<td class="text-right"><?php echo $hours($p['total_overtime_hours']); ?></td>
									<td class="text-right"><?php echo $money($p['gross_salary']); ?></td>
									<td class="text-right text-danger"><?php echo $money((float)$p['gross_salary'] - (float)$p['net_pay']); ?></td>
									<td class="text-right"><b><?php echo $money($p['net_pay']); ?></b></td>
									<td class="text-center">
										<a class="btn btn-default btn-xs" href="<?php echo base_url('payroll/generaPaystubPDF/' . (int)$p['id_paystub']); ?>" target="_blank">
											<i class="fa fa-file-pdf-o"></i> PDF
										</a>
									</td>
								</tr>
							<?php } ?>
							</tbody>
							<tfoot>
								<tr>
									<th colspan="5" class="text-right">Total <?php echo $year; ?></th>
									<th class="text-right"><?php echo $money($totals['gross']); ?></th>
									<th class="text-right text-danger"><?php echo $money($totals['deductions']); ?></th>
									<th class="text-right"><?php echo $money($totals['net']); ?></th>
									<th></th>
								</tr>
							</tfoot>
						</table>
						</div>
					<?php } ?>
				</div>
			</div>
		</div>
	</div>
</div>

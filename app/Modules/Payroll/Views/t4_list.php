<?php
	use App\Libraries\T4Calculator;

	$money  = fn($v) => $v === null ? '' : number_format((float)$v, 2);
	$params = fn(array $extra = []) => http_build_query(['year' => $year] + ($box85 ? ['box85' => 1] : []) + $extra);
?>
<script>
$(function(){
	function go() {
		var params = {'year': $("#yearSelect").val()};
		if ($("#box85").is(":checked")) {
			params.box85 = 1;
		}
		window.location.href = base_url + 'payroll/t4?' + $.param(params);
	}
	$("#yearSelect, #box85").change(go);

	$(".btn-t4-employee").click(function () {
		$.ajax ({
			type: 'POST',
			url: base_url + 'payroll/cargarModalT4Employee',
			data: {'idUser': $(this).data('user')},
			cache: false,
			success: function (data) {
				$('#tablaDatos').html(data);
			}
		});
	});
});
</script>

<style>
	.t4-table th, .t4-table td { font-size: 12px; white-space: nowrap; padding: 4px 6px !important; vertical-align: middle !important; }
	.t4-table tfoot th { border-top: 2px solid #333; }
	.t4-table .t4-warnings { white-space: normal; min-width: 220px; }
</style>

<div id="page-wrapper">
	<br>
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-primary">
				<div class="panel-heading">
					<i class="fa fa-file-text-o fa-fw"></i> <b>T4 SLIPS - <?php echo $year; ?></b>
				</div>
				<div class="panel-body">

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
						<div class="col-sm-2">
							<label for="yearSelect">Year:</label>
							<select id="yearSelect" class="form-control">
								<?php for ($y = (int)date('Y'); $y >= 2022; $y--) { ?>
									<option value="<?php echo $y; ?>" <?php echo $y == $year ? 'selected' : ''; ?>><?php echo $y; ?></option>
								<?php } ?>
							</select>
						</div>
						<div class="col-sm-5">
							<br>
							<div class="checkbox">
								<label>
									<input type="checkbox" id="box85" <?php echo $box85 ? 'checked' : ''; ?>>
									Report Canada Life deductions in <b>box 85</b> (employee-paid premiums for private health services plans)
								</label>
							</div>
						</div>
						<div class="col-sm-5 text-right">
							<br>
							<?php if ($rows) { ?>
								<a class="btn btn-danger" href="<?php echo base_url('payroll/t4PDF?' . $params()); ?>">
									<i class="fa fa-file-pdf-o"></i> Download all T4 (PDF)
								</a>
								<a class="btn btn-success" href="<?php echo base_url('payroll/t4XLS?' . $params()); ?>">
									<i class="fa fa-file-excel-o"></i> Download XLS
								</a>
							<?php } ?>
						</div>
					</div>

					<div class="alert alert-info" style="margin-top: 15px;">
						<strong>T4</strong> = totals of the <b>generated</b> paystubs of the <?php echo $year; ?> periods (drafts are not included). Subcontractors do not get a T4.
						<br><small>
							Box 24 = gross up to the EI maximum insurable earnings, box 26 = gross up to the CPP YAMPE (empty when the employee is exempt).
							Box 45 (dental benefits) and box 28 (exemptions) are set per employee with <b>T4 Data</b>.
							Box 85 only applies if Canada Life is a <b>private health services plan</b> (health/dental); premiums for life or disability insurance do not go in box 85.
						</small>
					</div>

					<?php if ($employer['businessNumber'] === '') { ?>
						<div class="alert alert-warning">
							<strong>Box 54:</strong> the employer's account number (BN + RP, e.g. 123456789RP0001) is not configured.
							Add <code>t4.businessNumber</code> to the <code>.env</code> file.
						</div>
					<?php } ?>
					<?php if (!$hasCpp || !$hasEi) { ?>
						<div class="alert alert-warning">
							There is no <?php echo !$hasCpp ? '<a href="' . base_url('payroll/cppSettings') . '">CPP</a>' : ''; ?>
							<?php echo !$hasCpp && !$hasEi ? 'and' : ''; ?>
							<?php echo !$hasEi ? '<a href="' . base_url('payroll/eiSettings') . '">EI</a>' : ''; ?>
							configuration for <?php echo $year; ?>: boxes 24 and 26 cannot be calculated.
						</div>
					<?php } ?>

					<?php if (!$rows) { ?>
						<div class="alert alert-warning">No paystubs were found for <?php echo $year; ?>.</div>
					<?php } else { ?>

						<?php if ($warnings > 0) { ?>
							<div class="alert alert-danger">
								<span class="glyphicon glyphicon-exclamation-sign"></span>
								<b><?php echo $warnings; ?></b> employee(s) have something to review before handing out the T4.
							</div>
						<?php } ?>

						<div class="table-responsive">
							<table class="table table-bordered table-hover t4-table">
								<thead>
									<tr class="active">
										<th>Employee</th>
										<th>SIN (12)</th>
										<th class="text-right">Income (14)</th>
										<th class="text-right">CPP (16)</th>
										<th class="text-right">CPP2 (16A)</th>
										<th class="text-right">EI (18)</th>
										<th class="text-right">Tax (22)</th>
										<th class="text-right">EI earn. (24)</th>
										<th class="text-right">CPP earn. (26)</th>
										<th class="text-center">Exempt (28)</th>
										<th class="text-center">Dental (45)</th>
										<?php if ($box85) { ?><th class="text-right">Box 85</th><?php } ?>
										<th class="text-center">Paystubs</th>
										<th>Review</th>
										<th class="text-center">Actions</th>
									</tr>
								</thead>
								<tbody>
								<?php foreach ($rows as $row) {
									$b = $row['t4']['boxes'];
									$exempt = array_keys(array_filter(['CPP' => $b['28']['cpp'], 'EI' => $b['28']['ei']]));
								?>
									<tr class="<?php echo $row['t4']['warnings'] ? 'warning' : ''; ?>">
										<td>
											<b><?php echo esc($row['last_name'] . ', ' . $row['first_name']); ?></b>
											<?php if ($row['state'] == 2) { ?><br><span class="label label-default">Inactive employee</span><?php } ?>
										</td>
										<td><?php echo esc($b['12']); ?></td>
										<td class="text-right"><b><?php echo $money($b['14']); ?></b></td>
										<td class="text-right"><?php echo $money($b['16']); ?></td>
										<td class="text-right"><?php echo $money($b['16A']); ?></td>
										<td class="text-right"><?php echo $money($b['18']); ?></td>
										<td class="text-right"><?php echo $money($b['22']); ?></td>
										<td class="text-right"><?php echo $money($b['24']); ?></td>
										<td class="text-right"><?php echo $money($b['26']); ?></td>
										<td class="text-center"><?php echo $exempt ? implode(', ', $exempt) : '<span class="text-muted">-</span>'; ?></td>
										<td class="text-center">
											<?php if ($b['45'] !== null) { ?>
												<span title="<?php echo esc(T4Calculator::DENTAL_CODES[$b['45']]); ?>"><?php echo $b['45']; ?></span>
											<?php } else { ?>
												<span class="label label-danger">Missing</span>
											<?php } ?>
										</td>
										<?php if ($box85) { ?><td class="text-right"><?php echo $money($row['t4']['other']['85'] ?? null); ?></td><?php } ?>
										<td class="text-center">
											<?php echo (int)$row['paystubs']; ?>
											<?php if ($row['drafts'] > 0) { ?><br><span class="label label-warning"><?php echo (int)$row['drafts']; ?> Draft</span><?php } ?>
										</td>
										<td class="t4-warnings">
											<?php if ($row['t4']['warnings']) { ?>
												<small class="text-danger"><?php echo implode('<br>', array_map('esc', $row['t4']['warnings'])); ?></small>
											<?php } else { ?>
												<span class="text-success"><i class="fa fa-check"></i> OK</span>
											<?php } ?>
										</td>
										<td class="text-center" style="white-space:nowrap">
											<button type="button" class="btn btn-primary btn-xs btn-t4-employee" data-toggle="modal" data-target="#modal" data-user="<?php echo $row['id_user']; ?>">
												<i class="fa fa-pencil"></i> T4 Data
											</button>
											<a class="btn btn-danger btn-xs" href="<?php echo base_url('payroll/t4PDF?' . $params(['employee' => $row['id_user']])); ?>">
												<i class="fa fa-file-pdf-o"></i> PDF
											</a>
										</td>
									</tr>
								<?php } ?>
								</tbody>
								<tfoot>
									<tr class="active">
										<th colspan="2">TOTAL <?php echo $year; ?> (<?php echo count($rows); ?> employees)</th>
										<th class="text-right"><?php echo $money($total['14']); ?></th>
										<th class="text-right"><?php echo $money($total['16']); ?></th>
										<th class="text-right"><?php echo $money($total['16A']); ?></th>
										<th class="text-right"><?php echo $money($total['18']); ?></th>
										<th class="text-right"><?php echo $money($total['22']); ?></th>
										<th class="text-right"><?php echo $money($total['24']); ?></th>
										<th class="text-right"><?php echo $money($total['26']); ?></th>
										<th colspan="2"></th>
										<?php if ($box85) { ?><th class="text-right"><?php echo $money($total['85']); ?></th><?php } ?>
										<th colspan="3"></th>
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

<!--INICIO Modal -->
<div class="modal fade text-center" id="modal" tabindex="-1" role="dialog" aria-labelledby="exampleModalLabel">
	<div class="modal-dialog" role="document">
		<div class="modal-content" id="tablaDatos">

		</div>
	</div>
</div>
<!--FIN Modal -->

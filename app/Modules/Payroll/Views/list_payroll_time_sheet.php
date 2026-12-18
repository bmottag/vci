<div id="page-wrapper">
	<br>

	<?php if (session()->getFlashdata('retornoExito')): ?>
		<div class="alert alert-success">
			<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>
			<?= session()->getFlashdata('retornoExito') ?>
		</div>
	<?php endif; ?>

	<?php
	// Todos los trabajadores (empleados y subcontratistas); al guardar vuelve a este reporte
	$contractType    = 0;
	$addTaskReturnTo = 'timesheet';
	// Etiqueta del periodo con el color del boton Go back (btn-warning)
	$badgeColor      = '#f0ad4e';
	$badgeSubColor   = '#fff3e0';
	include __DIR__ . '/add_task_button.php';
	?>

	<?php
	if (!$info) {
	?>
		<div class="row">
			<div class="col-lg-12">
				<div class="panel panel-warning">
					<div class="panel-heading">
						<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
							<div>
								<a class="btn btn-warning btn-xs" href=" <?php echo base_url() . 'payroll/payrollSearchTimeSheet'; ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a>
								<i class="fa fa-clock-o fa-fw"></i> <b>PAYROLL REPORT - DAILY TIME SHEET</b>
							</div>
							<?php include __DIR__ . '/period_badge.php'; ?>
						</div>
					</div>

					<div class="panel-body">
						<div class="alert alert-warning">
							No data was found matching your criteria.
						</div>
					</div>
				</div>
			</div>
		</div>
		<?php
	} else {

		// "HH:MM[:SS]" -> segundos (solo horas y minutos, como se muestra cada registro) y segundos -> "HH:MM"
		$hhmmToSeconds = function ($time): int {
			if (empty($time)) {
				return 0;
			}
			$parts = explode(':', (string)$time);
			return ((int)$parts[0] * 3600) + ((int)($parts[1] ?? 0) * 60);
		};
		$secondsToHhmm = fn(int $seconds): string => sprintf('%02d:%02d', intdiv($seconds, 3600), intdiv($seconds % 3600, 60));

		foreach ($info as $lista) :
			$employeeName = $lista['employee_name'];
			$infoPayrollUser = $lista['tasks'];
		?>
			<div class="row">
				<div class="col-lg-12">
					<div class="panel panel-warning">
						<div class="panel-heading">
							<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
								<div>
									<a class="btn btn-warning btn-xs" href=" <?php echo base_url() . 'payroll/payrollSearchTimeSheet'; ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a>
									<i class="fa fa-clock-o fa-fw"></i> <b>PAYROLL REPORT - DAILY TIME SHEET</b>
								</div>
								<?php include __DIR__ . '/period_badge.php'; ?>
							</div>
						</div>

						<div class="panel-body">
							<div class="alert alert-default">
								<h2><i class="fa fa-user"></i> <b>Employee: </b> <?php echo $employeeName; ?></h2>
							</div>
							<table width="100%" class="table table-hover" id="dataTables">
								<thead>
									<tr>
										<th class='text-left'><small>Date & Time</small></th>
										<th class='text-left'><small>Job</small></th>
										<th class='text-left'><small>Address</small></th>
										<th class='text-left'><small>Task Description</small></th>
										<th class='text-left'><small>Observation</small></th>
										<th class='text-right'><small>Working Hours <small>(HH:MM)</small></small></th>
										<th class='text-right'><small>Regular Hours <small>(HH:MM)</small><br><small class='text-muted'>up to 8 h per day</small></small></th>
										<th class='text-right'><small>Overtime Hours <small>(HH:MM)</small><br><small class='text-muted'>over 8 h per day</small></small></th>
									</tr>
								</thead>
								<tbody>
									<?php
									$periodTotals = ['working' => 0, 'regular' => 0, 'overtime' => 0];

									// Cada semana: sus registros y al terminar la linea con el subtotal de la semana
									foreach ($periodWeeks as $week) :
										$weekTotals = ['working' => 0, 'regular' => 0, 'overtime' => 0];

										foreach ($infoPayrollUser as $lista) :
											if ((int)$lista['fk_id_weak_period'] !== (int)$week['id_period_weak']) {
												continue;
											}
											echo "<tr>";
											echo "<td><small><strong>Start:</strong><br>" . date('M j, Y - G:i', strtotime($lista['start'])) . "<br><strong>Finish:</strong><br>" . date('M j, Y - G:i', strtotime($lista['finish'])) . "</small></td>";
											echo "<td><small><strong>Start:</strong><br>" . $lista['job_start'] . "<br><strong>Finish:</strong><br>" . $lista['job_finish'] . "</small></td>";
											echo "<td><small><strong>Start:</strong><br>" . $lista['address_start'] . "<br><strong>Finish:</strong><br>" . $lista['address_finish'] . "</small></td>";
											echo "<td class='text-left'><small>" . $lista['task_description'] . "</small></td>";
											echo "<td class='text-left'><small>" . $lista['observation'] . "</small></td>";
											echo "<td class='text-right'><small>" . substr($lista['working_hours_new'], 0, 5) . "</small></td>";
											echo "<td class='text-right'><small>" . substr($lista['regular_hours_new'], 0, 5) . "</small></td>";
											echo "<td class='text-right'><small>" . substr($lista['overtime_hours_new'], 0, 5) . "</small></td>";
											echo "</tr>";

											$weekTotals['working']  += $hhmmToSeconds($lista['working_hours_new']);
											$weekTotals['regular']  += $hhmmToSeconds($lista['regular_hours_new']);
											$weekTotals['overtime'] += $hhmmToSeconds($lista['overtime_hours_new']);
										endforeach;

										foreach ($periodTotals as $key => $value) {
											$periodTotals[$key] += $weekTotals[$key];
										}
									?>
										<!-- 8 celdas sin colspan: DataTables no acepta colspan en el tbody -->
										<tr class="active">
											<td></td><td></td><td></td><td></td>
											<td class="text-right" style="white-space: nowrap;">
												<small><strong>Week <?= (int)$week['weak_number']; ?></strong>
												(<?= date('M j', strtotime($week['date_weak_start'])); ?> &ndash; <?= date('M j', strtotime($week['date_weak_finish'])); ?>)</small>
											</td>
											<td class="text-right"><small><strong><?= $secondsToHhmm($weekTotals['working']); ?></strong></small></td>
											<td class="text-right"><small><strong><?= $secondsToHhmm($weekTotals['regular']); ?></strong></small></td>
											<td class="text-right"><small><strong><?= $secondsToHhmm($weekTotals['overtime']); ?></strong></small></td>
										</tr>
									<?php endforeach; ?>
								</tbody>
								<tfoot>
									<tr class="warning" style="border-top: 2px solid #f0ad4e;">
										<td class="text-right" colspan="5">
											<strong>Total Period<?= !empty($periodNumber) ? ' ' . (int)$periodNumber : ''; ?></strong>
											<small>(<?= date('M j', strtotime($infoPeriod[0]['date_start'])); ?> &ndash; <?= date('M j, Y', strtotime($infoPeriod[0]['date_finish'])); ?>)</small>
										</td>
										<td class="text-right"><strong><?= $secondsToHhmm($periodTotals['working']); ?></strong></td>
										<td class="text-right"><strong><?= $secondsToHhmm($periodTotals['regular']); ?></strong></td>
										<td class="text-right"><strong><?= $secondsToHhmm($periodTotals['overtime']); ?></strong></td>
									</tr>
								</tfoot>
							</table>
						</div>
					</div>
				</div>
			</div>
	<?php
		endforeach;
	}
	?>
</div>

<!--INICIO Modal Add Missing Hours-->
<div class="modal fade text-center" id="modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
	<div class="modal-dialog" role="document">
		<div class="modal-content" id="tablaDatos">

		</div>
	</div>
</div>
<!--FIN Modal-->

<!-- Tables -->
<script>
	$(document).ready(function() {
		$('#dataTables').DataTable({
			responsive: true,
			"ordering": false,
			paging: false,
			"searching": false
		});
	});
</script>
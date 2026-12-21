<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>

<script>
	$(function() {

		$(".btn-info").click(function() {
			var oID = $(this).attr("id");
			$.ajax({
				type: 'POST',
				url: base_url + 'payroll/cargarModalHours',
				data: {
					'idTask': oID
				},
				cache: false,
				success: function(data) {
					$('#tablaDatos').html(data);
				}
			});
		});

	});
</script>

<style>
	/* Each row carries its three running totals; the table class decides which one is shown */
	#dataTables .total-by { display: none; }
	#dataTables.order-date .total-date,
	#dataTables.order-employee .total-employee,
	#dataTables.order-job .total-job { display: inline; }
</style>

<div id="page-wrapper">

	<br>
	<div class="row">
		<div class="col-md-12">
			<div class="panel panel-primary">
				<div class="panel-heading">
					<h4 class="list-group-item-heading">
						<i class="fa fa-bar-chart-o fa-fw"></i> REPORT CENTER
					</h4>
				</div>
			</div>
		</div>
		<!-- /.col-lg-12 -->
	</div>

	<!-- /.row -->
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-default">
				<div class="panel-heading">
					<a class="btn btn-success btn-xs" href=" <?php echo base_url() . 'report/searchByDateRange/' . $modulo; ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a>
					<i class="fa fa-clock-o fa-fw"></i> PAYROLL REPORT
				</div>
				<!-- /.panel-heading -->
				<div class="panel-body">
					<div class="alert alert-info">
						<strong>From Date: </strong><?php echo $from; ?>
						<strong>To Date: </strong><?php echo $to; ?>
						<br><strong>Download to: </strong>
						<a href='<?php echo base_url('report/generaPayrollXLS/' . $employee . '/' . $from . '/' . $to); ?>'>Excel <img src='<?php echo base_url('images/xls.png'); ?>'></a>

						<a href='<?php echo base_url('report/generaPayrollPDF/' . $employee . '/' . $from . '/' . $to); ?>' target="_blank">PDF <img src='<?php echo base_url('images/pdf.png'); ?>'></a>

					</div>
					<?php
					if (!$info) {
					?>
						<div class="alert alert-danger">
							No data was found matching your criteria.
						</div>
					<?php
					} else {
					?>
						<div style="margin-bottom: 10px;">
							<strong>Order by: </strong>
							<div class="btn-group btn-group-xs" id="orderBy">
								<button type="button" class="btn btn-default active" data-order-by="date">Date</button>
								<?php if ($modulo === 'payrollByAdmin') { ?>
									<button type="button" class="btn btn-default" data-order-by="employee">Employee</button>
								<?php } ?>
								<button type="button" class="btn btn-default" data-order-by="job">Job</button>
							</div>
							<small class="text-muted" id="orderNote"></small>
						</div>
						<table width="100%" class="table table-striped table-bordered table-hover small order-date" id="dataTables">
							<thead>
								<tr>
									<th class='text-center'>Employee Name</th>
									<th class='text-center'>Date & Time</th>
									<th class='text-center'>Job</th>
									<th class='text-center'>Address</th>
									<th class='text-center'>Task Description</th>
									<th class='text-center'>Observation</th>
									<th class='text-center'>Working Hours <small>(HH:MM)</small></th>
									<th class='text-center'>Total Hours <small>(HH:MM)</small></th>
								</tr>
							</thead>
							<tbody>
								<?php
								$formatTotal = static fn($seconds) => sprintf('%02d:%02d', floor($seconds / 3600), floor(($seconds / 60) % 60));
								$total = 0;
								$totalEmployee = [];

								// Within a job the rows go by employee and then by date, so its running total follows that order
								$jobRows = [];
								foreach ($info as $row => $lista) {
									$jobRows[$lista['fk_id_job']][$lista['fk_id_user']][] = $row;
								}
								$employeeKeys = [];
								foreach ($info as $lista) {
									$employeeKeys[$lista['fk_id_user']] = mb_strtolower($lista['name'] . ' ' . $lista['fk_id_user']);
								}
								$totalJob = [];
								foreach ($jobRows as $employees) {
									uksort($employees, static fn($a, $b) => strcmp($employeeKeys[$a], $employeeKeys[$b]));
									$jobSeconds = 0;
									foreach ($employees as $rows) {
										foreach ($rows as $row) {
											$parts = explode(':', $info[$row]['working_hours_new']);
											$jobSeconds += ($parts[0] * 3600) + ($parts[1] * 60);
											$totalJob[$row] = $jobSeconds;
										}
									}
								}

								foreach ($info as $row => $lista) :
									$idUser = $lista['fk_id_user'];
									$idJob = $lista['fk_id_job'];
									// The id keeps employees or jobs with the same name in separate groups
									$orderEmployee = esc($lista['name'] . ' ' . $idUser, 'attr');
									$orderJob = esc($lista['job_start'] . ' ' . $idJob, 'attr');
									echo "<tr>";
									echo "<td class='text-left' data-order=\"" . $orderEmployee . "\">" . $lista['name'] . "</td>";

									echo "<td data-order='" . $row . "'><strong>Start:</strong><br>" . date('M j, Y - G:i', strtotime($lista['start'])) . "<br><strong>Finish:</strong><br>" . date('M j, Y - G:i', strtotime($lista['finish'])) . "<br></td>";

									echo "<td data-order=\"" . $orderJob . "\"><strong>Start:</strong><br>" . $lista['job_start'] . "<br><strong>Finish:</strong><br>" . $lista['job_finish'] . "</td>";

									echo "<td><strong>Start:</strong><br>" . $lista['address_start'] . "<br><strong>Finish:</strong><br>" . $lista['address_finish'] . "</td>";

									echo "<td class='text-left'>" . $lista['task_description'] . "</td>";
									echo "<td class='text-left'>" . $lista['observation'] . "</td>";
									echo "<td class='text-right'>" . substr($lista['working_hours_new'], 0, 5) . "</td>";

									$parts = explode(':', $lista['working_hours_new']);
									$seconds = ($parts[0] * 3600) + ($parts[1] * 60);
									$total += $seconds;
									$totalEmployee[$idUser] = ($totalEmployee[$idUser] ?? 0) + $seconds;

									echo "<td class='text-right' data-search='" . $formatTotal($total) . "'><strong>"
										. "<span class='total-by total-date'>" . $formatTotal($total) . "</span>"
										. "<span class='total-by total-employee'>" . $formatTotal($totalEmployee[$idUser]) . "</span>"
										. "<span class='total-by total-job'>" . $formatTotal($totalJob[$row]) . "</span>"
										. "</strong></td>";
									echo "</tr>";
								endforeach;
								?>
							</tbody>
						</table>
					<?php }	?>
				</div>
				<!-- /.panel-body -->
			</div>
			<!-- /.panel -->
		</div>
		<!-- /.col-lg-12 -->
	</div>


</div>
<!-- /#page-wrapper -->

<!--INICIO Modal cambio de hora-->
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
		var table = $('#dataTables').DataTable({
			responsive: true,
			"order": [],
			"orderClasses": false,
			"columnDefs": [
				// Only the "Order by" buttons change the order, so the running totals always match it
				{ "orderable": false, "targets": "_all" },
				{ "type": "num", "targets": 1 },
				{ "type": "string", "targets": [0, 2] }
			],
			"pageLength": 50
		});

		var orders = {
			date: [[1, 'asc']],
			employee: [[0, 'asc'], [1, 'asc']],
			job: [[2, 'asc'], [0, 'asc'], [1, 'asc']]
		};
		var notes = {
			date: '',
			employee: 'Total Hours is the running total of each employee.',
			job: 'Total Hours is the running total of each job. All the hours of a record count for the job where it started.'
		};

		$('#orderBy button').click(function() {
			var orderBy = $(this).data('order-by');
			$(this).addClass('active').siblings().removeClass('active');
			$('#orderNote').text(notes[orderBy]);
			$('#dataTables').removeClass('order-date order-employee order-job').addClass('order-' + orderBy);
			table.order(orders[orderBy]).draw();
		});
	});
</script>
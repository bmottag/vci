<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>
<script>
	// Fecha y job a cargar (despues de guardar se vuelve al mismo proyecto)
	var crewHours = {
		date: <?= json_encode($selectedDate); ?>,
		job: <?= json_encode($selectedJob); ?>
	};
</script>
<script type="text/javascript" src="<?= base_url("assets/js/validate/payroll/supervisorHours.js?v=1.0.0"); ?>"></script>

<style>
	.crew-hours .select2-container {
		width: 100% !important;
	}

	.crew-hours .btn-date {
		min-width: 120px;
	}

	.crew-hours .crew-time {
		min-width: 110px;
	}

	.crew-hours .crew-row-disabled {
		color: #999;
	}

	.crew-hours .crew-apply {
		background: #f5f5f5;
		border: 1px solid #ddd;
		border-radius: 4px;
		padding: 10px;
		margin-bottom: 15px;
	}

	.crew-hours td,
	.crew-hours th {
		vertical-align: middle !important;
	}

	@media (max-width: 767px) {
		.crew-hours .panel-body {
			padding: 10px;
		}

		/* 16px evita el zoom automatico de iOS al enfocar campos */
		.crew-hours .form-control,
		.crew-hours .select2-container .select2-selection__rendered {
			font-size: 16px;
		}

		.crew-hours .btn-date,
		.crew-hours #btnSaveCrewHours {
			padding: 12px;
			font-size: 16px;
		}

		.crew-hours .crew-apply .form-group {
			margin-bottom: 8px;
		}
	}
</style>

<div id="page-wrapper" class="crew-hours">
	<br>

	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-primary">
				<div class="panel-heading">
					<i class="fa fa-clock-o"></i> <strong>CREW HOURS</strong>
					<br><small>Enter the real start and finish time of the workers on your project</small>
				</div>

				<div class="panel-body">

					<?php if ($retornoExito = session()->getFlashdata('retornoExito')): ?>
						<div class="alert alert-success">
							<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>
							<?= $retornoExito ?>
						</div>
					<?php endif; ?>

					<?php if ($retornoError = session()->getFlashdata('retornoError')): ?>
						<div class="alert alert-danger">
							<span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span>
							<?= $retornoError ?>
						</div>
					<?php endif; ?>

					<div class="form-group">
						<label class="control-label">Date:</label><br>
						<div class="btn-group" role="group">
							<button type="button" class="btn btn-default btn-date" data-date="<?= esc($dates[0]); ?>">
								Today<br><small><?= date('M j, Y', strtotime($dates[0])); ?></small>
							</button>
							<button type="button" class="btn btn-default btn-date" data-date="<?= esc($dates[1]); ?>">
								Yesterday<br><small><?= date('M j, Y', strtotime($dates[1])); ?></small>
							</button>
						</div>
					</div>

					<div class="form-group" id="jobGroup" style="display:none;">
						<label class="control-label" for="crewJob">Project:</label>
						<select id="crewJob" class="form-control">
							<option value="">Select...</option>
						</select>
						<p id="noJobs" class="text-warning" style="display:none; margin-top:8px;">
							<i class="fa fa-exclamation-triangle"></i>
							<?php if (session()->get('rol') == ID_ROL_SUPER_ADMIN): ?>
								There are no payroll records on this date.
							<?php else: ?>
								You have no payroll records on this date.
							<?php endif; ?>
						</p>
					</div>

					<div id="div_load" class="text-center" style="display:none;">
						<i class="fa fa-spinner fa-spin fa-2x"></i>
					</div>

					<div id="crewWorkers"></div>

				</div>
			</div>
		</div>
	</div>
</div>

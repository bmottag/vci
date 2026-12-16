<?php

use App\Modules\Payroll\Models\PayrollModel;

/*
 * Crew Hours: trabajadores que empezaron en el proyecto en la fecha.
 * data-date-ts / data-now: timestamps del servidor para validar en JS que nada quede en el futuro.
 */
?>
<?php if (empty($tasks)): ?>
	<div class="alert alert-info">No workers started on this project on this date.</div>
<?php else: ?>

	<div id="crewForm" data-date="<?= esc($date); ?>" data-job="<?= (int)$idJob; ?>"
		data-date-ts="<?= strtotime($date . ' 00:00:00'); ?>" data-now="<?= time(); ?>">

		<div class="crew-apply">
			<strong><i class="fa fa-users"></i> Apply the same time to the selected workers</strong>
			<div class="row" style="margin-top:8px;">
				<div class="col-xs-6 col-sm-3">
					<div class="form-group">
						<label class="control-label" for="applyStart">Start</label>
						<input type="time" id="applyStart" class="form-control crew-time">
					</div>
				</div>
				<div class="col-xs-6 col-sm-3">
					<div class="form-group">
						<label class="control-label" for="applyFinish">Finish</label>
						<input type="time" id="applyFinish" class="form-control crew-time">
					</div>
				</div>
				<div class="col-xs-12 col-sm-3">
					<label class="control-label hidden-xs">&nbsp;</label>
					<button type="button" id="btnApplyCrew" class="btn btn-info btn-block">
						<i class="fa fa-arrow-down"></i> Apply to selected
					</button>
				</div>
			</div>
			<small class="text-muted">If the finish time is earlier than the start time, the shift ends the next day.</small>
		</div>

		<div class="table-responsive">
			<table class="table table-bordered table-striped table-hover">
				<thead>
					<tr class="info">
						<th class="text-center"><input type="checkbox" id="crewSelectAll" title="Select all"></th>
						<th>Worker</th>
						<th>Recorded by worker</th>
						<th>Real start</th>
						<th>Real finish</th>
						<th class="text-center">Hours</th>
					</tr>
				</thead>
				<tbody>
					<?php foreach ($tasks as $task):
						$isOpen   = PayrollModel::isOpenTask($task['finish']);
						$isPaid   = (int)$task['period_status'] === 2;
						$isOwn    = !$isSuperAdmin && (int)$task['fk_id_user'] === $idUser;
						$disabled = $isPaid || $isOwn;
						$startTs  = strtotime($task['start']);
						$finishTs = $isOpen ? null : strtotime($task['finish']);
					?>
						<tr class="crew-row <?= $disabled ? 'crew-row-disabled' : ''; ?>" data-task="<?= (int)$task['id_task']; ?>">
							<td class="text-center">
								<input type="checkbox" class="crew-check" <?= $disabled ? 'disabled' : ''; ?>>
							</td>
							<td>
								<strong><?= esc($task['name']); ?></strong>
								<?php if ($isPaid): ?>
									<br><span class="label label-default">Paid - can not be changed</span>
								<?php elseif ($isOwn): ?>
									<br><span class="label label-default">Your own hours</span>
								<?php endif; ?>
								<?php if (!empty($task['adjusted_date'])): ?>
									<br><small class="text-success">
										<i class="fa fa-check"></i> Adjusted by <?= esc($task['adjusted_by']); ?>,
										<?= date('M j, G:i', strtotime($task['adjusted_date'])); ?>
									</small>
								<?php endif; ?>
							</td>
							<td>
								<small>
									In: <?= date('G:i', $startTs); ?><br>
									Out:
									<?php if ($isOpen): ?>
										<span class="label label-warning">Still working</span>
									<?php else: ?>
										<?= date('G:i', $finishTs); ?>
										<?= date('Y-m-d', $finishTs) !== $date ? '<span class="text-muted">(' . date('M j', $finishTs) . ')</span>' : ''; ?>
									<?php endif; ?>
								</small>
							</td>
							<td>
								<input type="time" class="form-control crew-time crew-start" value="<?= date('H:i', $startTs); ?>" <?= $disabled ? 'disabled' : ''; ?>>
							</td>
							<td>
								<input type="time" class="form-control crew-time crew-finish" value="<?= $isOpen ? '' : date('H:i', $finishTs); ?>" <?= $disabled ? 'disabled' : ''; ?>>
							</td>
							<td class="text-center crew-hours-cell">-</td>
						</tr>
					<?php endforeach; ?>
				</tbody>
			</table>
		</div>

		<button type="button" id="btnSaveCrewHours" class="btn btn-primary btn-block">
			<i class="fa fa-save"></i> Save hours of selected workers
		</button>
	</div>

<?php endif; ?>

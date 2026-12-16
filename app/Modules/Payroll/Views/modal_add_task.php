<div class="modal-header">
	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
	<h4 class="modal-title">Add missing hours</h4>
	<small>Period: <?= date('F j, Y', strtotime($period['date_start'])); ?> - <?= date('F j, Y', strtotime($period['date_finish'])); ?></small>
</div>

<style>
	/* El modal es text-center: la seleccion y la lista de Select2 van alineadas a la izquierda */
	#formAddTask .select2-container,
	#modal .select2-dropdown { text-align: left; }
</style>

<div class="modal-body">
	<div class="alert alert-info text-left small">
		Use it when a worker forgot to clock in and out. Only for past dates in this period, and only if the worker's paystub for this period has not been generated.
	</div>

	<form name="formAddTask" id="formAddTask" role="form" method="post">
		<input type="hidden" name="idPeriod" value="<?= (int)$period['id_period']; ?>" />
		<input type="hidden" name="contractType" value="<?= (int)$contractType; ?>" />
		<input type="hidden" name="filterEmployee" value="<?= esc($filterEmployee); ?>" />
		<input type="hidden" name="returnTo" value="<?= esc($returnTo); ?>" />

		<div class="row">
			<div class="col-sm-12">
				<div class="form-group text-left">
					<label class="control-label" for="addTaskEmployee">Worker: *</label>
					<select name="employee" id="addTaskEmployee" class="form-control" style="width: 100%;" required>
						<option value="">Select...</option>
						<?php foreach ($workersList as $worker): ?>
							<option value="<?= (int)$worker['id_user']; ?>" <?= $filterEmployee !== '' && (int)$filterEmployee === (int)$worker['id_user'] ? 'selected' : ''; ?>>
								<?= esc($worker['first_name'] . ' ' . $worker['last_name']); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-sm-12">
				<div class="form-group text-left">
					<label class="control-label" for="addTaskJob">Job Code/Name: *</label>
					<select name="jobName" id="addTaskJob" class="form-control" style="width: 100%;" required>
						<option value="">Select...</option>
						<?php foreach ($jobs as $job): ?>
							<option value="<?= (int)$job['id_job']; ?>"><?= esc($job['job_description']); ?></option>
						<?php endforeach; ?>
					</select>
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-sm-6">
				<div class="form-group text-left">
					<label class="control-label" for="add_start_date">Start date: *</label>
					<input type="date" class="form-control" id="add_start_date" name="start_date" min="<?= esc($period['date_start']); ?>" max="<?= esc($maxDate); ?>" required />
				</div>
			</div>
			<div class="col-sm-6">
				<div class="form-group text-left">
					<label class="control-label" for="add_start_time">Start time: *</label>
					<input type="time" class="form-control" id="add_start_time" name="start_time" required />
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-sm-6">
				<div class="form-group text-left">
					<label class="control-label" for="add_finish_date">Finish date: *</label>
					<input type="date" class="form-control" id="add_finish_date" name="finish_date" min="<?= esc($period['date_start']); ?>" max="<?= esc(date('Y-m-d')); ?>" required />
				</div>
			</div>
			<div class="col-sm-6">
				<div class="form-group text-left">
					<label class="control-label" for="add_finish_time">Finish time: *</label>
					<input type="time" class="form-control" id="add_finish_time" name="finish_time" required />
				</div>
			</div>
		</div>

		<div class="row">
			<div class="col-sm-12">
				<div class="form-group text-left">
					<label class="control-label" for="addTaskDescription">Task/Report Description: *</label>
					<textarea id="addTaskDescription" name="taskDescription" class="form-control" rows="3" placeholder="Why are these hours being added?" required></textarea>
				</div>
			</div>
		</div>

		<div class="form-group">
			<button type="button" id="btnSaveAddTask" class="btn btn-primary">
				Save <span class="glyphicon glyphicon-floppy-disk" aria-hidden="true"></span>
			</button>
		</div>
	</form>
</div>

<script>
$(function () {
	$('#addTaskEmployee, #addTaskJob').select2({ dropdownParent: $('#modal') });

	// La fecha de fin por defecto es la de inicio (se puede cambiar si pasa la medianoche)
	$('#add_start_date').on('change', function () {
		if (!$('#add_finish_date').val() || $('#add_finish_date').val() < this.value) {
			$('#add_finish_date').val(this.value);
		}
	});

	$('#formAddTask').validate({
		errorElement: 'em',
		errorPlacement: function (error, element) {
			error.addClass('help-block');
			error.insertAfter(element.hasClass('select2-hidden-accessible') ? element.next('.select2') : element);
		},
		highlight: function (element) {
			$(element).closest('.form-group').addClass('has-error');
		},
		unhighlight: function (element) {
			$(element).closest('.form-group').removeClass('has-error');
		}
	});

	$('#btnSaveAddTask').on('click', function () {
		if (!$('#formAddTask').valid()) {
			return;
		}

		var $btn = $(this).prop('disabled', true);

		$.ajax({
			type: 'POST',
			url: base_url + 'payroll/save_admin_task',
			data: $('#formAddTask').serialize(),
			dataType: 'json',
			cache: false
		}).done(function (data) {
			if (data.status === 'success') {
				window.location.href = data.url;
				return;
			}
			$btn.prop('disabled', false);
			Swal.fire({ icon: 'error', title: 'Error', text: data.message || 'Error. Reload the web page.' });
		}).fail(function (xhr) {
			console.error(xhr.responseText);
			$btn.prop('disabled', false);
			Swal.fire({ icon: 'error', title: 'Error', text: 'Error. Reload the web page.' });
		});
	});
});
</script>

<?php
/**
 * Boton "Add Missing Hours" (Super Admin y Accounting) de Generate Paystubs y Payroll Report by Period.
 * Usa el modal #modal / #tablaDatos de la vista que lo incluye.
 * $addTaskReturnTo: 'paystub' (default) o 'timesheet', pantalla a la que vuelve al guardar.
 * @since 16/12/2026
 */
if (!in_array((int)session()->get('rol'), [ID_ROL_SUPER_ADMIN, ID_ROL_ACCOUNTING], true) || empty($infoPeriod)) {
	return;
}
?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.all.min.js"></script>

<div class="row">
	<div class="col-lg-12 text-right" style="margin-bottom: 10px;">
		<button type="button" class="btn btn-primary btn-sm" id="btnAddMissingHours" data-toggle="modal" data-target="#modal">
			<span class="glyphicon glyphicon-plus" aria-hidden="true"></span> Add Missing Hours
		</button>
	</div>
</div>

<script>
$(function () {
	$('#btnAddMissingHours').on('click', function () {
		$('#tablaDatos').html('');
		$.ajax({
			type: 'POST',
			url: base_url + 'payroll/cargarModalAddTask',
			data: {
				idPeriod: <?= (int)$infoPeriod[0]['id_period']; ?>,
				contractType: <?= (int)($contractType ?? 2); ?>,
				idEmployee: <?= json_encode((string)($idEmployee ?? '')); ?>,
				returnTo: <?= json_encode($addTaskReturnTo ?? 'paystub'); ?>
			},
			cache: false
		}).done(function (data) {
			$('#tablaDatos').html(data);
		}).fail(function (xhr) {
			$('#tablaDatos').html('<div class="modal-body"><div class="alert alert-danger">' + $('<div>').text(xhr.responseText || 'Error').html() + '</div></div>');
		});
	});
});
</script>

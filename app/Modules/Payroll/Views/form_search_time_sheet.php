<div id="page-wrapper">

	<br>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-warning">
                <div class="panel-heading">
				<a class="btn btn-warning btn-xs" href=" <?php echo base_url($dashboardURL); ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go to Dashboard </a>
                    <i class="fa fa-bar-chart-o fa-fw"></i>  <b>PAYROLL FORM SEARCH</b>
                </div>
                <div class="panel-body">
					<?php if (!empty($errorMessage)): ?>
						<div class="alert alert-danger">
							<span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span> <?= esc($errorMessage); ?>
						</div>
					<?php endif; ?>

					<div class="alert alert-warning">
						<strong>Note:</strong>
						Select the period to search your records.
					</div>

					<form name="form" id="form" role="form" method="post" action="<?= base_url('payroll/payrollSearchTimeSheet'); ?>" class="form-horizontal">

						<div class="form-group">
							<div class="col-sm-2 col-sm-offset-2">
								<label for="yearPeriod">Year: *</label>
								<select name="yearPeriod" id="yearPeriod" class="form-control" required>
									<?php foreach ($years as $y): ?>
										<option value="<?= (int)$y; ?>" <?= (int)$y === (int)$selectedYear ? 'selected' : ''; ?>><?= (int)$y; ?></option>
									<?php endforeach; ?>
								</select>
							</div>
							<div class="col-sm-6">
								<label for="period">Period: *</label>
								<select name="period" id="period" class="form-control" required>
									<option value="">Select...</option>
									<?php foreach (array_reverse($periods) as $p): // mas reciente primero, igual que periodList ?>
										<option value="<?= (int)$p['id_period']; ?>" <?= (int)$p['id_period'] === (int)$defaultPeriod ? 'selected' : ''; ?>><?= esc($periodLabels[$p['id_period']]); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<div class="form-group">
							<div class="col-sm-8 col-sm-offset-2">
								<label for="employee">Employee <small>(This field is NOT required.)</small></label>
								<select name="employee" id="employee" class="form-control js-example-basic-single">
									<option value=''>Select...</option>
									<?php foreach ($workersList as $worker): ?>
										<option value="<?= (int)$worker['id_user']; ?>"><?= esc($worker['first_name'] . ' ' . $worker['last_name']); ?></option>
									<?php endforeach; ?>
								</select>
							</div>
						</div>

						<br>
						<div class="form-group">
							<div class="row" align="center">
								<div style="width80%;" align="center">
									 <button type="submit" class="btn btn-warning" id='btnSubmit' name='btnSubmit'>
									 	<span class="glyphicon glyphicon-search" aria-hidden="true"></span> Search
									 </button>
								</div>
							</div>
						</div>

                    </form>
				</div>
			</div>
		</div>
	</div>
</div>

<script>
$(document).ready(function() {
	$('.js-example-basic-single').select2({
		width: '100%'
	});

	// Periodos del ano seleccionado (mismo endpoint que Generate Paystubs)
	$('#yearPeriod').on('change', function () {
		var year = $(this).val();
		$('#period').html("<option value=''>Select...</option>");
		if (!year) {
			return;
		}
		$.ajax({
			type: 'POST',
			url: base_url + 'payroll/periodList',
			data: {'identificador': year},
			cache: false
		}).done(function (data) {
			$('#period').html(data);
		});
	});
});
</script>

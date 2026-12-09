<?php
	$labels = ['federal' => 'Federal', 'provincial' => 'Provincial (Alberta)'];
	$label  = $labels[$tableType] ?? '';
?>
<div class="modal-header">
	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
	<h4 class="modal-title" id="exampleModalLabel">UPLOAD <?php echo strtoupper(esc($label)); ?> TAX TABLE <?php echo (int)$year; ?></h4>
</div>

<div class="modal-body">
	<form name="formTaxTable" id="formTaxTable" role="form" method="post" enctype="multipart/form-data">
		<input type="hidden" name="year" value="<?php echo (int)$year; ?>"/>
		<input type="hidden" name="tableType" value="<?php echo esc($tableType); ?>"/>

		<div class="text-left">
			<p><strong>How to prepare the file</strong></p>
			<ol style="padding-left:18px">
				<li>On the CRA website, open the <b>T4032AB Payroll Deductions Tables</b> for <?php echo (int)$year; ?>, section
					<b><?php echo $tableType == 'federal' ? 'Federal tax deductions' : 'Alberta provincial tax deductions'; ?></b>,
					table <b>Semi-monthly (24 pay periods a year)</b>.</li>
				<li>Download the template below and open it in Excel.</li>
				<li>Copy the CRA rows into it, keeping <b>13 columns</b>: <code>From, Less than, CC 0 ... CC 10</code>.
					Leave empty cells empty and keep <code>*</code> where the CRA shows it.</li>
				<li>Save as <b>CSV</b> (comma or semicolon) and upload it here.</li>
			</ol>

			<table class="table table-bordered table-condensed" style="font-size:11px">
				<thead>
					<tr class="active"><th>From</th><th>Less than</th><th>CC 0</th><th>CC 1</th><th>CC 2</th><th>CC 3</th><th>...</th><th>CC 10</th></tr>
				</thead>
				<tbody>
					<tr><td></td><td>801</td><td>*</td><td>.00</td><td></td><td></td><td></td><td></td></tr>
					<tr><td>801</td><td>805</td><td>96.35</td><td>.40</td><td></td><td></td><td></td><td></td></tr>
					<tr><td>1005</td><td>1009</td><td>122.75</td><td>26.80</td><td>18.50</td><td>2.00</td><td></td><td></td></tr>
				</tbody>
			</table>
			<p class="help-block"><small>
				Example only, not real values. Each row starts where the previous one ends, and the tax goes down (or stays) from CC 0 to CC 10.
				The file is checked when you upload it: if a row has a gap or the columns are shifted, it shows the line to fix.
			</small></p>

			<p>
				<a href="<?php echo base_url('payroll/taxTableCsv/' . (int)$year . '/' . esc($tableType, 'url')); ?>" class="btn btn-default btn-sm">
					<span class="glyphicon glyphicon-download-alt" aria-hidden="true"></span>
					<?php echo $hasTable ? 'Download the loaded table' : 'Download template'; ?>
				</a>
				<?php if ($hasTable) { ?>
					<br><small class="text-muted">The table loaded for <?php echo (int)$year; ?>, to review it or fix it and upload it again.</small>
				<?php } ?>
			</p>
		</div>

		<div class="form-group text-left">
			<label class="control-label" for="taxFile">CSV file: *</label>
			<input type="file" id="taxFile" name="taxFile" class="form-control" accept=".csv" required>
		</div>

		<div class="form-group">
			<button type="button" id="btnSubmitTaxTable" name="btnSubmitTaxTable" class="btn btn-primary">
				Upload <span class="glyphicon glyphicon-upload" aria-hidden="true"></span>
			</button>
		</div>

		<div class="form-group">
			<div id="div_load_tax" style="display:none">
				<div class="progress progress-striped active">
					<div class="progress-bar" role="progressbar" style="width: 100%">Uploading...</div>
				</div>
			</div>
			<div id="div_error_tax" style="display:none">
				<div class="alert alert-danger"><span class="glyphicon glyphicon-remove" id="span_msj_tax">&nbsp;</span></div>
			</div>
		</div>
	</form>
</div>

<?php use App\Libraries\T4Calculator; ?>
<script>
$(function(){
	$("#formT4Employee").on("change", "input, select", function(){
		$("#div_error_t4").hide();
	});

	$("#btnSubmitT4").click(function(){
		if (!$("#dental_code").val()) {
			$("#div_error_t4").show();
			$("#span_msj_t4").html('Select the dental benefits code (box 45).');
			return;
		}

		$('#btnSubmitT4').prop('disabled', true);
		$("#div_error_t4").hide();
		$("#div_load_t4").show();

		$.ajax({
			type: "POST",
			url: base_url + "payroll/save_t4_employee",
			data: $("#formT4Employee").serialize(),
			dataType: "json",
			cache: false,
			success: function(data){
				$("#div_load_t4").hide();
				$('#btnSubmitT4').prop('disabled', false);

				if (data.status === "success") {
					window.location.reload();
					return;
				}
				$("#div_error_t4").show();
				$("#span_msj_t4").html(data.message ? data.message : 'Error. Reload the web page.');
			},
			error: function() {
				$("#div_load_t4").hide();
				$('#btnSubmitT4').prop('disabled', false);
				$("#div_error_t4").show();
				$("#span_msj_t4").html('Error. Reload the web page.');
			}
		});
	});
});
</script>
<div class="modal-header">
	<button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
	<h4 class="modal-title" id="exampleModalLabel">T4 DATA
		<br><small>Employee: <?php echo esc($user['first_name'] . ' ' . $user['last_name']); ?></small>
	</h4>
</div>

<div class="modal-body">
	<form name="formT4Employee" id="formT4Employee" role="form" method="post">
		<input type="hidden" name="hddIdUser" value="<?php echo $user['id_user']; ?>"/>

		<div class="form-group text-left">
			<label class="control-label" for="dental_code">Box 45 - Employer-offered dental benefits: *</label>
			<select id="dental_code" name="dental_code" class="form-control" required>
				<option value="">Select...</option>
				<?php foreach (T4Calculator::DENTAL_CODES as $code => $name) { ?>
					<option value="<?php echo $code; ?>" <?php echo $user['t4_dental_code'] == $code ? 'selected' : ''; ?>><?php echo $code . ' - ' . esc($name); ?></option>
				<?php } ?>
			</select>
			<p class="help-block"><small>Dental care insurance or coverage the employee <b>could access</b> on December 31, even if they did not use it.</small></p>
		</div>

		<div class="form-group text-left">
			<label class="control-label">Box 28 - Exempt:</label>
			<div class="checkbox" style="margin-top:0">
				<label><input type="checkbox" name="cpp_exempt" value="1" <?php echo $user['t4_cpp_exempt'] == 1 ? 'checked' : ''; ?>> Exempt from CPP for the whole year</label>
			</div>
			<div class="checkbox">
				<label><input type="checkbox" name="ei_exempt" value="1" <?php echo $user['t4_ei_exempt'] == 1 ? 'checked' : ''; ?>> Exempt from EI for the whole year (e.g. owns more than 40% of the voting shares)</label>
			</div>
			<p class="help-block"><small>When the employee is exempt, box 26 (CPP) or box 24 (EI) is left empty.</small></p>
		</div>

		<div class="form-group">
			<button type="button" id="btnSubmitT4" class="btn btn-primary">
				Save <span class="glyphicon glyphicon-floppy-disk" aria-hidden="true"></span>
			</button>
		</div>

		<div class="form-group">
			<div id="div_load_t4" style="display:none">
				<div class="progress progress-striped active">
					<div class="progress-bar" role="progressbar" style="width: 100%">Saving...</div>
				</div>
			</div>
			<div id="div_error_t4" style="display:none">
				<div class="alert alert-danger"><span class="glyphicon glyphicon-remove" id="span_msj_t4">&nbsp;</span></div>
			</div>
		</div>
	</form>
</div>

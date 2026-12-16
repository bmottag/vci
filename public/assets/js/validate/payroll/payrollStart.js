// true si el trabajador marca la entrada antes de la hora de su planning de hoy
function isEarlyStart() {
	if (typeof payrollPlanning === 'undefined' || !payrollPlanning.start) {
		return false;
	}
	return (Date.now() + payrollPlanning.clockOffset) < payrollPlanning.start * 1000;
}

function earlyStartMessage() {
	return "Your start time in the planning is " + payrollPlanning.hour + ". Please enter a note in Task/Report Description explaining why you are starting earlier.";
}

$( document ).ready( function () {

	if (isEarlyStart()) {
		$("#earlyStartAlert").show();
		$("label[for='taskDescription']").html("Task/Report Description: *");
		Swal.fire({
			icon: "warning",
			title: "Early start",
			text: earlyStartMessage(),
			confirmButtonText: "OK"
		}).then(function () {
			$("#taskDescription").focus();
		});
	}

	jQuery.validator.addMethod("revisar", function(value, element, param) {
		if(value == 2){
			return false;
		}else{
			return true;
		}
	}, "You must certify to be clean.");

	jQuery.validator.addMethod("revisarSlept", function(value, element, param) {
		if(value == 2){
			return false;
		}else{
			return true;
		}
	}, "You must be in your full capacity of ability and alertness to perform any work at VCI.");

	jQuery.validator.addMethod("revisarCovid", function(value, element, param) {
		if(value == 1){
			return false;
		}else{
			return true;
		}
	}, "Do not enter any VCI site.");
			
	jQuery.validator.addMethod("earlyStartNote", function(value, element, param) {
		return !isEarlyStart() || $.trim(value) !== "";
	}, "You are starting before your planning time. Please explain why.");

	$( "#form" ).validate( {
		ignore: "input[type='text']:hidden",
		rules: {
			jobName: 			{ required: true },
			certify: 			{ required: true, revisar: true },
			slept_certify: 		{ required: true, revisarSlept: true },
			covid: 				{ required: true, revisarCovid: true },
			address: 			{ required: true },
			taskDescription: 	{ earlyStartNote: true }
		},
		errorElement: "em",
		errorPlacement: function ( error, element ) {
			// Add the `help-block` class to the error element
			error.addClass( "help-block" );
			error.insertAfter( element );

		},
		highlight: function ( element, errorClass, validClass ) {
			$( element ).parents( ".col-sm-5" ).addClass( "has-error" ).removeClass( "has-success" );
			$( element ).parents( ".col-sm-3" ).addClass( "has-error" ).removeClass( "has-success" );
		},
		unhighlight: function (element, errorClass, validClass) {
			$( element ).parents( ".col-sm-5" ).addClass( "has-success" ).removeClass( "has-error" );
			$( element ).parents( ".col-sm-3" ).addClass( "has-success" ).removeClass( "has-error" );
		},
		submitHandler: function (form) {
			return true;
		}
	});
	
	$("#btnSubmit").click(function(){		
		if (isEarlyStart() && $.trim($("#taskDescription").val()) === "") {
			Swal.fire({ icon: "warning", title: "Note required", text: earlyStartMessage() });
		}
		if ($("#form").valid() == true){
			$("#btnSubmit").prop("disabled", true);
			var form = document.getElementById('form');
			form.submit();	
		}
	});

});
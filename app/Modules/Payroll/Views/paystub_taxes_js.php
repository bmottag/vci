<?php
	/**
	 * Paystub ② Taxes & Deductions: JS compartido (claim code, edicion manual, employer y recalculo de CPP/EI/TAX)
	 * La pantalla que lo incluye define paystubGross(idUser) con el Gross Salary para los taxes.
	 */
?>
<script>
// Al cambiar el claim code se recalculan Federal y Provincial tax
$(document).on('change', '.claim-code', function () {
	recalculateCpp($(this).data('user'));
});

// CPP, CPP2, EI y Total Tax del empleado: "Edit" permite cambiar el valor calculado a mano
$(document).on('change', '.manual-check', function () {
	var form = $(this).closest('form');
	var row = $(this).closest('tr');
	var input = form.find('[name=' + $(this).val() + ']');
	var manual = $(this).is(':checked');

	input.prop('readonly', !manual).toggleClass('manual-on', manual);
	if (!manual) {
		input.val(input.attr('data-calc'));
	}
	row.find('.calc-label').text(manual ? '(manual)' : '(calculated)');
	row.find('.manual-note').toggle(manual);
	updateEmployer(form);
	if (manual) {
		input.focus().select();
	}
});

// al editar un valor del empleado se actualizan los del employer
$(document).on('input', '.deductions-table .ee-value', function () {
	updateEmployer($(this).closest('form'));
});

function isManual(form, field) {
	return form.find('.manual-check[value=' + field + ']').is(':checked');
}

function setCalculated(form, field, value) {
	var input = form.find('[name=' + field + ']');
	input.attr('data-calc', value);
	input.closest('td').find('.manual-note span').text(value === '' ? '—' : '$ ' + value);
	if (!isManual(form, field)) {
		input.val(value);
	}
}

// ER CPP = EE CPP, ER CPP2 = EE CPP2, ER EI = EE EI x 1.4
function updateEmployer(form) {
	var amount = function (field) {
		var value = parseFloat(form.find('[name=' + field + ']').val());
		return isNaN(value) ? null : value;
	};
	var money = function (value) {
		return value === null ? '' : (Math.round(value * 100) / 100).toFixed(2);
	};
	var eeEi = amount('ee_ei');
	form.find('.er-cpp').val(money(amount('ee_cpp')));
	form.find('.er-cpp2').val(money(amount('ee_cpp2')));
	form.find('.er-ei').val(money(eeEi === null ? null : eeEi * 1.4));

	//el error de las tablas de impuestos no aplica si el Total Tax se ingresa a mano
	var taxError = form.find('.tax-error');
	taxError.toggle(!!taxError.attr('data-error') && !isManual(form, 'tax'));
}

// paystubGross(idUser): la define cada pantalla (paystub regular: QuickBooks; bono: Gross Salary ingresado)
function recalculateCpp(idUser) {
	var form = $('#paystub_' + idUser);
	var gross = paystubGross(idUser);

	if (gross === '' || gross === undefined || isNaN(gross)) {
		return;
	}
	$.ajax({
		type: 'POST',
		url: base_url + 'payroll/calculateCpp',
		data: {'idUser': idUser, 'year': form.find('[name=hddYear]').val(), 'gross': gross, 'claimCode': form.find('[name=claim_code]').val()},
		dataType: 'json',
		cache: false,
		success: function (resp) {
			if (resp.status === 'success') {
				//los campos editados a mano conservan su valor; solo se actualiza el calculado de referencia
				$.each(['ee_cpp', 'ee_cpp2', 'ee_ei', 'federal_tax', 'provincial_tax'], function (i, field) {
					setCalculated(form, field, resp[field]);
				});
				//Total Tax calculado = Federal + Provincial
				var taxCalc = resp.federal_tax === '' ? '' : (Math.round((parseFloat(resp.federal_tax) + parseFloat(resp.provincial_tax || 0)) * 100) / 100).toFixed(2);
				setCalculated(form, 'tax', taxCalc);
				form.find('.formula-tax span').text(taxCalc === '' ? '—' : '$ ' + taxCalc);
				form.find('.formula-ee-cpp').html(resp.formulas.ee_cpp);
				form.find('.formula-ee-cpp2').html(resp.formulas.ee_cpp2);
				form.find('.formula-ee-ei').html(resp.formulas.ee_ei);
				form.find('.formula-federal-tax').html(resp.formulas.federal_tax);
				form.find('.formula-provincial-tax').html(resp.formulas.provincial_tax);
				form.find('.tax-error').attr('data-error', resp.tax_error || '').find('small').text(resp.tax_error || '');
				updateEmployer(form);
			}
		}
	});
}
</script>

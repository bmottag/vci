/**
 * Employee list by contract type
 * @author bmottag
 * @since  11/9/2022
 */

$(document).ready(function () {

    // Employee: lista con buscador (se llena por AJAX segun el contract type y el paystub type)
    $('#employee').select2({
        width: '100%',
        placeholder: 'Select...',
        allowClear: true
    });

    $('#yearPeriod').change(function () {
        $('#yearPeriod option:selected').each(function () {
            var yearPeriod = $('#yearPeriod').val();
            if (yearPeriod > 0 || yearPeriod != '') {
                $.ajax ({
                    type: 'POST',
                    url: base_url + 'payroll/periodList',
                    data: {'identificador': yearPeriod},
                    cache: false,
                    success: function (data)
                    {
                        $('#period').html(data);
                    }
                });
            } else {
                var data = '';
                $('#period').html(data);
            }
        });
    });
	
    // Contract type -> Paystub type (solo empleados) -> lista de empleados
    $('#contractType').change(function () {
        var contractType = $('#contractType').val();
        // los bonos son solo para empleados
        $('#paystubType').val('1').prop('disabled', contractType == 1);
        loadEmployees();
    });

    // Bonus / Bank Time Bonus: el empleado es obligatorio; Bank Time Bonus lista solo empleados con horas en el banco
    $('#paystubType').change(function () {
        loadEmployees();
    });

    function loadEmployees() {
        var contractType = $('#contractType').val();
        var paystubType = contractType == 2 ? $('#paystubType').val() : '1';
        var isBonus = paystubType != '1';

        $('#employee').prop('required', isBonus);
        $('#employee_note').text(isBonus ? '*' : '(This field is NOT required.)');

        if (contractType == '') {
            $('#employee').html('').trigger('change');
            $('#div_employee').css('display', 'none');
            return;
        }
        $.ajax ({
            type: 'POST',
            url: base_url + 'payroll/employeeList',
            data: {'identificador': contractType, 'paystubType': paystubType},
            cache: false,
            success: function (data)
            {
                $('#div_employee').css('display', 'inline');
                $('#employee').html(data).trigger('change');
            }
        });
    }

});

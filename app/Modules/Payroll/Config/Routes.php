<?php
/**
 * @var \CodeIgniter\Router\RouteCollection $routes
 */

$routes->group('payroll', ['namespace' => 'App\Modules\Payroll\Controllers'], function ($routes) {
    $routes->get('/',                                      'Payroll::add_payroll');
    $routes->get('add_payroll',                            'Payroll::add_payroll');
    $routes->get('add_payroll/(:any)',                     'Payroll::add_payroll/$1');
    $routes->post('savePayroll',                           'Payroll::savePayroll');
    $routes->post('updatePayroll',                         'Payroll::updatePayroll');
    $routes->post('cargarModalHours',                      'Payroll::cargarModalHours');
    $routes->post('savePayrollHour',                       'Payroll::savePayrollHour');
    $routes->post('cargarModalAddTask',                    'Payroll::cargarModalAddTask');
    $routes->post('save_admin_task',                       'Payroll::save_admin_task');
    $routes->get('supervisorHours',                        'Payroll::supervisorHours');
    $routes->post('supervisorHoursJobs',                   'Payroll::supervisorHoursJobs');
    $routes->post('supervisorHoursWorkers',                'Payroll::supervisorHoursWorkers');
    $routes->post('save_supervisor_hours',                 'Payroll::save_supervisor_hours');
    $routes->get('periods',                                'Payroll::periods');
    $routes->get('periods/(:num)',                         'Payroll::periods/$1');
    $routes->post('generate_year_periods',                 'Payroll::generate_year_periods');
    $routes->post('cargarModalPeriod',                     'Payroll::cargarModalPeriod');
    $routes->post('save_period_weeks',                     'Payroll::save_period_weeks');
    $routes->post('approve_period',                        'Payroll::approve_period');
    $routes->post('assign_task_periods',                   'Payroll::assign_task_periods');
    $routes->get('cppSettings',                            'Payroll::cppSettings');
    $routes->post('cargarModalCppSettings',                'Payroll::cargarModalCppSettings');
    $routes->post('save_cpp_settings',                     'Payroll::save_cpp_settings');
    $routes->get('eiSettings',                             'Payroll::eiSettings');
    $routes->post('cargarModalEiSettings',                 'Payroll::cargarModalEiSettings');
    $routes->post('save_ei_settings',                      'Payroll::save_ei_settings');
    $routes->get('taxTables',                              'Payroll::taxTables');
    $routes->post('cargarModalTaxTable',                   'Payroll::cargarModalTaxTable');
    $routes->post('save_tax_table',                        'Payroll::save_tax_table');
    $routes->get('taxTableCsv/(:num)/(:alpha)',            'Payroll::taxTableCsv/$1/$2');
    $routes->get('payrollSearchForm',                      'Payroll::payrollSearchForm');
    $routes->post('payrollSearchForm',                     'Payroll::payrollSearchForm');
    $routes->get('payrollSearchForm/(:any)/(:any)/(:any)', 'Payroll::payrollSearchForm/$1/$2/$3');
    $routes->get('payrollSearchForm/(:any)/(:any)',        'Payroll::payrollSearchForm/$1/$2');
    $routes->get('payrollSearchForm/(:any)',               'Payroll::payrollSearchForm/$1');
    $routes->post('save_paystub',                          'Payroll::save_paystub');
    $routes->get('bonusPaystub/(:num)/(:num)/(:num)',      'Payroll::bonusPaystub/$1/$2/$3');
    $routes->post('save_bonus_paystub',                    'Payroll::save_bonus_paystub');
    $routes->post('delete_bonus_paystub',                  'Payroll::delete_bonus_paystub');
    $routes->post('calculateCpp',                          'Payroll::calculateCpp');

    $routes->get('payroll_check',                          'Payroll::payroll_check');
    $routes->get('generaPaystubPDF/(:num)',                'Payroll::generaPaystubPDF/$1');
    $routes->post('employeeList',                          'Payroll::employeeList');
    $routes->post('periodList',                            'Payroll::periodList');
    $routes->get('hours_payroll_check',                    'Payroll::hours_payroll_check');
    $routes->post('cargarModalJobCode',                    'Payroll::cargarModalJobCode');
    $routes->post('updateTaskWithWO',                      'Payroll::updateTaskWithWO');

    $routes->get('reverse-geocode',                       'Payroll::reverseGeocode');

    $routes->match(['GET', 'POST'], 'reviewPaystubs',      'Payroll::reviewPaystubs');
    $routes->match(['GET', 'POST'], 'reviewYearly',        'Payroll::reviewYearly');
    $routes->get('remittance',                             'Payroll::remittance');
    $routes->get('remittancePDF/(:num)',                   'Payroll::remittancePDF/$1');
    $routes->get('t4',                                     'Payroll::t4');
    $routes->get('t4PDF',                                  'Payroll::t4PDF');
    $routes->get('t4XLS',                                  'Payroll::t4XLS');
    $routes->post('cargarModalT4Employee',                 'Payroll::cargarModalT4Employee');
    $routes->post('save_t4_employee',                      'Payroll::save_t4_employee');
    $routes->get('bankTime',                               'Payroll::bankTime');
    $routes->get('bankTimeHistory/(:num)',                 'Payroll::bankTimeHistory/$1');
    $routes->get('myBankTime',                             'Payroll::myBankTime');
    $routes->get('myPaystubs',                             'Payroll::myPaystubs');
    $routes->get('myT4PDF/(:num)',                         'Payroll::myT4PDF/$1');
    $routes->post('cargarModalBankTime',                   'Payroll::cargarModalBankTime');
    $routes->post('save_bank_time',                        'Payroll::save_bank_time');
    $routes->match(['GET', 'POST'], 'payrollSearchTimeSheet',                      'Payroll::payrollSearchTimeSheet');
    $routes->match(['GET', 'POST'], 'payrollSearchTimeSheet/(:any)/(:any)',        'Payroll::payrollSearchTimeSheet/$1/$2');
});

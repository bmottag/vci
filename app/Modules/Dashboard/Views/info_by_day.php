<style>
.panel-heading {
    overflow: hidden;
    position: relative;
    z-index: 102; /* Asegura que esté por encima de la tabla */
    background: white; /* Para evitar transparencia */
}

    .table-container {
        /* Altura relativa a la pantalla (antes 700px fijos): al bajar con el scroll,
           el encabezado del panel + la tabla ocupan toda la ventana sin dejar
           espacio vacío debajo. 60px = encabezado del panel + margen inferior */
        max-height: calc(100vh - 60px);
        overflow: auto; /* Scroll vertical y horizontal cuando hay muchas W.O. */
        border: 1px solid #ddd;
        position: relative;
        background: white;
        /* Sin padding: las columnas sticky se pegan al borde interno del padding
           y en esa franja se veia el contenido pasando al hacer scroll */
        padding: 0;
    }

    /* DataTables (Bootstrap 3) envuelve la tabla en .row > .col-sm-12, cuyo padding
       deja la misma franja; se quita solo ahi. Buscador e info conservan su padding */
    .table-container .dataTables_wrapper > .row {
        margin-left: 0;
        margin-right: 0;
    }

    .table-container .dataTables_wrapper > .row > .col-sm-12 {
        padding-left: 0;
        padding-right: 0;
    }

    .table-container .table {
        margin-bottom: 0;
    }

    /* Fijar el encabezado de la tabla */
    .table-container thead {
        position: sticky;
        top: 0;
        background: white;
        z-index: 101;
    }

    /* Opcional: Agregar sombra para mayor visibilidad del encabezado */
    .table-container thead th {
        box-shadow: 0 2px 2px rgba(0, 0, 0, 0.1);
    }

    /* Payroll: ancho mínimo por columna para que la tabla crezca y haga scroll horizontal */
    #dataTablesPayroll {
        width: auto !important;
        min-width: 100%;
    }

    #dataTablesPayroll th,
    #dataTablesPayroll td {
        min-width: 130px;
    }

    /* Fijar la columna Employee al hacer scroll horizontal */
    #dataTablesPayroll th:first-child,
    #dataTablesPayroll td:first-child {
        min-width: 200px;
        position: sticky;
        left: 0;
        background: white;
        z-index: 100;
    }

    /* Fijar Hours Worked at Project Start/Finish junto a Employee.
       left inicial = min-width de Employee (200px) y de Start (130px);
       ajustarColumnasFijasPayroll() lo recalcula con los anchos reales */
    #dataTablesPayroll .col-fixed-start,
    #dataTablesPayroll .col-fixed-finish {
        position: sticky;
        background: white;
        z-index: 100;
    }

    #dataTablesPayroll .col-fixed-start {
        left: 200px;
    }

    #dataTablesPayroll .col-fixed-finish {
        left: 330px;
        box-shadow: 2px 0 2px rgba(0, 0, 0, 0.1);
    }

    /* Fijar Payroll Working Hours y Total W.O. Hours a la derecha.
       Ancho fijo para que el offset (right) de Payroll coincida con el ancho de Total */
    #dataTablesPayroll .col-fixed-payroll,
    #dataTablesPayroll .col-fixed-total {
        position: sticky;
        background: white;
        z-index: 100;
    }

    #dataTablesPayroll .col-fixed-total {
        right: 0;
        width: 170px;
        min-width: 170px;
        max-width: 170px;
    }

    /* right: 170px es el valor inicial; ajustarColumnasFijasPayroll() lo recalcula con el
       ancho real de Total (en tablas auto el navegador ignora max-width y Total puede
       quedar mas ancha, tapando el encabezado de Payroll mientras ambas estan fijas) */
    #dataTablesPayroll .col-fixed-payroll {
        right: 170px;
        width: 150px;
        min-width: 150px;
        max-width: 150px;
        box-shadow: -2px 0 2px rgba(0, 0, 0, 0.1);
    }

    /* Columnas fijas: mantener el rayado y el hover de las filas */
    #dataTablesPayroll tbody tr:nth-of-type(odd) > td:first-child,
    #dataTablesPayroll tbody tr:nth-of-type(odd) > td.col-fixed-start,
    #dataTablesPayroll tbody tr:nth-of-type(odd) > td.col-fixed-finish,
    #dataTablesPayroll tbody tr:nth-of-type(odd) > td.col-fixed-payroll,
    #dataTablesPayroll tbody tr:nth-of-type(odd) > td.col-fixed-total {
        background: #f9f9f9;
    }

    #dataTablesPayroll tbody tr:hover > td:first-child,
    #dataTablesPayroll tbody tr:hover > td.col-fixed-start,
    #dataTablesPayroll tbody tr:hover > td.col-fixed-finish,
    #dataTablesPayroll tbody tr:hover > td.col-fixed-payroll,
    #dataTablesPayroll tbody tr:hover > td.col-fixed-total {
        background: #f5f5f5;
    }

    /* Total W.O. Hours comparado con Payroll Working Hours
       (selector mas especifico que el rayado/hover para que el color no se pierda) */
    #dataTablesPayroll tbody tr > td.col-fixed-total.total-match {
        background: #dff0d8;
    }

    #dataTablesPayroll tbody tr > td.col-fixed-total.total-payroll-over {
        background: #f2dede;
    }

    #dataTablesPayroll tbody tr > td.col-fixed-total.total-wo-over {
        background: #fcf8e3;
    }

    /* Encabezado W.O.: descripcion del job en maximo 2 lineas */
    #dataTablesPayroll .wo-header-job {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        font-weight: normal;
        color: #777;
    }

    /* Columnas de Force Account: fondo naranja suave para distinguirlas de las W.O. */
    #dataTablesPayroll th.fa-header {
        background: #fcf3e6;
    }

    #dataTablesPayroll td.wo-hours {
        font-weight: bold;
    }

    #dataTablesPayroll td.wo-hours-empty {
        color: #ccc;
    }

    #dataTablesPayroll .text-small-muted {
        font-size: 11px;
        color: #777;
    }

    /* Celda Employee: nombre y boton Edit / etiqueta Paid en la misma linea */
    #dataTablesPayroll .employee-header {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 6px;
        margin-bottom: 3px;
    }

    #dataTablesPayroll .employee-header .btn,
    #dataTablesPayroll .employee-header .label {
        flex-shrink: 0;
    }

    /* Task Description / Observation: maximo 2 lineas, texto completo en el tooltip */
    #dataTablesPayroll .text-clamp-2 {
        display: -webkit-box;
        -webkit-line-clamp: 2;
        line-clamp: 2;
        -webkit-box-orient: vertical;
        overflow: hidden;
        cursor: help;
    }
</style>


<div id="page-wrapper">
    <br>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-danger">
                <div class="panel-heading">
                    <a class="btn btn-danger btn-xs" href=" <?php echo base_url('dashboard/calendar'); ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Back to the Calendar</a>
                    <a class="btn btn-danger btn-xs" href=" <?php echo base_url("dashboard/info_by_day/all/" . $fecha) ; ?> "><span class="glyphicon glyphicon glyphicon-chevron-right" aria-hidden="true"></span> View all the Information for the selected day</a> <br>
                    <i class="fa fa-bell fa-fw"></i> <strong>SUMMARY</strong> - <?php echo date('F j, Y', strtotime($fecha)); ?>
                </div>
            </div>
        </div>
    </div>

    <?php
        if (isset($planningInfo) && $planningInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <i class="fa fa-list fa-fw"></i> <strong>PLANNING RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>
                <div class="panel-body">

                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataPlanning">
                        <thead>
                            <tr>
                                <th width='20%'>Job Code/Name</th>
                                <th width='60%'>Observation</th>
                                <th width='20%'>Message</th>
                            </tr>
                        </thead>
                        <tbody>

                        <?php foreach ($planningInfo as $lista): ?>
                            <tr>
                                <td><?= esc($lista['job_description']) ?></td>
                                <td><?= esc($lista['observation']) ?></td>
                                <td>
                                <?php
                                $mensaje = "";

                                if (!empty($lista['workers'])) {
                                    foreach ($lista['workers'] as $worker) :

                                        $mensaje .= $worker['site_text'];
                                        $mensaje .= esc($worker['hora']);

                                        $mensaje .= "<br><b>" . esc($worker['name']) . "</b>";

                                        if (!empty($worker['description'])) {
                                            $mensaje .= "<br>" . esc($worker['description']);
                                        }

                                        if (!empty($worker['vehicles']['unit_description'] ?? null)) {
                                            $mensaje .= "<br>" . $worker['vehicles']['unit_description'];
                                        }                                       

                                        if ($worker['safety'] == 1) {
                                            $mensaje .= "<br>Do FLHA";
                                        } elseif ($worker['safety'] == 2) {
                                            $mensaje .= "<br>Do IHSR";
                                        }
                                        $mensaje .= $worker['confirmation'] == 1 ? "<p class='text-success'><b>Confirmed?</b> Yes</p>" : "<p class='text-danger'><b>Confirmed?</b> No</p>";
                                    endforeach;
                                }

                                echo $mensaje;

                                echo "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($workOrderInfo) && $workOrderInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-success">
                <div class="panel-heading">
                    <i class="fa fa-money fa-fw"></i> <strong>WORK ORDER RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>

                <div class="panel-body">
                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataPlanning">
                        <thead>
                            <tr>
                                <th width='10%' class='text-center'>Work Order #</th>
                                <th width='20%'>Job Code/Name</th>
                                <th width='15%'>Supervisor</th>
                                <th width='30%'>Task Description</th>
                                <th width='25%'>Last Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($workOrderInfo as $lista) :
                                switch ($lista['state']) {
                                    case 0:
                                        $valor = 'On Field';
                                        $clase = "text-danger";
                                        $icono = "fa-thumb-tack";
                                        break;
                                    case 1:
                                        $valor = 'In Progress';
                                        $clase = "text-warning";
                                        $icono = "fa-refresh";
                                        break;
                                    case 2:
                                        $valor = 'Revised';
                                        $clase = "text-primary";
                                        $icono = "fa-check";
                                        break;
                                    case 3:
                                        $valor = 'Send to the Client';
                                        $clase = "text-success";
                                        $icono = "fa-envelope-o";
                                        break;
                                    case 4:
                                        $valor = 'Closed';
                                        $clase = "text-danger";
                                        $icono = "fa-power-off";
                                        break;
                                    case 5:
                                        $valor = 'Accounting';
                                        $clase = "text-warning";
                                        $icono = "fa-list-alt";
                                        break;
                                }

                                echo "<tr>";
                                echo "<td class='text-center'>";
                                echo "<a href='" . base_url('workorders/add_workorder/' . $lista['id_workorder']) . "' target='_blanck'>" . $lista['id_workorder'] . "</a>";
                                echo '<p class="' . $clase . '"><i class="fa ' . $icono . ' fa-fw"></i>' . $valor . '</p>';
                                echo "<a href='" . base_url('workorders/generaWorkOrderPDF/' . $lista['id_workorder']) . "' target='_blanck'><img src='" . base_url('images/pdf.png') . "' ></a>";
                                echo '</td>';
                                echo "<td >" . esc($lista['job_description']) . "</td>";
                                echo '<td>' . esc($lista['name']) . '</td>';
                                echo "<td>" . esc($lista['observation']) . "</td>";
                                echo "<td>" . esc($lista['last_message']) . "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($forceAccountInfo) && $forceAccountInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <i class="fa fa-money fa-fw"></i> <strong>FORCE ACCOUNTS RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>

                <div class="panel-body">
                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataPlanning">
                        <thead>
                            <tr>
                                <th width='10%' class='text-center'>Force Account #</th>
                                <th width='20%'>Job Code/Name</th>
                                <th width='15%'>Supervisor</th>
                                <th width='30%'>Task Description</th>
                                <th width='25%'>Last Message</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($forceAccountInfo as $lista) :
                                switch ($lista['state']) {
                                    case 0:
                                        $valor = 'On Field';
                                        $clase = "text-danger";
                                        $icono = "fa-thumb-tack";
                                        break;
                                    case 1:
                                        $valor = 'In Progress';
                                        $clase = "text-warning";
                                        $icono = "fa-refresh";
                                        break;
                                    case 2:
                                        $valor = 'Revised';
                                        $clase = "text-primary";
                                        $icono = "fa-check";
                                        break;
                                    case 3:
                                        $valor = 'Send to the Client';
                                        $clase = "text-success";
                                        $icono = "fa-envelope-o";
                                        break;
                                    case 4:
                                        $valor = 'Closed';
                                        $clase = "text-danger";
                                        $icono = "fa-power-off";
                                        break;
                                    case 5:
                                        $valor = 'Accounting';
                                        $clase = "text-warning";
                                        $icono = "fa-list-alt";
                                        break;
                                }

                                echo "<tr>";
                                echo "<td class='text-center'>";
                                echo "<a href='" . base_url('forceaccount/add_forceaccount/' . $lista['id_forceaccount']) . "' target='_blanck'>" . $lista['id_forceaccount'] . "</a>";
                                echo '<p class="' . $clase . '"><i class="fa ' . $icono . ' fa-fw"></i>' . $valor . '</p>';
                                echo "<a href='" . base_url('forceaccount/generaForceAccountPDF/' . $lista['id_forceaccount']) . "' target='_blanck'><img src='" . base_url('images/pdf.png') . "' ></a>";
                                echo '</td>';
                                echo "<td >" . esc($lista['job_description']) . "</td>";
                                echo '<td>' . esc($lista['name']) . '</td>';
                                echo "<td>" . esc($lista['observation']) . "</td>";
                                echo "<td>" . esc($lista['last_message']) . "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($payrollInfo) && $payrollInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-primary">
                <div class="panel-heading">
                    <i class="fa fa-book fa-fw"></i> <strong>PAYROLL RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>
                <div class="panel-body table-container">
                    <table class="table table-striped table-bordered table-hover small" id="dataTablesPayroll">
                        <thead>
                            <tr>
                                <th>Employee</th>
                                <th class="text-center col-fixed-start">Hours Worked at Project Start</th>
                                <th class="text-center col-fixed-finish">Hours Worked at Project Finish</th>

                                <?php 
                                    if (isset($workOrderCheck) && $workOrderCheck) {
                                        foreach ($workOrderCheck as $wo) : 
                                ?>
                                        <th class='text-center' title='<?= esc($wo['job_description']) ?>'>
                                            <a target='_blanck' href='<?= base_url('workorders/add_workorder/' . $wo['id_workorder']) ?>'>W.O. # <?= $wo['id_workorder'] ?></a>
                                            <div class='wo-header-job'><?= esc($wo['job_description']) ?></div>
                                        </th>
                                <?php
                                        endforeach;
                                    }

                                    if (!empty($forceAccountCheck)) {
                                        foreach ($forceAccountCheck as $fa) :
                                ?>
                                        <th class='text-center fa-header' title='<?= esc($fa['job_description']) ?>'>
                                            <a target='_blanck' href='<?= base_url('forceaccount/add_forceaccount/' . $fa['id_forceaccount']) ?>'>F.A. # <?= $fa['id_forceaccount'] ?></a>
                                            <div class='wo-header-job'><?= esc($fa['job_description']) ?></div>
                                        </th>
                                <?php
                                        endforeach;
                                    }
                                ?>
                                <th class="text-center col-fixed-payroll">Payroll Working Hours</th>
                                <th class='text-center col-fixed-total'>Total W.O. <?= !empty($forceAccountCheck) ? '+ F.A. ' : '' ?>Hours</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($payrollInfo as $lista) :
                                $hoursStart = ($lista['finish'] == "0000-00-00 00:00:00" || $lista['hours_start_project'] == 0) ? "" : $lista['hours_start_project'] . " hours";
                                $hoursFinish = ($lista['finish'] == "0000-00-00 00:00:00" || $lista['hours_end_project'] == 0) ? "" : $lista['hours_end_project'] . " hours";

                                $hidden_start = 'hidden';//($lista['finish'] == "0000-00-00 00:00:00" || ($lista['wo_start_project'] != null || $lista['fk_id_job'] == $lista['fk_id_job_finish'])) ? 'hidden' : ' ';
                                $hidden_finished = 'hidden';//($lista['finish'] == "0000-00-00 00:00:00" || ($lista['wo_end_project'] != null || $lista['fk_id_job'] == $lista['fk_id_job_finish'])) ? 'hidden' : ' ';
                                $hidden_total = 'hidden';//(empty($lista['wo_start_project']) && empty($lista['wo_end_project']) && $lista['fk_id_job'] == $lista['fk_id_job_finish']) ? '' : 'hidden';

                                $hidden_edit = 'hidden';//($lista['finish'] == "0000-00-00 00:00:00" || $lista['fk_id_job'] == $lista['fk_id_job_finish']) ? 'hidden' : ' ';

                                $workingHours = $lista['finish'] == "0000-00-00 00:00:00"?"": calculate_time_difference_in_hours($lista['start'], $lista['finish']);
                                $workingHoursHM = $lista['finish'] == "0000-00-00 00:00:00"?"": working_hours_in_hours_format($lista['start'], $lista['finish']);

                                $start = date('M j, Y - G:i:s', strtotime($lista['start']));
                                $finish = $lista['finish'] == "0000-00-00 00:00:00"?"":date('M j, Y - G:i:s', strtotime($lista['finish']));
                                
                                $hours_start = ($lista['wo_start_project'] != null || $lista['fk_id_job'] == $lista['fk_id_job_finish']) 
                                    ? $start 
                                    : $start . "<p class='text-danger'><b>" . $hoursStart . "</b></p>";

                                $hours_finished = ($lista['wo_end_project'] != null || $lista['fk_id_job'] == $lista['fk_id_job_finish']) 
                                    ? $finish 
                                    : $finish . "<p class='text-danger'><b>" . $hoursFinish . "</b></p>";


                                $text_start = ($lista['finish'] != "0000-00-00 00:00:00" && $lista['fk_id_job'] != $lista['fk_id_job_finish']) 
                                    ? "<p class='text-danger'><b>Job Code/Name: " . $lista['job_start'] . "</b></p>" 
                                    : "";

                                $text_finished = ($lista['finish'] != "0000-00-00 00:00:00" && $lista['fk_id_job'] != $lista['fk_id_job_finish']) 
                                    ? "<p class='text-danger'><b>Job Code/Name: " . $lista['job_finish'] . "</b></p>"
                                    : "";
                                
                                $textSameJob = $lista['fk_id_job'] == $lista['fk_id_job_finish'] 
                                    ? "<div class='text-small-muted'>Job Code/Name: " . esc($lista['job_start']) . "</div>"
                                    :' ';

                                echo "<tr>";
                                $employeeName = esc($lista['first_name'] . " " . $lista['last_name']);
                                echo "<td data-order='" . $employeeName . "'>";
                                echo "<div class='employee-header'><b>" . $employeeName . "</b>";
                                /**
                                 * Opcion de editar horas para  SUPER ADMIN
                                 */
                                $userRol = session()->get('rol');
                                if ($userRol == ID_ROL_SUPER_ADMIN || $userRol == ID_ROL_ACCOUNTING) {
                                    //si no se han pagado entonces se pueden editar
                                    if ($lista['period_status'] == 1) {
                            ?>
                                        <button type="button" class="btn btn-info btn-xs general_hours_modal" data-toggle="modal" data-target="#modalHoursGeneral" id="<?php echo $lista['id_task']; ?>" title="Edit Hours">
                                            Edit <span class="glyphicon glyphicon-edit" aria-hidden="true"></span>
                                        </button>
                                    <?php
                                    } else {
                                    ?>
                                        <span class="label label-danger" title="These hours have already been paid, they cannot be edited.">
                                            <i class="fa fa-lock"></i> Paid
                                        </span>
                            <?php
                                    }
                                }
                                echo "</div>";
                                // Descripcion y observacion en maximo 2 lineas; el texto completo queda en el tooltip
                                echo $lista['task_description'] ? "<div class='text-small-muted text-clamp-2' title='" . esc($lista['task_description'], 'attr') . "'><b>Task Description:</b> " . esc($lista['task_description']) . "</div>" : '';
                                echo $lista['observation'] ? "<div class='text-small-muted text-clamp-2' title='" . esc($lista['observation'], 'attr') . "'><b>Observation:</b> " . esc($lista['observation']) . "</div>" : '';
                                echo "</td>";
                                echo "<td class='text-center col-fixed-start'>" . $hours_start . $text_start;
                                echo "<button type='button' class='btn btn-danger btn-sm " . $hidden_start . "' data-toggle='modal' id='btnAssign_" . $lista["id_task"] . "' time='start'>Assign to a W.O.</button>";
                                echo "</td>";

                                echo "<td class='text-center col-fixed-finish'>" . $hours_finished . $text_finished;
                                echo "<button type='button' class='btn btn-danger btn-sm " . $hidden_finished . "' data-toggle='modal' id='btnAssign_" . $lista["id_task"] . "' time='end'>Assign to a W.O.</button>";
                                echo "</td>";

                                // Ahora recorremos todas las órdenes de trabajo y verificamos si el usuario tiene horas en esa WO
                                $sumWorkorders = 0;
                                if (!empty($workOrderCheck)):
                                    foreach ($workOrderCheck as $wo):

                                        $hoursWorked = $wo['hours_by_user'][$lista['fk_id_user']] ?? 0;
                                ?>

                                        <td class="text-center <?= $hoursWorked ? 'wo-hours' : 'wo-hours-empty' ?>">
                                            <?= convert_hours_minutes($hoursWorked) ?>
                                        </td>

                                <?php
                                        $sumWorkorders += $hoursWorked;

                                    endforeach;
                                endif;

                                // Force Accounts despues de las W.O.; sus horas tambien suman al total
                                if (!empty($forceAccountCheck)):
                                    foreach ($forceAccountCheck as $fa):

                                        $hoursWorked = $fa['hours_by_user'][$lista['fk_id_user']] ?? 0;
                                ?>

                                        <td class="text-center <?= $hoursWorked ? 'wo-hours' : 'wo-hours-empty' ?>">
                                            <?= convert_hours_minutes($hoursWorked) ?>
                                        </td>

                                <?php
                                        $sumWorkorders += $hoursWorked;

                                    endforeach;
                                endif;
                                // Color de la celda segun la diferencia entre horas de W.O. y de payroll
                                $tolerancia = 5 / 60; // 5 minutos en horas = 0.0833...
                                $totalClass = '';
                                if ($lista['finish'] != "0000-00-00 00:00:00") {
                                    if (abs($sumWorkorders - $lista['working_hours']) <= $tolerancia) {
                                        $totalClass = 'total-match';
                                    } elseif ($sumWorkorders < $lista['working_hours']) {
                                        $totalClass = 'total-payroll-over';
                                    } else {
                                        $totalClass = 'total-wo-over';
                                    }
                                }

                                echo "<td class='text-center col-fixed-payroll'>" . convert_hours_minutes($workingHours) . "<br><br>" . $workingHoursHM . $textSameJob . "</td>";

                                echo "<td class='text-center col-fixed-total " . $totalClass . "'>";
                                
                                echo "<p>" . convert_hours_minutes($sumWorkorders) . "</p>";
                                
                                echo "<button type='button' class='btn btn-info btn-xs job_hours_modal " . $hidden_edit . "' data-toggle='modal' data-target='#modal' id='" . $lista['id_task'] . "'>Edit <span class='glyphicon glyphicon-edit' aria-hidden='true'></button>";
                                if($sumWorkorders != $workingHours){
                                    echo "<button type='button' class='btn btn-danger btn-xs " . $hidden_total . "' data-toggle='modal' id='btnAssign_" . $lista["id_task"] . " ' time='total'>Assign to a W.O.</button><br><br>";
                                }

                                if (abs($sumWorkorders - $lista['working_hours']) > $tolerancia) {

                                    if ($sumWorkorders < $lista['working_hours']) {
                                        echo "<br><br><p class='text-danger'><b>Payroll hours exceeds W.O./F.A. hours.</b></p>";
                                    } elseif ($sumWorkorders > $lista['working_hours']) {
                                        echo "<br><br><p class='text-warning'><b>W.O./F.A. hours exceeds Payroll hours.</b></p>";
                                    }
                                }
                                
                                
                                echo "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($haulingInfo) && $haulingInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <i class="fa fa-truck fa-fw"></i> <strong>HAULING RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>

                <div class="panel-body">
                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataTables">
                        <thead>
                            <tr>
                                <th class='text-center'>#</th>
                                <th class='text-center'>Report done by</th>
                                <th class='text-center'>Download</th>
                                <th class='text-center'>Hauling done by</th>
                                <th class='text-center'>Truck - Unit Number</th>
                                <th class='text-center'>Truck Type</th>
                                <th class='text-center'>Material Type</th>
                                <th class='text-center'>From Site</th>
                                <th class='text-center'>To Site</th>
                                <th class='text-center'>Payment</th>
                                <th class='text-center'>Time In</th>
                                <th class='text-center'>Time Out</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($haulingInfo as $lista) :
                                echo "<tr>";
                                echo "<td class='text-center'>" . $lista['id_hauling'] . "</td>";
                                echo "<td>" . $lista['name'] . "</td>";
                                echo "<td class='text-center'>";
                            ?>
                                <a href='<?php echo base_url('report/generaHaulingPDF/x/x/x/x/' . $lista['id_hauling']); ?>' target="_blank"> <img src='<?php echo base_url('images/pdf.png'); ?>'></a>
                            <?php
                                echo "</td>";
                                echo "<td class='text-center'>" . $lista['company_name'] . "</td>";
                                echo "<td class='text-center'>" . $lista['unit_number'] . "</td>";
                                echo "<td>" . $lista['truck_type'] . "</td>";
                                echo "<td >" . $lista['material'] . "</td>";
                                echo "<td >" . $lista['site_from'] . "</td>";
                                echo "<td >" . $lista['site_to'] . "</td>";
                                echo "<td >" . $lista['payment'] . "</td>";
                                echo "<td class='text-center'>" . $lista['time_in'] . "</td>";
                                echo "<td class='text-center'>" . $lista['time_out'] . "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($safetyInfo) && $safetyInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-info">
                <div class="panel-heading">
                    <i class="fa fa-life-saver fa-fw"></i> <strong>FLHA RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>
                <div class="panel-body">

                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataTables">
                        <thead>
                            <tr>
                                <th class='text-center'>Job Code/Name</th>
                                <th class='text-center'>Meeting conducted by</th>
                                <th class='text-center'>Task(s) To Be Done</th>
                                <th class='text-center'>Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($safetyInfo as $lista) :
                                echo "<tr>";
                                echo "<td>" . $lista['job_description'] . "</td>";
                                echo "<td>" . $lista['name'] . "</td>";
                                echo "<td>" . $lista['work'] . "</td>";
                                echo "<td class='text-center'>";
                            ?>
                                <a href='<?php echo base_url('report/generaSafetyPDF/x/x/x/' . $lista['id_safety']); ?>' target="_blank"> <img src='<?php echo base_url('images/pdf.png'); ?>'></a>
                            <?php
                                echo "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

    <?php
        if (isset($toolBoxInfo) && $toolBoxInfo) {
    ?>
    <div class="row">
        <div class="col-lg-12">
            <div class="panel panel-warning">
                <div class="panel-heading">
                    <i class="fa fa-cube fa-fw"></i> <strong>IHSR RECORDS</strong> - <?php echo date('l, F j, Y', strtotime($fecha)); ?>
                </div>

                <div class="panel-body">
                    <table width="100%" class="table table-striped table-bordered table-hover" id="dataTables">
                        <thead>
                            <tr>
                                <th class='text-center'>Job Code/Name</th>
                                <th class='text-center'>Reported by</th>
                                <th class='text-center'>Activities of the Day</th>
                                <th class='text-center'>Employee Suggestions</th>
                                <th class='text-center'>Download</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($toolBoxInfo as $lista) :
                                echo "<tr>";
                                echo "<td>" . $lista['job_description'] . "</td>";
                                echo "<td>" . $lista['name'] . "</td>";
                                echo "<td>" . $lista['activities'] . "</td>";
                                echo "<td>" . $lista['suggestions'] . "</td>";
                                echo "<td class='text-center'>";
                            ?>
                                <a href='<?php echo base_url('jobs/generaTemplatePDF/' . $lista['id_tool_box']); ?>' target="_blank"><img src='<?php echo base_url('images/pdf.png'); ?>'></a>
                            <?php
                                echo "</td>";
                                echo "</tr>";
                            endforeach;
                            ?>
                        </tbody>
                    </table>

                </div>
            </div>
        </div>
    </div>
    <?php   } ?>

</div>

<!--INICIO Modal para adicionar WORKER -->
<div class="modal fade text-center" id="modalWorker" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content" id="tablaDatos">
            <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                <h4 class="modal-title" id="exampleModalLabel">Assign hours to a Work Order</h4>
            </div>
            <div class="modal-body">
                <h5 id="modalMessage"></h5> <!-- Mensaje que se mostrará -->
                <p id="time" hidden></p>
                <p id="taskId" hidden></p>
                <p id="workorderID" hidden></p>
            </div>
            <div class="modal-footer">
                <button type="button" id="btnModalAssign" class="btn btn-primary">Assign</button> <!-- Botón para asignar -->
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<!--FIN Modal para adicionar WORKER -->

<!--INICIO Modal cambio de hora-->
<div class="modal fade text-center" id="modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
    <div class="modal-dialog" role="document">
        <div class="modal-content" id="tablaHours">

        </div>
    </div>
</div>
<!--FIN Modal-->

<!--INICIO Modal cambio de hora-->
<div class="modal fade text-center" id="modalHoursGeneral" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">
	<div class="modal-dialog" role="document">
		<div class="modal-content" id="tablaHoursGeneral">

		</div>
	</div>
</div>
<!--FIN Modal-->

<link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
<script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
<!-- Tables -->
<script>
    $(document).ready(function() {
        $('#dataTables').DataTable({
            responsive: true,
            "ordering": false,
            paging: false,
            "searching": false,
            "pageLength": 25
        });

        $('#dataTablesPayroll').DataTable({
            autoWidth: false,
            "ordering": true,
            "order": [], // respeta el orden del servidor: empleado y fecha/hora de inicio
            paging: false
        });

        ajustarColumnasFijasPayroll();
        $(window).on('resize', ajustarColumnasFijasPayroll);
    });

    /**
     * Pega Payroll Working Hours justo a la izquierda de Total W.O. Hours usando el
     * ancho real de Total, para que una columna no tape a la otra. Igual con Start y
     * Finish a la derecha de Employee, usando el ancho real de las columnas anteriores.
     */
    function ajustarColumnasFijasPayroll() {
        var thEmployee = document.querySelector('#dataTablesPayroll thead th:first-child');
        var thStart = document.querySelector('#dataTablesPayroll thead th.col-fixed-start');
        if (thEmployee && thStart) {
            var anchoEmployee = thEmployee.getBoundingClientRect().width;
            var anchoStart = thStart.getBoundingClientRect().width;
            $('#dataTablesPayroll .col-fixed-start').css('left', anchoEmployee + 'px');
            $('#dataTablesPayroll .col-fixed-finish').css('left', (anchoEmployee + anchoStart) + 'px');
        }

        var thTotal = document.querySelector('#dataTablesPayroll thead th.col-fixed-total');
        if (!thTotal) {
            return;
        }
        var anchoTotal = thTotal.getBoundingClientRect().width;
        $('#dataTablesPayroll .col-fixed-payroll').css('right', anchoTotal + 'px');
    }

    $('[id^=btnAssign_]').click(function() {
        var taskId = $(this).attr('id').split('_')[1];
        var time = $(this).attr('time');

        $.ajax({
            type: 'POST',
            url: base_url + 'dashboard/modalListWo',
            data: {
                'taskId': taskId,
                'time': time
            },
            success: function(response) {

                if (response) {
                    $('#modalMessage').text('Assign hours to the W.O. #: ' + response.id_workorder);
                    $('#time').text(time);
                    $('#taskId').text(taskId);
                    $('#workorderID').text(response.id_workorder);
                    $('#btnModalAssign').show();
                } else {
                    $('#modalMessage').text("There is no W.O. for the date the employee worked and the Job Code used.");
                    $('#btnModalAssign').hide();
                }
                $('#modalWorker').modal('show');
            },
            error: function() {
                alert('Error al cargar los datos.');
            }
        });
    });

    // Manejo del botón "Asignar"
    $('#btnModalAssign').click(function() {
        var messageText = $('#modalMessage').text();
        var woID = $('#workorderID').text();
        var timeText = $('#time').text();
        var taskId = $('#taskId').text();

        $.ajax({
            type: 'POST',
            url: base_url + 'dashboard/assignHoursWo',
            data: {
                'taskId': taskId,
                'woID': woID,
                'time': timeText
            },
            success: function(response) {
                $('#modalWorker').modal('hide');
                window.location.reload();
            },
            error: function(xhr, status, error) {
                console.error(error);
                alert('Error al asignar horas: ' + xhr.status + ' - ' + xhr.statusText);
            }
        });
    });

    $(".general_hours_modal").click(function() {
        var oID = $(this).attr("id");
        $.ajax({
            type: 'POST',
            url: base_url + 'payroll/cargarModalHours',
            data: {
                'idTask': oID
            },
            cache: false,
            success: function(data) {
                $('#tablaHoursGeneral').html(data);
            }
        });
    });

    $(".job_hours_modal").click(function() {
        var oID = $(this).attr("id");
        $.ajax({
            type: 'POST',
            url: base_url + 'payroll/cargarModalJobCode',
            data: {
                'idTask': oID
            },
            cache: false,
            success: function(data) {
                $('#tablaHours').html(data);
            }
        });
    });


</script>
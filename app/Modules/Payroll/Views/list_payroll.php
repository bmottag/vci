<?php include __DIR__ . '/paystub_styles.php'; ?>

<div id="page-wrapper">
	<br>

	<?php if (session()->getFlashdata('retornoExito')): ?>
		<div class="alert alert-success">
			<span class="glyphicon glyphicon-ok" aria-hidden="true"></span>
			<?= session()->getFlashdata('retornoExito') ?>
		</div>
	<?php endif; ?>

	<?php if (session()->getFlashdata('retornoError')): ?>
		<div class="alert alert-danger">
			<span class="glyphicon glyphicon-exclamation-sign" aria-hidden="true"></span>
			<?= session()->getFlashdata('retornoError') ?>
		</div>
	<?php endif; ?>

	<?php include __DIR__ . '/add_task_button.php'; ?>

	<?php
		if(!$info){
	?>
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-violeta">
				<div class="panel-heading">
					<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
						<div>
							<a class="btn btn-violeta btn-xs" href=" <?php echo base_url().'payroll/payrollSearchForm'; ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a> 
							<i class="fa fa-clock-o fa-fw"></i> <b>PAYROLL REPORT</b>
						</div>
						<?php include __DIR__ . '/period_badge.php'; ?>
					</div>
				</div>

				<div class="panel-body">
					<div class="alert alert-danger">
						No data was found matching your criteria. 
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
		}else{

			function timeToSeconds($time) {
				$parts = explode(':', $time);
				return ($parts[0] * 3600) + ($parts[1] * 60);
			}
			
			function secondsToTime($seconds) {
				$hours = floor($seconds / 3600);
				$minutes = floor(($seconds / 60) % 60);
				return sprintf('%02d:%02d', $hours, $minutes);
			}
			
			function secondsToFractionHours($seconds) {
				$hours = floor($seconds / 3600);
				$minutes = floor(($seconds / 60) % 60);
				return $hours + ($minutes / 60);
			}

			foreach ($info as $lista):
				$arrParam = array("idUser" => $lista['fk_id_user']);
				$infoUser = $generalModel->get_user($arrParam);
				$employeeName = $infoUser[0]["first_name"] . ' ' . $infoUser[0]["last_name"];
				$employeeHourRate = $infoUser[0]["employee_rate"];
				$employeeType = $infoUser[0]["employee_type"];
				$bankTime = $infoUser[0]["bank_time"];
				$idPeriod = $infoPeriod[0]["id_period"];
				//buscar por usuario y por periodo las horas de cada semana
				$arrParam = array(
					"idUser" => $lista['fk_id_user'],
					"idPeriod" => $idPeriod,
					"weakNumber" => 1
				);
				$infoPayrollUser1 = $generalModel->get_task_by_period($arrParam);

				$arrParam = array(
					"idUser" => $lista['fk_id_user'],
					"idPeriod" => $idPeriod,
					"weakNumber" => 2
				);
				$infoPayrollUser2 = $generalModel->get_task_by_period($arrParam);

				//buscar por perido y por usuario si ya tiene guardado el paystub
				$arrParam = array(
					"idEmployee" => $lista['fk_id_user'],
					"idPeriod" => $idPeriod,
					"paystubType" => PAYSTUB_REGULAR
				);
				$infoPaystub = $generalModel->get_paystub_by_period($arrParam);

				//si ya se guardo el paystub entonces tomo esos valores 
				//en borrador (commit 2) se puede elegir el rate y tipo actuales del empleado con ?useCurrent=<idUser>
				$currentHourRate = $employeeHourRate;
				$currentType = $employeeType;
				$draftChanged = false;
				$usingCurrent = false;
				if($infoPaystub){
					$isDraft = $infoPaystub[0]["commit"] != 1;
					$draftChanged = $isDraft && ((float)$infoPaystub[0]["employee_rate_paystub"] != (float)$currentHourRate || $infoPaystub[0]["employee_type_paystub"] != $currentType);
					$usingCurrent = $draftChanged && ($useCurrentFor ?? 0) == $lista['fk_id_user'];
					if(!$usingCurrent){
						$employeeHourRate = $infoPaystub[0]["employee_rate_paystub"];
						$employeeType = $infoPaystub[0]["employee_type_paystub"];
					}
				}
				$pageUrl = base_url('payroll/payrollSearchForm/' . $contractType . '/' . $idPeriod . '/' . $lista['fk_id_user']);

				//buscar el total de valores por año y usuario
				$arrParam = array(
					"idUser" => $lista['fk_id_user'],
					"year" => $infoPeriod[0]['year_period']
				);
				$infoTotalYear = $generalModel->get_total_yearly($arrParam);

				//si hay registro envio el id del registro
				$idTotalYear = $infoTotalYear?$infoTotalYear[0]['id_total_yearly']:'';

	?>
	<div class="row">
		<div class="col-lg-12">
			<div class="panel panel-violeta">
				<div class="panel-heading">
					<div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
						<div>
							<a class="btn btn-violeta btn-xs" href=" <?php echo base_url().'payroll/payrollSearchForm'; ?> "><span class="glyphicon glyphicon glyphicon-chevron-left" aria-hidden="true"></span> Go back </a> 
							<i class="fa fa-clock-o fa-fw"></i> <b>PAYROLL REPORT</b>
						</div>
						<?php include __DIR__ . '/period_badge.php'; ?>
					</div>
				</div>

				<div class="panel-body">
					<div class="alert alert-default">
						<h2><i class="fa fa-user"></i> <b>Employee: </b> <?php echo $employeeName; ?>
							<br><small><b>Hour rate: </b>$ <?php echo $employeeHourRate; ?></small>
							<br><small><b>Type: </b><?php echo $type = $employeeType==1?'Field':'Admin'; ?></small>
							<br><small><b>Is using Bank Time: </b><?php echo $bankTime==1?'Active':'Inactive'; ?>
							<?php if($bankTime==1){ ?>
								<a class="btn btn-info btn-xs" href="<?php echo base_url('payroll/bankTimeHistory/' . $lista['fk_id_user']); ?>" target="_blank" rel="noopener">
									<i class="fa fa-university"></i> Bank Time history
								</a>
							<?php } ?></small>
						</h2>
						<?php include __DIR__ . '/paystub_draft_rate_alert.php'; ?>
					</div>
					<table width="100%" class="table table-hover" id="dataTables">
						<thead>
							<tr>
								<th class='text-center'>Date & Time - Start</th>
								<th class='text-center'>Date & Time - Finish</th>
								<th class='text-right'>Time Worked <small>(HH:MM)<small></th>
								<th class='text-right'>Time Regular <small>(HH:MM)<small></th>
								<th class='text-right'>Daily Overtime <small>(HH:MM)<small></th>
							</tr>
						</thead>
						<tbody>							
						<?php
							$totalHours1 = 0;
							$totalHours2 = 0;
							$actualRegularHours1 = 0;
							$actualOvertimeHours1 = 0;
							$actualRegularHours2 = 0;
							$actualOvertimeHours2 = 0;
							$hoursTotalFraction1 = 0;
							$hoursTotalFraction2 = 0;
							//explicacion de como salen las horas regulares y overtime de cada semana (se muestra antes del CUT-OFF)
							$weekNotes = [];
							$weekNote = function ($week, $worked, $dailyOvertime, $weeklyOvertime, $regular, $overtime) {
								$f = fn($n) => number_format($n, 3);
								if ($weeklyOvertime > $dailyOvertime) {
									$rule = "the hours above 44 for the week ({$f($weeklyOvertime)}) are more than the daily overtime ({$f($dailyOvertime)}), so the weekly rule is used";
								} else {
									$rule = "the daily overtime ({$f($dailyOvertime)}) is equal to or more than the hours above 44 for the week ({$f($weeklyOvertime)}), so the daily totals are used";
								}
								return "<b>{$week}:</b> {$f($worked)} h worked; {$rule}: <b>{$f($regular)}</b> regular + <b>{$f($overtime)}</b> overtime.";
							};
							if($infoPayrollUser1)
							{
								echo "<tr><td class='text-left' colspan='6'>";
								echo "<p class='text-danger'><b>First Week: " . $infoPayrollUser1[0]["period_weak"] . "</b></p>";
								echo "</td></tr>";
								$totalRegular1 = 0;
								$totalOvertime1 = 0;
								$totalRegularWeek = 0;
								foreach ($infoPayrollUser1 as $lista):
									echo "<tr>";							
									echo "<td class='text-center'>" . $lista['start'] . "</td>";
									echo "<td class='text-center'>" . $lista['finish'] . "</td>";
									echo "<td class='text-right'>" . substr($lista['working_hours_new'], 0, 5) . "</td>";
									echo "<td class='text-right'>" . substr($lista['regular_hours_new'], 0, 5) . "</td>";
									echo "<td class='text-right'>" . substr($lista['overtime_hours_new'], 0, 5) . "</td>";
									echo "</tr>";
									if (!empty($lista['working_hours_new'])) {
										$totalHours1 += timeToSeconds($lista['working_hours_new']);
									}
									if (!empty($lista['regular_hours_new'])) {
										$totalRegular1 += timeToSeconds($lista['regular_hours_new']);
									}
									if (!empty($lista['overtime_hours_new'])) {
										$totalOvertime1 += timeToSeconds($lista['overtime_hours_new']);
									}
								endforeach;
								
								$hoursTotal1 = floor($totalHours1 / 3600);
								$minsTotal1 = floor(($totalHours1 / 60) % 60);

								$hoursRegular1 = floor($totalRegular1 / 3600);
								$minsRegular1 = floor(($totalRegular1 / 60) % 60);

								$hoursOvertime1 = floor($totalOvertime1 / 3600);
								$minsOvertime1 = floor(($totalOvertime1 / 60) % 60);								

								//los paso a fraccion de horas
								$hoursTotalFraction1 = secondsToFractionHours($totalHours1);
								$hoursRegularFraction1 = secondsToFractionHours($totalRegular1);
								$hoursOvertimeFraction1 = secondsToFractionHours($totalOvertime1);
								echo "<tr><td></td><td></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursTotal1, $minsTotal1) . "</strong>(hh:mm)<br><strong>Total Weekly Hours:<br>" . round($hoursTotalFraction1, 3) . " hours</strong></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursRegular1, $minsRegular1) . "</strong>(hh:mm)<br><strong>Total Daily Regular Hours Per Week:<br>" . round($hoursRegularFraction1, 3) . " hours</strong></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursOvertime1, $minsOvertime1) . "</strong>(hh:mm)<br><strong>Total Daily Overtime Per Week:<br>" . round($hoursOvertimeFraction1, 3) . " hours</strong></td>";
								echo "</tr>";

								/** 
								 ** Reviso si se paso de 44 horas para la semana
								 **/
								$totalRegularWeek = $hoursTotalFraction1 > 44 ? 44 : $hoursTotalFraction1;
								$weeklyOvertime = $hoursTotalFraction1 > 44 ? $hoursTotalFraction1 - 44 : 0;

								echo "<tr><td></td><td></td><td></td>";
								echo "<td class='text-right'><strong>Total regular hours for the week:<br>" . round($totalRegularWeek, 3) . "</strong></td>";
								echo "<td class='text-right'><strong>Weekly Overtime Hours:<br>" . round($weeklyOvertime, 3) . "</strong></td>";
								echo "</tr>";

								$actualRegularHours1 = $weeklyOvertime > $hoursOvertimeFraction1 ? $totalRegularWeek : $hoursRegularFraction1;
								$actualOvertimeHours1 = $weeklyOvertime > $hoursOvertimeFraction1 ? $weeklyOvertime : $hoursOvertimeFraction1;
								$weekNotes[] = $weekNote('First week', $hoursTotalFraction1, $hoursOvertimeFraction1, $weeklyOvertime, $actualRegularHours1, $actualOvertimeHours1);
							
								echo "<tr><td></td><td></td><td></td>";
								echo "<td class='text-right'>";
								echo "<p class='text-primary'><b>Actual Regular Hours:<br> " . round($actualRegularHours1, 3) . "</b></p>";
								echo "</td>";
								echo "<td class='text-right'>";
								echo "<p class='text-primary'><b>Actual Overtime Hours:<br> " . round($actualOvertimeHours1, 3) . "</b></p>";
								echo "</td>";
								echo "</tr>";
								echo "<tr><td colspan='5'><br></td></tr>";
							}
							if($infoPayrollUser2)
							{
								echo "<tr><td class='text-left' colspan='6'>";
								echo "<p class='text-danger'><b>Second Week: " . $infoPayrollUser2[0]["period_weak"] . "</b></p>";
								echo "</td></tr>";
								$totalRegular2 = 0;
								$totalOvertime2 = 0;
								$totalRegularWeek = 0;
								$weeklyOvertime = 0;
								foreach ($infoPayrollUser2 as $lista):
									echo "<tr>";							
									echo "<td class='text-center'>" . $lista['start'] . "</td>";
									echo "<td class='text-center'>" . $lista['finish'] . "</td>";
									echo "<td class='text-right'>" . substr($lista['working_hours_new'], 0, 5) . "</td>";
									echo "<td class='text-right'>" . substr($lista['regular_hours_new'], 0, 5) . "</td>";
									echo "<td class='text-right'>" . substr($lista['overtime_hours_new'], 0, 5) . "</td>";
									echo "</tr>";
									if (!empty($lista['working_hours_new'])) {
										$totalHours2 += timeToSeconds($lista['working_hours_new']);
									}
									if (!empty($lista['regular_hours_new'])) {
										$totalRegular2 += timeToSeconds($lista['regular_hours_new']);
									}
									if (!empty($lista['overtime_hours_new'])) {
										$totalOvertime2 += timeToSeconds($lista['overtime_hours_new']);
									}
								endforeach;

								$hoursTotal2 = floor($totalHours2 / 3600);
								$minsTotal2 = floor(($totalHours2 / 60) % 60);

								$hoursRegular2 = floor($totalRegular2 / 3600);
								$minsRegular2 = floor(($totalRegular2 / 60) % 60);

								$hoursOvertime2 = floor($totalOvertime2 / 3600);
								$minsOvertime2 = floor(($totalOvertime2 / 60) % 60);								

								//los paso a fraccion de horas
								$hoursTotalFraction2 = secondsToFractionHours($totalHours2);
								$hoursRegularFraction2 = secondsToFractionHours($totalRegular2);
								$hoursOvertimeFraction2 = secondsToFractionHours($totalOvertime2);
								echo "<tr><td></td><td></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursTotal2, $minsTotal2) . "</strong>(hh:mm)<br><strong>Total Weekly Hours:<br>" . round($hoursTotalFraction2, 3) . " hours</strong></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursRegular2, $minsRegular2) . "</strong>(hh:mm)<br><strong>Total Daily Regular Hours Per Week:<br>" . round($hoursRegularFraction2, 3) . " hours</strong></td>";
								echo "<td class='text-right'><strong>" . sprintf('%02d:%02d', $hoursOvertime2, $minsOvertime2) . "</strong>(hh:mm)<br><strong>Total Daily Overtime Per Week:<br>" . round($hoursOvertimeFraction2, 3) . " hours</strong></td>";
								echo "</tr>";

								/** 
								 ** Reviso si se paso de 44 horas para la semana
								 **/
								$totalRegularWeek = $hoursTotalFraction2 > 44 ? 44 : $hoursTotalFraction2;
								$weeklyOvertime = $hoursTotalFraction2 > 44 ? $hoursTotalFraction2 - 44 : 0;

								echo "<tr><td></td><td></td><td></td>";
								echo "<td class='text-right'><strong>Total regular hours for the week:<br>" . round($totalRegularWeek, 3) . "</strong></td>";
								echo "<td class='text-right'><strong>Weekly Overtime Hours:<br>" . round($weeklyOvertime, 3) . "</strong></td>";
								echo "</tr>";

								$actualRegularHours2 = $weeklyOvertime > $hoursOvertimeFraction2 ? $totalRegularWeek : $hoursRegularFraction2;
								$actualOvertimeHours2 = $weeklyOvertime > $hoursOvertimeFraction2 ? $weeklyOvertime : $hoursOvertimeFraction2;
								$weekNotes[] = $weekNote('Second week', $hoursTotalFraction2, $hoursOvertimeFraction2, $weeklyOvertime, $actualRegularHours2, $actualOvertimeHours2);
							
								echo "<tr><td></td><td></td><td></td>";
								echo "<td class='text-right'>";
								echo "<p class='text-primary'><b>Actual Regular Hours:<br> " . round($actualRegularHours2, 3) . "</b></p>";
								echo "</td>";
								echo "<td class='text-right'>";
								echo "<p class='text-primary'><b>Actual Overtime Hours:<br> " . round($actualOvertimeHours2, 3) . "</b></p>";
								echo "</td>";
								echo "</tr>";
								echo "<tr><td colspan='5'><br></td></tr>";
							}
									$totalWorked = $hoursTotalFraction1 + $hoursTotalFraction2;
									$totalRegularHours = $actualRegularHours1 + $actualRegularHours2;
									$totalOvertimeHours = $actualOvertimeHours1 + $actualOvertimeHours2;
									$bankTimeBalance = 0;
									$bankTimeFlag = "";
									$toBankTime = 0;
									$takeFromBanktime = 0;
									$newBankTimeBalance = 0;

									// Resumen CUT-OFF alineado con las columnas Time Worked / Time Regular / Daily Overtime (solo diseno)
									// $cells: [[label, value], ...] una por columna
									$cutoffRow = function ($title, array $cells, $first = true) {
										$style = ($first ? 'border-top:2px solid #a94442;' : 'border-top:1px dashed #ebccd1;') . 'vertical-align:middle;color:#a94442;';
										$html  = "<tr style='background:#fdf7f7'>"
											. "<td colspan='2' class='text-right' style='{$style}'>{$title}</td>";
										foreach ($cells as [$label, $value]) {
											$html .= "<td class='text-right' style='{$style}'>"
												. "<div style='font-size:11px;text-transform:uppercase;letter-spacing:.5px'>{$label}</div>"
												. "<div style='font-size:18px;font-weight:bold'>{$value}</div>"
												. "</td>";
										}
										return $html . "</tr>";
									};
									// Fila con la explicacion de las horas del CUT-OFF; $lines: una linea por renglon
									$explainRow = function (array $lines) {
										return "<tr><td colspan='5' class='text-left' style='border-top:1px dashed #ebccd1;font-size:12px;line-height:1.6;color:#777;padding:8px 10px'>"
											. "<i class='fa fa-info-circle'></i> <b>How the cut-off hours were calculated</b><br>"
											. implode('<br>', $lines)
											. "</td></tr>";
									};
									$f3 = fn($n) => number_format($n, 3);

									if($bankTime == 2){
										echo $explainRow(array_merge($weekNotes, [
											"<b>Total regular hours</b> = " . $f3($actualRegularHours1) . " + " . $f3($actualRegularHours2) . " = <b>" . $f3($totalRegularHours) . "</b>"
											. " &nbsp;·&nbsp; <b>Total overtime hours</b> = " . $f3($actualOvertimeHours1) . " + " . $f3($actualOvertimeHours2) . " = <b>" . $f3($totalOvertimeHours) . "</b>",
										]));
										echo $cutoffRow("<i class='fa fa-scissors'></i> <b>CUT-OFF</b>", [
											['Total worked hours', round($totalWorked, 3)],
											['Total regular hours', round($totalRegularHours, 3)],
											['Total overtime hours', round($totalOvertimeHours, 3)],
										]);
									}elseif($bankTime == 1){

										//bank time: saldo actual del banco; si el paystub ya se genero, el saldo con el que se genero
										$bankTimeBalance = ($infoPaystub && $infoPaystub[0]["commit"] == 1)
											? (float)$infoPaystub[0]["actual_bank_time_balance"]
											: $generalModel->get_bank_time_balance((int)$lista['fk_id_user']);

										$bankCalc = \App\Libraries\BankTimeCalculator::calculate($totalWorked, $bankTimeBalance);
										$payHours = $bankCalc['paid_hours'];
										$toBankTime = $bankCalc['to_bank'];
										$takeFromBanktime = $bankCalc['from_bank'];
										$newBankTimeBalance = $bankCalc['new_balance'];
										$bankTimeFlag = $bankCalc['movement'];

										$totalRegularHours = $payHours;
										$totalOvertimeHours = 0;
										
										if($bankTimeFlag == "add"){
											$bankTimeMove = ['Add to Bank Time', '+' . round($toBankTime, 3)];
										}elseif($bankTimeFlag == "subtract"){
											$bankTimeMove = ['Subtract from Bank Time', '-' . round($takeFromBanktime, 3)];
										}else{
											$bankTimeMove = ['Bank Time movement', '0'];
										}

										//con Bank Time no se paga overtime: todo es regular hasta 88 h por periodo
										$bankHours = \App\Libraries\BankTimeCalculator::PAID_HOURS;
										if($toBankTime > 0){
											$bankNote = $f3($totalWorked) . " h worked; up to {$bankHours} h are paid as regular hours and the extra <b>" . $f3($toBankTime) . "</b> h go to the bank.";
										}elseif($takeFromBanktime > 0){
											$bankNote = $f3($totalWorked) . " h worked, " . $f3($bankHours - $totalWorked) . " h missing to reach {$bankHours} h; <b>" . $f3($takeFromBanktime) . "</b> h are taken from the bank (balance " . $f3($bankTimeBalance) . ").";
										}elseif($payHours >= $bankHours){
											$bankNote = "{$bankHours} h worked, all paid as regular hours; nothing goes to the bank.";
										}else{
											$bankNote = $f3($totalWorked) . " h worked, below {$bankHours} h and there is no bank balance to complete them.";
										}
										echo $explainRow([
											"<b>Bank Time:</b> overtime is not paid; the hours worked in the period are paid as regular hours up to {$bankHours} h.",
											$bankNote,
											"<b>Total regular hours</b> = <b>" . $f3($payHours) . "</b> &nbsp;·&nbsp; <b>Total overtime hours</b> = <b>0.000</b>",
										]);
										echo $cutoffRow("<i class='fa fa-scissors'></i> <b>CUT-OFF</b><br><small>with Bank Time</small>", [
											['Total worked hours', round($totalWorked, 3)],
											['Total regular hours', round($payHours, 3)],
											['Total overtime hours', round($totalOvertimeHours, 3)],
										]);
										echo $cutoffRow("<i class='fa fa-university'></i> <b>BANK TIME</b>", [
											['Actual balance', round($bankTimeBalance, 3)],
											$bankTimeMove,
											['New balance', round($newBankTimeBalance, 3)],
										], false);
									}

						?>
						</tbody>
					</table>

					<div class="row">
					<?php 
						$idUser = $lista['fk_id_user'];
						//Cost regular salary 
						$cost_regular_salary = $totalRegularHours * $employeeHourRate;
						//Cost overtime 
						$cost_overtime = $totalOvertimeHours * $employeeHourRate * 1.5;
						//Cost Vacation Regular Salary
						$vacation_rate = \App\Libraries\BankTimeCalculator::vacationRate($employeeType);
						$cost_vacation = $cost_regular_salary * $vacation_rate;
						//Gross salary
						$gross_salary = $cost_regular_salary + $cost_overtime + $cost_vacation;

						//confirmacion con QuickBooks: 1 = coincide con el calculado, 2 = se ingreso el valor de QuickBooks
						$quickbooksCheck = $infoPaystub ? (int)$infoPaystub[0]['quickbooks_check'] : 0;
						$quickbooksGross = $quickbooksCheck == 2 ? (float)$infoPaystub[0]['gross_salary'] : '';
						//Gross Salary con el que se calculan los taxes
						$grossForTaxes = $quickbooksCheck == 2 ? $quickbooksGross : $gross_salary;
						$paystubCommitted = $infoPaystub && $infoPaystub[0]["commit"] == 1;

						//CPP, CPP2, EI y TAX calculados (compartido con el bono)
						include __DIR__ . '/paystub_taxes_calc.php';

					?>
						<?php
							//valores para ③ Result
							$m = fn($n) => '$ ' . number_format((float)$n, 2);
							$ytd = $infoTotalYear ? $infoTotalYear[0] : [];
							$ytdVal = fn($key) => (float)($ytd[$key] ?? 0);
							//sin paystub guardado el YTD de pay incluye el periodo actual; con paystub ya esta en el acumulado
							$year_cost_regular_salary = $ytdVal('total_year_cost_regular_salary') + ($infoPaystub ? 0 : $cost_regular_salary);
							$year_cost_overtime = $ytdVal('total_year_cost_over_time') + ($infoPaystub ? 0 : $cost_overtime);
							$year_cost_vacation = $ytdVal('total_year_cost_vacation_regular_salary') + ($infoPaystub ? 0 : $cost_vacation);
						?>
						<!-- ① Calculo del Gross Salary y confirmacion con QuickBooks; los campos pertenecen al form paystub_<idUser> -->
						<div class="col-lg-12">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">1</span> Gross Salary
								</div>
								<div class="panel-body">
									<div class="row">
										<div class="col-lg-6">
											<table width="100%" class="table table-condensed">
												<thead>
													<tr>
														<th></th>
														<th class='text-center'>Hours</th>
														<th class='text-center'>Rate</th>
														<th class='text-right'>Cost</th>
													</tr>
												</thead>
												<tbody>
													<tr>
														<td>Cost Regular Hours</td>
														<td class='text-center'><?php echo round($totalRegularHours, 3); ?></td>
														<td class='text-center'>$ <?php echo $employeeHourRate; ?></td>
														<td class='text-right'>$ <?php echo number_format($cost_regular_salary, 2); ?></td>
													</tr>
													<tr>
														<td>Cost Overtime Hours</td>
														<td class='text-center'><?php echo round($totalOvertimeHours, 3); ?></td>
														<td class='text-center'>$ <?php echo $employeeHourRate * 1.5; ?> <small class="text-muted">(x1.5)</small></td>
														<td class='text-right'>$ <?php echo number_format($cost_overtime, 2); ?></td>
													</tr>
													<tr>
														<td>Cost Vacation Reg. Salary</td>
														<td></td>
														<td class='text-center'><?php echo $vacation_rate * 100; ?>%</td>
														<td class='text-right'>$ <?php echo number_format($cost_vacation, 2); ?></td>
													</tr>
													<tr style="border-top:2px solid #337ab7">
														<td colspan="3"><strong>Gross Salary</strong></td>
														<td class='text-right'><strong style="font-size:16px">$ <?php echo number_format($gross_salary, 2); ?></strong></td>
													</tr>
												</tbody>
											</table>
										</div>

										<div class="col-lg-6">
											<label>Confirm the Gross Salary with QuickBooks: *</label>
											<div class="radio">
												<label>
													<input type="radio" name="quickbooks_check" class="quickbooks-check" value="1" form="paystub_<?php echo $idUser; ?>" data-user="<?php echo $idUser; ?>" data-gross="<?php echo round($gross_salary, 2); ?>" required <?php echo $quickbooksCheck == 1 ? 'checked' : ''; ?> <?php echo $paystubCommitted ? 'disabled' : ''; ?>>
													It is identical to QuickBooks: <strong>$ <?php echo number_format($gross_salary, 2); ?></strong>
												</label>
											</div>
											<div class="radio">
												<label>
													<input type="radio" name="quickbooks_check" class="quickbooks-check" value="2" form="paystub_<?php echo $idUser; ?>" data-user="<?php echo $idUser; ?>" <?php echo $quickbooksCheck == 2 ? 'checked' : ''; ?> <?php echo $paystubCommitted ? 'disabled' : ''; ?>>
													It is different, enter the QuickBooks value:
												</label>
											</div>
											<div class="input-group" style="max-width:250px">
												<span class="input-group-addon">$</span>
												<input type="number" step="any" min="0.01" name="quickbooks_gross_salary" id="quickbooks_gross_salary_<?php echo $idUser; ?>" form="paystub_<?php echo $idUser; ?>" class="form-control" placeholder="QuickBooks Gross Salary" value="<?php echo $quickbooksGross !== '' ? number_format($quickbooksGross, 2, '.', '') : ''; ?>" <?php echo $quickbooksCheck == 2 && !$paystubCommitted ? 'required' : 'disabled'; ?>>
											</div>

											<?php if ($quickbooksCheck) { ?>
												<div class="alert alert-<?php echo $quickbooksCheck == 1 ? 'success' : 'warning'; ?>" style="margin:10px 0 0">
													<strong>Gross Salary used for taxes: $ <?php echo number_format($grossForTaxes, 2); ?></strong>
													<?php if ($quickbooksCheck == 2) { ?>
														<br><small>QuickBooks value. Difference with the calculation: $ <?php echo number_format($grossForTaxes - $gross_salary, 2); ?></small>
													<?php } ?>
												</div>
											<?php } else { ?>
												<p class="text-muted" style="margin-top:10px"><small>The CPP, CPP2 and EI are calculated with this value when you click Apply.</small></p>
											<?php } ?>
										</div>
									</div>
								</div>
							</div>
						</div>

						<!-- ② Taxes y deducciones: EE se envia en el form, ER es informativo (el servidor recalcula todo al guardar) -->
						<div class="paystub-eq">
						<div class="col-lg-7">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">2</span> Taxes &amp; Deductions
								</div>
								<div class="panel-body">

									<form  name="paystub_<?php echo $idUser ?>" id="paystub_<?php echo $idUser; ?>" method="post" action="<?php echo base_url("payroll/save_paystub"); ?>">

										<input type="hidden" id="hddIdPaytsub" name="hddIdPaytsub" value="<?php echo $infoPaystub?$infoPaystub[0]["id_paystub"]:"" ?>" />
										<input type="hidden" id="hddIdTotalYearly" name="hddIdTotalYearly" value="<?php echo $idTotalYear; ?>" />
										<input type="hidden" id="hddIdPeriod" name="hddIdPeriod" value="<?php echo $idPeriod; ?>" />
										<input type="hidden" id="hddYear" name="hddYear" value="<?php echo $infoPeriod[0]['year_period']; ?>" />
										<input type="hidden" id="hddIdWeakPeriod1" name="hddIdWeakPeriod1" value="<?php echo $infoWeakPeriod[0]['id_period_weak']; ?>" />
										<input type="hidden" id="hddIdWeakPeriod2" name="hddIdWeakPeriod2" value="<?php echo $infoWeakPeriod[1]['id_period_weak']; ?>" />
										<input type="hidden" id="hddIdUser" name="hddIdUser" value="<?php echo $idUser; ?>" />

										<input type="hidden" id="hddEmployeeRate" name="hddEmployeeRate" value="<?php echo $employeeHourRate; ?>" />
										<input type="hidden" id="hddEmployeeType" name="hddEmployeeType" value="<?php echo $employeeType; ?>" />

										<input type="hidden" id="hddTotalWorkedHours" name="hddTotalWorkedHours" value="<?php echo $totalWorked; ?>" />
										<input type="hidden" id="hddRegularHours" name="hddRegularHours" value="<?php echo $totalRegularHours; ?>" />
										<input type="hidden" id="hddOvertimeHours" name="hddOvertimeHours" value="<?php echo $totalOvertimeHours; ?>" />
										<input type="hidden" id="hddCostRegularSalary" name="hddCostRegularSalary" value="<?php echo $cost_regular_salary; ?>" />
										<input type="hidden" id="hddCostOvertime" name="hddCostOvertime" value="<?php echo $cost_overtime; ?>" />
										<input type="hidden" id="hddCostVacation" name="hddCostVacation" value="<?php echo $cost_vacation; ?>" />
										<input type="hidden" id="hddFGrossSalary" name="hddFGrossSalary" value="<?php echo $gross_salary; ?>" />

										<!-- campos ocultos para redireccionar al listado inicial buscado -->
										<input type="hidden" id="contractType" name="contractType" value="<?php echo $contractType; ?>" />
										<input type="hidden" id="period" name="period" value="<?php echo $idPeriod; ?>" />
										<input type="hidden" id="employee" name="employee" value="<?php echo $idEmployee; ?>" />

										<table class="table deductions-table">
											<thead>
												<tr>
													<th></th>
													<th class="text-right">Employee</th>
													<th class="text-right">Employer</th>
												</tr>
											</thead>
											<tbody>
												<?php include __DIR__ . '/paystub_taxes_rows.php'; ?>
											</tbody>
										</table>

									<?php
										$deshabilitar = "";
										if($infoPaystub && $infoPaystub[0]["commit"] == 1){
											$deshabilitar = "disabled";
										}
										//el periodo debe estar aprobado para guardar paystubs
										if($infoPeriod[0]["approved"] != 1){
											$deshabilitar = "disabled";
											echo '<div class="alert alert-warning"><small>The period is pending approval.</small></div>';
										}
										//sin configuracion CPP del ano no se puede calcular el paystub
										if(!$cppSettings){
											$deshabilitar = "disabled";
											echo '<div class="alert alert-warning"><small>There is no CPP configuration for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
										//sin configuracion EI del ano tampoco
										if(!$eiSettings){
											$deshabilitar = "disabled";
											echo '<div class="alert alert-warning"><small>There is no EI configuration for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
										//sin tablas de impuestos del ano tampoco
										if(!$taxTablesReady){
											$deshabilitar = "disabled";
											echo '<div class="alert alert-warning"><small>There are no Federal and Provincial tax tables for ' . $infoPeriod[0]['year_period'] . '.</small></div>';
										}
									?>
										<!-- el pago fuera de la tabla o un claim code que no aplica (el servidor no deja guardar) -->
										<div class="alert alert-danger tax-error" data-error="<?php echo esc($taxCalc['error'] ?? ''); ?>" style="<?php echo $taxCalc['error'] && !$taxesManual ? '' : 'display:none'; ?>"><small><?php echo esc($taxCalc['error'] ?? ''); ?></small></div>
										<div class="form-group" style="margin:0">
											<button type="submit" id="btnSubmit" name="btnSubmit" class="btn btn-sm btn-primary" value="apply" <?php echo $deshabilitar; ?> >
												Apply <span class="glyphicon glyphicon-floppy-disk" aria-hidden="true"></span>
											</button>
											<?php if($infoPaystub){ ?>
												<button type="submit" id="btnGenerate" name="btnGenerate" class="btn btn-sm btn-success" value="generate" <?php echo $deshabilitar; ?> >
													Generate Paystub <span class="fa fa-check-square-o" aria-hidden="true"></span>
												</button>
											<?php } ?>

											<?php if($infoPaystub && $infoPaystub[0]["commit"] == 1){ ?>
												<a class="btn btn-sm btn-default" href='<?php echo base_url('payroll/generaPaystubPDF/' . $infoPaystub[0]["id_paystub"] ); ?>' title="Download Paystub" target="_blank">
													<span class="fa fa-cloud-download" aria-hidden="true"></span> PDF
												</a>
											<?php } ?>
										</div>

									</form>
								</div>
							</div>
						</div>

						<!-- ③ Resultado del paystub guardado (Summary, Remittance) y detalle del pay stub -->
						<div class="col-lg-5">
							<div class="panel panel-default paystub-step">
								<div class="panel-heading">
									<span class="step-num">3</span> Result
									<?php if($infoPaystub){ ?>
										<span class="pull-right">
											<?php if($paystubCommitted){ ?>
												<span class="label label-success">Generated</span>
											<?php }else{ ?>
												<span class="label label-default">Draft - not generated</span>
											<?php } ?>
										</span>
									<?php } ?>
								</div>
								<div class="panel-body">
								<?php if($infoPaystub){ ?>
									<?php include __DIR__ . '/paystub_result_summary.php'; ?>
								<?php }else{ ?>
									<div class="text-center text-muted" style="padding:15px 10px">
										<i class="fa fa-file-text-o fa-2x"></i>
										<p style="margin-top:8px">Nothing saved yet.<br><small>Confirm the Gross Salary, enter TAX and GWL Deductions, and click <b>Apply</b> to see the result.</small></p>
									</div>
								<?php } ?>

									<a class="detail-toggle<?php echo $infoPaystub ? ' collapsed' : ''; ?>" data-toggle="collapse" href="#paystubDetail_<?php echo $idUser; ?>">
										<i class="fa fa-chevron-down"></i> Pay stub detail
									</a>
									<div class="collapse<?php echo $infoPaystub ? '' : ' in'; ?>" id="paystubDetail_<?php echo $idUser; ?>">
										<p class="text-muted small" style="margin:10px 0 5px">
											<?php echo esc($employeeName); ?> · <?php echo date('M j, Y', strtotime($infoPeriod[0]["date_start"])); ?> – <?php echo date('M j, Y', strtotime($infoPeriod[0]["date_finish"])); ?>
										</p>
										<table class="table table-condensed detail-table">
											<thead>
												<tr>
													<th>Pay</th>
													<th class='text-center'>Hours</th>
													<th class='text-center'>Rate</th>
													<th class='text-right'>Current</th>
													<th class='text-right'>YTD</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td>Regular Pay</td>
													<td class='text-center'><?php echo round($totalRegularHours, 3); ?></td>
													<td class='text-center'><?php echo $employeeHourRate; ?></td>
													<td class='text-right'><?php echo $m($cost_regular_salary); ?></td>
													<td class='text-right'><?php echo $m($year_cost_regular_salary); ?></td>
												</tr>
												<tr>
													<td>Overtime Pay</td>
													<td class='text-center'><?php echo round($totalOvertimeHours, 3); ?></td>
													<td class='text-center'><?php echo $employeeHourRate * 1.5; ?></td>
													<td class='text-right'><?php echo $m($cost_overtime); ?></td>
													<td class='text-right'><?php echo $m($year_cost_overtime); ?></td>
												</tr>
												<tr>
													<td>Vacation Pay</td>
													<td></td>
													<td></td>
													<td class='text-right'><?php echo $m($cost_vacation); ?></td>
													<td class='text-right'><?php echo $m($year_cost_vacation); ?></td>
												</tr>
											</tbody>
										</table>
									<?php if($infoPaystub){ ?>
										<table class="table table-condensed detail-table">
											<thead>
												<tr>
													<th>Deductions</th>
													<th class='text-right'>Current</th>
													<th class='text-right'>YTD</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td>GWL Deductions</td>
													<td class='text-right'><?php echo $m($infoPaystub[0]['gwl_deductions']); ?></td>
													<td class='text-right'><?php echo $m($ytdVal('total_year_gwl_deductions')); ?></td>
												</tr>
											</tbody>
										</table>
										<table class="table table-condensed detail-table">
											<thead>
												<tr>
													<th>Taxes</th>
													<th class='text-right'>Current</th>
													<th class='text-right'>YTD</th>
												</tr>
											</thead>
											<tbody>
												<tr>
													<td>Income Tax</td>
													<td class='text-right'><?php echo $m($infoPaystub[0]['tax']); ?></td>
													<td class='text-right'><?php echo $m($ytdVal('total_year_tax')); ?></td>
												</tr>
												<tr>
													<td>Employment Insurance</td>
													<td class='text-right'><?php echo $m($infoPaystub[0]['ee_ei']); ?></td>
													<td class='text-right'><?php echo $m($ytdVal('total_year_ee_ei')); ?></td>
												</tr>
												<tr>
													<td>Canada Pension Plan</td>
													<td class='text-right'><?php echo $m($infoPaystub[0]['ee_cpp']); ?></td>
													<td class='text-right'><?php echo $m($ytdVal('total_year_ee_cpp')); ?></td>
												</tr>
												<tr>
													<td>Canada Pension Plan 2</td>
													<td class='text-right'><?php echo $m($infoPaystub[0]['ee_cpp2']); ?></td>
													<td class='text-right'><?php echo $m($ytdVal('total_year_ee_cpp2')); ?></td>
												</tr>
											</tbody>
										</table>
									<?php } ?>
									</div>
								</div>
							</div>
						</div>
						</div>
					</div>
				</div>
			</div>
		</div>
	</div>
	<?php
			endforeach;
	 	}	
	?>
</div>

<!--INICIO Modal cambio de hora-->
<div class="modal fade text-center" id="modal" tabindex="-1" role="dialog" aria-labelledby="myModalLabel">    
	<div class="modal-dialog" role="document">
		<div class="modal-content" id="tablaDatos">

		</div>
	</div>
</div>                       
<!--FIN Modal-->

<!-- Tables -->
<script>
$(document).ready(function() {
	$('#dataTables').DataTable({
		responsive: true,
		"ordering": false,
		"pageLength": 50
	});
});

// Confirmacion con QuickBooks: el valor solo se ingresa si es diferente al calculado.
// Va aparte porque DataTables falla con las filas colspan de la tabla de horas y detiene el ready anterior.
$(document).on('change', '.quickbooks-check', function () {
	var idUser = $(this).data('user');
	var different = $(this).val() == 2;
	$('#quickbooks_gross_salary_' + idUser)
		.prop('disabled', !different)
		.prop('required', different)
		.focus();
	recalculateCpp(idUser);
});

// Recalcula EE CPP / EE CPP2 / EE EI del form con el Gross Salary elegido (el servidor los vuelve a calcular al guardar)
var cppTimer = {};
$(document).on('input', '[id^=quickbooks_gross_salary_]', function () {
	var idUser = this.id.replace('quickbooks_gross_salary_', '');
	clearTimeout(cppTimer[idUser]);
	cppTimer[idUser] = setTimeout(function () { recalculateCpp(idUser); }, 400);
});

// Gross Salary del paystub regular: sin confirmar QuickBooks se usa el calculado
function paystubGross(idUser) {
	var check = $('.quickbooks-check[data-user=' + idUser + ']:checked');
	return check.val() == 2 ? $('#quickbooks_gross_salary_' + idUser).val() : $('.quickbooks-check[data-user=' + idUser + '][value=1]').data('gross');
}
</script>
<?php include __DIR__ . '/paystub_taxes_js.php'; ?>
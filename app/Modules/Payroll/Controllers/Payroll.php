<?php
namespace App\Modules\Payroll\Controllers;

use App\Controllers\BaseController;
use App\Modules\Payroll\Models\PayrollModel;
use App\Models\GeneralModel;
use App\Libraries\PdfBuilder;
use App\Libraries\CppCalculator;
use App\Libraries\EiCalculator;
use App\Libraries\TaxTableCalculator;
use App\Libraries\BankTimeCalculator;
use InvalidArgumentException;

class Payroll extends BaseController
{
	protected $payrollModel;
	protected $generalModel;

	public function __construct()
	{
		$this->payrollModel = new PayrollModel();
		$this->generalModel = new GeneralModel();
	}

	/**
	 * Form Add Payroll
	 * @since 09/11/2016
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function add_payroll($id = 'x')
	{
		$idUser = $this->session->get('id');

		$data['job_programming'] = null;
		$data['programming']     = null;
		$data['planningHour']    = null;
		$data['planningStart']   = null;

		if ($row = $this->get_today_planning((int)$idUser)) {
			$data['job_programming'] = $row['fk_id_job'];
			$data['programming']     = $row['id_programming'];

			if (!empty($row['formato_24'])) {
				$data['planningHour']  = $row['hora'];
				$data['planningStart'] = strtotime(date('Y-m-d') . ' ' . $row['formato_24'] . ':00');
			}
		}
		$data['serverNow'] = time();

		$data['jobs'] = $this->generalModel->get_basic_search([
			'table'  => 'param_jobs',
			'order'  => 'job_description',
			'column' => 'state',
			'id'     => 1,
		]);

		$data['record'] = $this->generalModel->get_task([
			'idEmployee' => $idUser,
			'limit'      => 1,
		]);

		$view = 'App\Modules\Payroll\Views\form_add_payroll';

		if ($data['record'] && (empty($data['record'][0]['finish']) || $data['record'][0]['finish'] == '0000-00-00 00:00:00')) {
			$data['programming'] = $data['record'][0]['fk_id_programming'];
			$data['start']       = $data['record'][0]['start'];
			$view = 'App\Modules\Payroll\Views\form_end_payroll';
		}

		return $this->render($view, $data);
	}

	/**
	 * Planning de hoy del trabajador, con la hora de entrada (param_horas)
	 * @since 16/12/2026
	 */
	protected function get_today_planning(int $idUser): ?array
	{
		return db_connect()->table('programming_worker pw')
			->select('p.fk_id_job, p.id_programming, h.hora, h.formato_24')
			->join('programming p', 'pw.fk_id_programming = p.id_programming')
			->join('param_horas h', 'h.id_hora = pw.fk_id_hour', 'left')
			->where('pw.fk_id_programming_user', $idUser)
			->where('p.date_programming', date('Y-m-d'))
			->get()->getRowArray();
	}

	/**
	 * Save payroll
	 * @since 09/11/2016
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function savePayroll()
	{
		$hour = date('G:i');
		$post = $this->request->getPost();

		// Si llega antes de la hora del planning debe explicar el motivo
		$planning = $this->get_today_planning((int)$this->session->get('id'));
		if ($planning && !empty($planning['formato_24'])
			&& time() < strtotime(date('Y-m-d') . ' ' . $planning['formato_24'] . ':00')
			&& trim($post['taskDescription'] ?? '') === '') {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Your start time in the planning is ' . esc($planning['hora']) . '. Please enter a note in Task/Report Description explaining why you are starting earlier.');
			return redirect()->to(base_url('payroll/add_payroll'));
		}

		if ($this->payrollModel->savePayroll($post)) {
			$infoServiceOrder = $this->payrollModel->get_in_progress_service_order();
			if ($infoServiceOrder) {
				$this->payrollModel->updateServiceOrderTime($infoServiceOrder, 'start');
			}
			session()->setFlashdata('retornoExito', 'have a nice shift, you started at ' . $hour . '.');
		} else {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		}

		return redirect()->to(base_url($this->session->get('dashboardURL')));
	}

	/**
	 * Update finish time payroll
	 * @since 11/11/2016
	 * @review 2/02/2022
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function updatePayroll()
	{
		$post    = $this->request->getPost();
		$idTask  = $post['hddIdentificador'];
		$start   = $post['hddStart'];
		$finish  = date('Y-m-d G:i:s');
		$hour    = date('G:i');

		if ($this->payrollModel->updateWorkingTimePayroll($start, $finish, $post)) {
			$this->save_period($idTask);

			$infoServiceOrder = $this->payrollModel->get_in_progress_service_order();
			if ($infoServiceOrder) {
				$this->payrollModel->updateServiceOrderTime($infoServiceOrder, 'finish');
			}
			session()->setFlashdata('retornoExito', 'have a good night, you finished at ' . $hour . '.');
		} else {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> bad at math.');
		}

		return redirect()->to(base_url($this->session->get('dashboardURL')));
	}

	/**
	 * Cargo modal - formulario para editar las horas de los empleados
	 * @since 2/2/2018
	 * @review 05/05/2026 - new CI4 version
	 */
	public function cargarModalHours()
	{
		$idTask = $this->request->getPost('idTask');
		$data   = [
			'information' => $this->payrollModel->get_taskbyid((int)$idTask),
		];

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_hours_worker', $data));
	}

	/**
	 * Save payroll hours - used when admin is updating employee hours
	 * @since 2/2/2018
	 * @author BMOTTAG
	 * @review 05/05/2026 - new CI4 version
	 */
	public function savePayrollHour()
	{
		$post          = $this->request->getPost();
		$idTask        = $post['hddIdentificador'];
		$fechaAnterior = $post['hddfechaInicio'];
		$fechaStart    = $post['start_date'];

		$data = [
			'idRecord'    => $idTask,
			'datePayroll' => $fechaStart,
		];

		$newStart  = strtotime(($post['start_date'] ?? '') . ' ' . ($post['start_hour'] ?? '') . ':' . ($post['start_min'] ?? '') . ':00');
		$newFinish = strtotime(($post['finish_date'] ?? '') . ' ' . ($post['finish_hour'] ?? '') . ':' . ($post['finish_min'] ?? '') . ':00');
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$fechaStart) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)($post['finish_date'] ?? ''))
			|| $newStart === false || $newFinish === false || $newFinish <= $newStart) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Enter a valid start and finish; the finish must be after the start.']);
		}

		// No se pueden cambiar horas pagadas ni de un periodo con paystub ya generado
		if ($error = $this->validate_hours_not_paid((int)$idTask, (string)$fechaStart)) {
			return $this->response->setJSON(['status' => 'error', 'message' => $error]);
		}

		if ($this->payrollModel->savePayrollHour($post)) {
			$infoTask = $this->payrollModel->get_taskbyid((int)$idTask);
			$start    = $infoTask['start'];
			$finish   = $infoTask['finish'];

			if ($this->payrollModel->updateWorkingTimePayroll($start, $finish, $post, 1)) {
				if ($fechaAnterior != $fechaStart) {
					$this->save_period($idTask);
				}
				session()->setFlashdata('retornoExito', 'You have updated the payroll hour');
			} else {
				session()->setFlashdata('retornoError', '<strong>Error!!!</strong> bad at math.');
			}

			$data['status'] = 'success';
		} else {
			$data['status'] = 'error';
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		}

		return $this->response->setJSON($data);
	}

	/**
	 * Edit Hours: error si el task ya esta pagado o si el empleado ya tiene el paystub regular
	 * generado en el periodo actual del task o en el de la nueva fecha. null si se puede editar.
	 * @since 16/12/2026
	 */
	protected function validate_hours_not_paid(int $idTask, string $newStartDate): ?string
	{
		$task = $this->payrollModel->get_taskbyid($idTask);
		if (!$task) {
			return 'The record does not exist.';
		}
		if ((int)$task['period_status'] === 2) {
			return 'These hours were already paid, they can not be changed.';
		}

		$idWeaks = [(int)$task['fk_id_weak_period']];
		if ($newStartDate !== '') {
			$idWeaks[] = (int)$this->payrollModel->get_weak_period_by_date($newStartDate);
		}

		foreach (array_unique(array_filter($idWeaks)) as $idWeak) {
			$idPeriod = $this->payrollModel->get_period_by_weak($idWeak);
			if ($idPeriod && $this->payrollModel->get_regular_paystub_commit((int)$task['fk_id_user'], $idPeriod) === 1) {
				return 'The paystub of this employee was already generated for that period, the hours can not be changed.';
			}
		}

		return null;
	}

	/**
	 * Cargo modal - el admin agrega un task (start y finish) a un trabajador que olvido marcar
	 * @since 16/12/2026
	 */
	public function cargarModalAddTask()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setStatusCode(403)->setBody('You do not have access.');
		}

		$idPeriod   = (int)$this->request->getPost('idPeriod');
		$infoPeriod = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		if (!$infoPeriod) {
			return $this->response->setStatusCode(404)->setBody('Period not found.');
		}

		$contractType = (int)$this->request->getPost('contractType');
		$userFilter   = ['state' => 1];
		if (in_array($contractType, [1, 2], true)) {
			$userFilter['employee_subcontractor'] = $contractType;
		}

		$data = [
			'period'         => $infoPeriod[0],
			'contractType'   => $contractType,
			'filterEmployee' => (string)$this->request->getPost('idEmployee'),
			'returnTo'       => $this->request->getPost('returnTo') === 'timesheet' ? 'timesheet' : 'paystub',
			'workersList'    => $this->generalModel->get_user($userFilter) ?: [],
			'jobs'           => $this->generalModel->get_basic_search([
				'table'  => 'param_jobs',
				'order'  => 'job_description',
				'column' => 'state',
				'id'     => 1,
			]) ?: [],
			// No se puede agregar en el futuro
			'maxDate'        => min($infoPeriod[0]['date_finish'], date('Y-m-d')),
		];

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_add_task', $data));
	}

	/**
	 * Guarda el task que agrega el admin. Solo periodos en el pasado y sin paystub regular
	 * generado para ese trabajador; no se puede cruzar con otro task del trabajador.
	 * @since 16/12/2026
	 */
	public function save_admin_task()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You do not have access.']);
		}

		$post        = $this->request->getPost();
		$idPeriod    = (int)($post['idPeriod'] ?? 0);
		$idUser      = (int)($post['employee'] ?? 0);
		$idJob       = (int)($post['jobName'] ?? 0);
		$description = trim((string)($post['taskDescription'] ?? ''));

		$infoPeriod = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		if (!$infoPeriod) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The period does not exist.']);
		}
		$period = $infoPeriod[0];

		if (!$idUser || !$this->generalModel->get_user(['idUser' => $idUser, 'state' => 1])) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select a valid worker.']);
		}
		if (!$idJob || !$this->generalModel->get_basic_search(['table' => 'param_jobs', 'column' => 'id_job', 'id' => $idJob, 'order' => 'id_job'])) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select a valid job code.']);
		}
		if ($description === '') {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Enter the Task/Report Description.']);
		}

		$datePattern = '/^\d{4}-\d{2}-\d{2}$/';
		$timePattern = '/^([01]\d|2[0-3]):[0-5]\d$/';
		$startDate   = (string)($post['start_date'] ?? '');
		$finishDate  = (string)($post['finish_date'] ?? '');
		$startTime   = (string)($post['start_time'] ?? '');
		$finishTime  = (string)($post['finish_time'] ?? '');
		if (!preg_match($datePattern, $startDate) || !preg_match($datePattern, $finishDate)
			|| !preg_match($timePattern, $startTime) || !preg_match($timePattern, $finishTime)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Enter a valid start and finish date and time.']);
		}

		$start  = strtotime($startDate . ' ' . $startTime . ':00');
		$finish = strtotime($finishDate . ' ' . $finishTime . ':00');

		if ($start === false || $finish === false || $finish <= $start) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The finish time must be after the start time.']);
		}
		if ($finish > time()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The start and finish time can not be in the future.']);
		}
		if (($finish - $start) > 16 * 3600) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The shift can not be longer than 16 hours.']);
		}
		if ($startDate < $period['date_start'] || $startDate > $period['date_finish']) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The start date must be inside the period (' . $period['date_start'] . ' to ' . $period['date_finish'] . ').']);
		}

		$idWeakPeriod = (int)$this->payrollModel->get_weak_period_by_date($startDate);
		if (!$idWeakPeriod || $this->payrollModel->get_period_by_weak($idWeakPeriod) !== $idPeriod) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The start date does not belong to this period.']);
		}

		$paystubCommit = $this->payrollModel->get_regular_paystub_commit($idUser, $idPeriod);
		if ($paystubCommit === 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The paystub of this worker was already generated for this period, hours can not be added.']);
		}

		$startSql  = date('Y-m-d H:i:s', $start);
		$finishSql = date('Y-m-d H:i:s', $finish);
		if ($this->payrollModel->has_overlapping_task($idUser, $startSql, $finishSql)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The worker already has hours that overlap with this time.']);
		}

		$saved = $this->payrollModel->save_admin_task([
			'idUser'       => $idUser,
			'idJob'        => $idJob,
			'description'  => $description,
			'start'        => $startSql,
			'finish'       => $finishSql,
			'idWeakPeriod' => $idWeakPeriod,
			'adminName'    => (string)session()->get('name'),
		]);
		if (!$saved) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the hours. Ask for help.']);
		}

		$message = 'You have added the hours: ' . date('M j, Y G:i', $start) . ' to ' . date('M j, Y G:i', $finish) . '.';
		if ($paystubCommit === 2) {
			$message .= ' This worker has a draft paystub for this period, click Apply again to update it.';
		}
		session()->setFlashdata('retornoExito', $message);

		// Vuelve a la pantalla de origen; si estaba filtrada por un empleado, se muestra el trabajador al que se le agrego
		$filtered = trim((string)($post['filterEmployee'] ?? '')) !== '';
		if (($post['returnTo'] ?? '') === 'timesheet') {
			$url = 'payroll/payrollSearchTimeSheet/' . $idPeriod . '/' . ($filtered ? $idUser : 'x');
		} else {
			$contractType = in_array((int)($post['contractType'] ?? 0), [1, 2], true) ? (int)$post['contractType'] : 2;
			$url = 'payroll/payrollSearchForm/' . $contractType . '/' . $idPeriod . ($filtered ? '/' . $idUser : '');
		}

		return $this->response->setJSON([
			'status' => 'success',
			'url'    => base_url($url),
		]);
	}

	/**
	 * Busco a que periodo pertenece y guardo el id en la tabla task.
	 * Si no existe periodo para esa fecha el registro queda sin periodo (0)
	 * hasta que el administrador genere los periodos del ano y los asigne.
	 * @since 9/2/2022
	 * @author BMOTTAG
	 * @review 26/10/2026 - ya no se generan periodos automaticamente
	 */
	protected function save_period($idTask)
	{
		$infoTask = $this->payrollModel->get_taskbyid((int)$idTask);
		if (!$infoTask) {
			return false;
		}

		$idWeakPeriod = $this->payrollModel->get_weak_period_by_date(date('Y-m-d', strtotime($infoTask['start'])));

		return $this->generalModel->updateRecord([
			'table'      => 'task',
			'primaryKey' => 'id_task',
			'id'         => $idTask,
			'column'     => 'fk_id_weak_period',
			'value'      => $idWeakPeriod ?: 0,
		]);
	}

	/**
	 * Crew Hours: el supervisor indica la hora real de inicio y fin de los trabajadores
	 * que empezaron en su proyecto (hoy o ayer) y se actualiza su payroll.
	 * Supervisor: solo los jobs donde el hizo time in ese dia. Super Admin: todos.
	 * @since 16/12/2026
	 */
	public function supervisorHours()
	{
		if (!$this->canAdjustCrewHours()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		$data['dates'] = $this->crewHoursDates();

		// Despues de guardar se vuelve a la misma fecha y proyecto
		$date = (string)$this->request->getGet('date');
		$data['selectedDate'] = in_array($date, $data['dates'], true) ? $date : null;
		$data['selectedJob']  = $data['selectedDate'] ? ((int)$this->request->getGet('job') ?: null) : null;

		return $this->render('App\Modules\Payroll\Views\supervisor_hours', $data);
	}

	/**
	 * Crew Hours: jobs de la fecha (JSON)
	 * @since 16/12/2026
	 */
	public function supervisorHoursJobs()
	{
		$date = (string)$this->request->getPost('date');
		if (!$this->canAdjustCrewHours()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You do not have access to adjust crew hours.']);
		}
		if (!in_array($date, $this->crewHoursDates(), true)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You can only adjust hours for today or yesterday.']);
		}

		return $this->response->setJSON([
			'status' => 'success',
			'jobs'   => $this->payrollModel->get_crew_hours_jobs($date, $this->crewHoursSupervisorFilter()),
		]);
	}

	/**
	 * Crew Hours: tabla de trabajadores que empezaron en el job en la fecha (HTML)
	 * @since 16/12/2026
	 */
	public function supervisorHoursWorkers()
	{
		$date  = (string)$this->request->getPost('date');
		$idJob = (int)$this->request->getPost('job');

		if (!$this->canAdjustCrewHours() || !$this->isCrewHoursJobAllowed($date, $idJob)) {
			return $this->response->setStatusCode(403)->setBody('<div class="alert alert-danger">You can not adjust hours for this project.</div>');
		}

		$data = [
			'date'   => $date,
			'idJob'  => $idJob,
			'tasks'  => $this->payrollModel->get_crew_hours_tasks($date, $idJob),
			'idUser' => (int)session()->get('id'),
			'isSuperAdmin' => session()->get('rol') == ID_ROL_SUPER_ADMIN,
		];

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\supervisor_hours_workers', $data));
	}

	/**
	 * Crew Hours: guarda las horas reales de los trabajadores seleccionados.
	 * POST: date, job, rows[idTask][start|finish] (HH:MM). Si el fin es menor que el
	 * inicio, el turno pasa la medianoche y termina al dia siguiente.
	 * @since 16/12/2026
	 */
	public function save_supervisor_hours()
	{
		$date  = (string)$this->request->getPost('date');
		$idJob = (int)$this->request->getPost('job');
		$rows  = $this->request->getPost('rows');

		if (!$this->canAdjustCrewHours()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You do not have access to adjust crew hours.']);
		}
		if (!$this->isCrewHoursJobAllowed($date, $idJob)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You can only adjust hours for today or yesterday, on a project where you worked.']);
		}
		if (!is_array($rows) || empty($rows)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select at least one worker.']);
		}

		$idUser       = (int)session()->get('id');
		$isSuperAdmin = session()->get('rol') == ID_ROL_SUPER_ADMIN;
		$now          = time();
		$changes      = [];
		$errors       = [];

		// Solo tasks que empezaron en ese job y esa fecha
		$allowedTasks = array_column($this->payrollModel->get_crew_hours_tasks($date, $idJob), 'name', 'id_task');

		foreach ($rows as $idTask => $row) {
			$idTask = (int)$idTask;
			$task   = $this->payrollModel->get_taskbyid($idTask);

			if (!$task || !isset($allowedTasks[$idTask])) {
				$errors[] = 'Record ' . $idTask . ' does not belong to this project and date.';
				continue;
			}

			$name = $allowedTasks[$idTask];

			if ((int)$task['period_status'] === 2) {
				$errors[] = $name . ': the hours were already paid.';
				continue;
			}
			if (!$isSuperAdmin && (int)$task['fk_id_user'] === $idUser) {
				$errors[] = $name . ': you can not adjust your own hours.';
				continue;
			}

			$startTime  = (string)($row['start'] ?? '');
			$finishTime = (string)($row['finish'] ?? '');
			if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $startTime) || !preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $finishTime)) {
				$errors[] = $name . ': enter a valid start and finish time.';
				continue;
			}

			$start  = strtotime($date . ' ' . $startTime . ':00');
			$finish = strtotime($date . ' ' . $finishTime . ':00');
			if ($finish <= $start) {
				// Pasa la medianoche
				$finish = strtotime('+1 day', $finish);
			}

			if ($start > $now || $finish > $now) {
				$errors[] = $name . ': the start and finish time can not be in the future.';
				continue;
			}
			if (($finish - $start) > 16 * 3600) {
				$errors[] = $name . ': the shift can not be longer than 16 hours.';
				continue;
			}

			$hours = ($finish - $start) / 3600;
			if (!PayrollModel::isOpenTask($task['finish']) && (int)$task['fk_id_job_finish'] && $task['fk_id_job_finish'] != $task['fk_id_job']
				&& $hours < (float)$task['hours_start_project']) {
				$errors[] = $name . ': the shift can not be shorter than the hours of the first project (' . $task['hours_start_project'] . ' h).';
				continue;
			}

			$changes[] = [
				'task'   => $task,
				'start'  => date('Y-m-d G:i:s', $start),
				'finish' => date('Y-m-d G:i:s', $finish),
			];
		}

		if ($errors) {
			return $this->response->setJSON(['status' => 'error', 'message' => implode("\n", $errors)]);
		}

		if (!$this->payrollModel->save_crew_hours($changes, $idUser, (string)session()->get('name'))) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the hours. Ask for help.']);
		}

		foreach ($changes as $change) {
			$this->save_period($change['task']['id_task']);
		}

		session()->setFlashdata('retornoExito', 'You have updated the hours of ' . count($changes) . ' worker(s).');

		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Crew Hours: solo Supervisor y Super Admin
	 * @since 16/12/2026
	 */
	protected function canAdjustCrewHours(): bool
	{
		return in_array((int)session()->get('rol'), [ID_ROL_SUPERVISOR, ID_ROL_SUPER_ADMIN], true);
	}

	/**
	 * Crew Hours: fechas permitidas, hoy y ayer
	 * @since 16/12/2026
	 */
	protected function crewHoursDates(): array
	{
		return [date('Y-m-d'), date('Y-m-d', strtotime('-1 day'))];
	}

	/**
	 * Crew Hours: el supervisor solo ve sus jobs; el Super Admin todos (null)
	 * @since 16/12/2026
	 */
	protected function crewHoursSupervisorFilter(): ?int
	{
		return session()->get('rol') == ID_ROL_SUPER_ADMIN ? null : (int)session()->get('id');
	}

	/**
	 * Crew Hours: la fecha es hoy o ayer y el job esta entre los permitidos para el usuario
	 * @since 16/12/2026
	 */
	protected function isCrewHoursJobAllowed(string $date, int $idJob): bool
	{
		if (!$idJob || !in_array($date, $this->crewHoursDates(), true)) {
			return false;
		}

		$jobs = $this->payrollModel->get_crew_hours_jobs($date, $this->crewHoursSupervisorFilter());

		return in_array($idJob, array_map('intval', array_column($jobs, 'id_job')), true);
	}

	/**
	 * Administracion de periodos de payroll por ano
	 * @since 26/10/2026
	 */
	public function periods($year = null)
	{
		$year = (int)($year ?: date('Y'));

		$data['year']               = $year;
		$data['info']               = $this->payrollModel->get_periods_with_weeks($year);
		$data['taskSummary']        = $this->payrollModel->get_year_task_summary($year);
		$data['generatedPaystubs']  = $this->payrollModel->count_generated_paystubs_year($year);
		$data['canGenerate']        = session()->get('rol') == ID_ROL_SUPER_ADMIN;

		return $this->render('App\Modules\Payroll\Views\periods_list', $data);
	}

	/**
	 * Genera (o regenera) los periodos de 14 dias del ano (PayPeriodCalendar)
	 * @since 26/10/2026
	 */
	public function generate_year_periods()
	{
		$year = (int)$this->request->getPost('year');

		if (session()->get('rol') != ID_ROL_SUPER_ADMIN) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Only the super admin can generate periods.']);
		}
		if ($year < 2026 || $year > (int)date('Y') + 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid year.']);
		}
		if ($this->payrollModel->count_generated_paystubs_year($year) > 0) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'This year already has generated paystubs, periods cannot be regenerated.']);
		}
		$overlapping = $this->payrollModel->get_overlapping_periods($year);
		if ($this->payrollModel->count_generated_paystubs_periods(array_column($overlapping, 'id_period')) > 0) {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'The new periods overlap periods of another year that already have generated paystubs: ' . implode(', ', array_column($overlapping, 'period')),
			]);
		}

		if ($this->payrollModel->generateYearPeriods($year)) {
			$msj = 'The ' . count(\App\Libraries\PayPeriodCalendar::forYear($year)) . ' periods for ' . $year . ' were generated and approved.';
			if ($overlapping) {
				$msj .= ' Overlapping periods of another year were deleted: ' . esc(implode(', ', array_column($overlapping, 'period'))) . '.';
			}
			session()->setFlashdata('retornoExito', $msj . ' Now assign the payroll records.');
			return $this->response->setJSON(['status' => 'success']);
		}

		session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		return $this->response->setJSON(['status' => 'error', 'message' => 'Error generating the periods.']);
	}

	/**
	 * Cargo modal - editar la mitad del periodo (fin de la semana 1)
	 * @since 26/10/2026
	 */
	public function cargarModalPeriod()
	{
		$idPeriod = (int)$this->request->getPost('idPeriod');
		$period   = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		$weeks    = $this->generalModel->get_weak_period(['idPeriod' => $idPeriod]);

		$data['period'] = $period ? $period[0] : null;
		$data['weeks']  = [];
		foreach ($weeks ?: [] as $week) {
			$data['weeks'][$week['weak_number']] = $week;
		}

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_period', $data));
	}

	/**
	 * Guarda la nueva mitad del periodo y reasigna los registros de ese periodo
	 * @since 26/10/2026
	 */
	public function save_period_weeks()
	{
		$idPeriod = (int)$this->request->getPost('hddIdPeriod');
		$weak1End = (string)$this->request->getPost('weak_1_finish');

		$period = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		if (!$period) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Period not found.']);
		}
		$period = $period[0];

		if ($period['approved'] == 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The period is approved, set it back to pending to edit the weeks.']);
		}

		$date = \DateTime::createFromFormat('Y-m-d', $weak1End);
		if (!$date || $date->format('Y-m-d') !== $weak1End || $weak1End < $period['date_start'] || $weak1End >= $period['date_finish']) {
			return $this->response->setJSON([
				'status'  => 'error',
				'message' => 'Week 1 must end between ' . $period['date_start'] . ' and the day before ' . $period['date_finish'] . '.',
			]);
		}

		if ($this->payrollModel->updatePeriodWeeks($period, $weak1End)) {
			$this->payrollModel->assignTasksToPeriods((int)$period['year_period'], $idPeriod);
			session()->setFlashdata('retornoExito', 'Weeks updated for period ' . $period['period'] . '.');
			return $this->response->setJSON(['status' => 'success']);
		}

		session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the weeks.']);
	}

	/**
	 * Aprobar o devolver a pendiente un periodo
	 * @since 26/10/2026
	 */
	public function approve_period()
	{
		$idPeriod = (int)$this->request->getPost('idPeriod');
		$approved = (int)$this->request->getPost('approved') === 1 ? 1 : 0;

		$period = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		if (!$period) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Period not found.']);
		}

		if ($approved === 0) {
			$paystubs = $this->generalModel->get_paystub_by_period(['idPeriod' => $idPeriod]) ?: [];
			if (in_array(1, array_map('intval', array_column($paystubs, 'commit')), true)) {
				return $this->response->setJSON(['status' => 'error', 'message' => 'The period has generated paystubs, it cannot go back to pending.']);
			}
		}

		if ($this->payrollModel->updatePeriodApproval($idPeriod, $approved)) {
			session()->setFlashdata('retornoExito', 'Period ' . $period[0]['period'] . ($approved ? ' approved.' : ' set back to pending.'));
			return $this->response->setJSON(['status' => 'success']);
		}

		session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		return $this->response->setJSON(['status' => 'error', 'message' => 'Error updating the period.']);
	}

	/**
	 * Asigna el periodo correcto a todos los registros de horas del ano
	 * @since 26/10/2026
	 */
	public function assign_task_periods()
	{
		$year = (int)$this->request->getPost('year');

		if (!$this->generalModel->get_period(['year_period' => $year])) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'There are no periods for ' . $year . '.']);
		}

		$updated = $this->payrollModel->assignTasksToPeriods($year);
		$summary = $this->payrollModel->get_year_task_summary($year);

		$msj = 'Payroll records ' . $year . ' reviewed: ' . (int)$summary['total'] . '. ';
		$msj .= $updated > 0
			? $updated . ' were moved to their correct period.'
			: 'All of them were already in their correct period.';
		if ((int)$summary['unassigned'] > 0) {
			$msj .= ' <strong>' . (int)$summary['unassigned'] . ' records have no period for their date.</strong>';
		}

		session()->setFlashdata('retornoExito', $msj);

		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Payroll form search
	 * @since 10/02/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function payrollSearchForm($contractType = 'x', $idPeriod = 'x', $idEmployee = '')
	{
		$actualYear       = date('Y');
		$data['infoPeriod'] = $this->generalModel->get_period(['year_period' => $actualYear]);
		$data['periodLabels'] = $this->periodLabels($data['infoPeriod'] ?: []);
		$data['years']        = $this->payrollModel->get_period_years();

		$view = 'App\Modules\Payroll\Views\form_search';

		if (($contractType !== 'x' && $idPeriod !== 'x') || $this->request->is('post') ) {
			if ($idPeriod !== 'x') {
				$data['contractType'] = $contractType;
				$data['idPeriod']     = $idPeriod;
				$data['idEmployee']   = $idEmployee;
			}

			// Bonus / Bank Time Bonus (solo empleados): pantalla propia del bono
			$paystubType = (int)$this->request->getPost('paystubType');
			if ($this->request->getPost('period') && in_array($paystubType, [PAYSTUB_BONUS, PAYSTUB_BANK_TIME_BONUS], true)) {
				return redirect()->to(base_url('payroll/bonusPaystub/' . $paystubType . '/' . (int)$this->request->getPost('period') . '/' . (int)$this->request->getPost('employee')));
			}

			if ($this->request->getPost('period')) {
				$data['contractType'] = $this->request->getPost('contractType');
				$data['idPeriod']     = $this->request->getPost('period');
				$data['idEmployee']   = $this->request->getPost('employee');
			}

			$data['infoPeriod']     = $this->generalModel->get_period(['idPeriod' => $data['idPeriod']]);
			$data['infoWeakPeriod'] = $this->generalModel->get_weak_period(['idPeriod' => $data['idPeriod']]);

			$data['periodNumber'] = $data['infoPeriod'] ? $this->period_number($data['infoPeriod'][0]) : null;

			$data['info'] = $this->generalModel->get_users_by_period([
				'idPeriod'              => $data['idPeriod'],
				'idEmployee'            => $data['idEmployee'],
				'employee_subcontractor' => $data['contractType'],
			]);

			// Las vistas list_payroll* consultan el modelo por cada empleado (logica heredada de CI3)
			$data['generalModel'] = $this->generalModel;
			// ?useCurrent=<idUser>: el borrador de ese empleado se recalcula con su rate y tipo actuales (se guardan al dar Apply)
			$data['useCurrentFor'] = (int)$this->request->getGet('useCurrent');

			$cppSettings         = $data['infoPeriod'] ? $this->payrollModel->get_cpp_settings(['year' => $data['infoPeriod'][0]['year_period']]) : false;
			$data['cppSettings'] = $cppSettings ? $cppSettings[0] : null;
			$eiSettings          = $data['infoPeriod'] ? $this->payrollModel->get_ei_settings(['year' => $data['infoPeriod'][0]['year_period']]) : false;
			$data['eiSettings']  = $eiSettings ? $eiSettings[0] : null;
			$taxTables           = $data['infoPeriod'] ? $this->payrollModel->get_tax_tables(['year' => $data['infoPeriod'][0]['year_period']]) : false;
			$data['taxTablesReady'] = $taxTables && count($taxTables) == 2;
			// list_payroll busca la fila de las tablas de impuestos por empleado
			$data['payrollModel'] = $this->payrollModel;

			$view = $data['contractType'] == 2
				? 'App\Modules\Payroll\Views\list_payroll'
				: 'App\Modules\Payroll\Views\list_payroll_subcontractor';
		}

		$data['dashboardURL'] = $this->session->get('dashboardURL');

		return $this->renderTopOnly($view, $data);
	}

	/**
	 * Save paystub
	 * @since 21/2/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function save_paystub()
	{
		$post         = $this->request->getPost();
		$contractType = $post['contractType'];
		$idPeriod     = $post['period'];
		$idEmployee   = $post['employee'];
		$btnGenerate  = $post['btnGenerate'] ?? null;
		$idUser       = (int)($post['hddIdUser'] ?? 0);
		$idPaystubPeriod = (int)($post['hddIdPeriod'] ?? 0);
		$backUrl      = base_url('payroll/payrollSearchForm/' . $contractType . '/' . $idPeriod . '/' . $idEmployee);

		$infoPeriod = $this->generalModel->get_period(['idPeriod' => $idPaystubPeriod]);
		if (!$infoPeriod || $infoPeriod[0]['approved'] != 1) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> The period must be approved before saving paystubs.');
			return redirect()->to($backUrl);
		}

		// Un paystub generado (commit 1) ya no se puede volver a guardar
		$post['paystubType'] = PAYSTUB_REGULAR;
		$infoPaystub = $this->generalModel->get_paystub_by_period(['idEmployee' => $idUser, 'idPeriod' => $idPaystubPeriod, 'paystubType' => PAYSTUB_REGULAR]);
		$post['hddIdPaytsub'] = $infoPaystub ? $infoPaystub[0]['id_paystub'] : '';
		if ($infoPaystub && $infoPaystub[0]['commit'] == 1) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> This paystub was already generated.');
			return redirect()->to($backUrl);
		}

		// Bank Time: se recalcula con el saldo actual del banco, no con lo que trae el formulario
		$bankTime = null;
		$infoUser = $this->generalModel->get_user(['idUser' => $idUser]);
		$post['hddBankTimeBalance'] = 0;
		if ($contractType == 2 && $infoUser && $infoUser[0]['bank_time'] == 1) {
			$bankTime = BankTimeCalculator::calculate(
				(float)($post['hddTotalWorkedHours'] ?? 0),
				$this->generalModel->get_bank_time_balance($idUser)
			);
			// Si el saldo cambio desde que se cargo la pagina, las horas pagadas ya no coinciden
			if (abs($bankTime['paid_hours'] - (float)($post['hddRegularHours'] ?? 0)) > 0.001 || (float)($post['hddOvertimeHours'] ?? 0) != 0) {
				session()->setFlashdata('retornoError', '<strong>Error!!!</strong> The bank time balance changed since the page was loaded. Review the paystub and save again.');
				return redirect()->to($backUrl);
			}
			$post['hddBankTimeBalance'] = $bankTime['balance'];
		}

		// Empleados: EE CPP, EE CPP2 y EE EI se calculan en el servidor con la configuracion del ano
		if ($contractType == 2) {
			// Gross Salary confirmado con QuickBooks: 1 = coincide con el calculado, 2 = se ingresa el valor de QuickBooks
			$grossCalculated = round((float)($post['hddCostRegularSalary'] ?? 0) + (float)($post['hddCostOvertime'] ?? 0) + (float)($post['hddCostVacation'] ?? 0), 2);
			$quickbooksCheck = (int)($post['quickbooks_check'] ?? 0);
			$quickbooksGross = $post['quickbooks_gross_salary'] ?? '';

			if ($quickbooksCheck == 1) {
				$post['gross_salary'] = $grossCalculated;
			} elseif ($quickbooksCheck == 2 && is_numeric($quickbooksGross) && $quickbooksGross > 0) {
				$post['gross_salary'] = round((float)$quickbooksGross, 2);
			} else {
				session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Confirm the Gross Salary with QuickBooks, or enter the QuickBooks value.');
				return redirect()->to(base_url('payroll/payrollSearchForm/' . $contractType . '/' . $idPeriod . '/' . $idEmployee));
			}
			$post['quickbooks_check'] = $quickbooksCheck;

			$error = $this->apply_employee_taxes($post, (int)$infoPeriod[0]['year_period']);
			if ($error) {
				session()->setFlashdata('retornoError', '<strong>Error!!!</strong> ' . $error);
				return redirect()->to($backUrl);
			}
		}

		if ($idPaystub = $this->payrollModel->savePaystub($post)) {
			session()->setFlashdata('retornoExito', 'You have saved the Paystub!!');

			if (isset($btnGenerate)) {
				// un solo movimiento del banco por paystub
				if ($bankTime && $bankTime['movement'] !== '' && !$this->generalModel->get_bank_time(['idPaystub' => $idPaystub])) {
					$this->generalModel->saveBankTimeBalance([
						'idPeriod'            => $idPaystubPeriod,
						'idEmployee'          => $idUser,
						'idPaystub'           => $idPaystub,
						'bankTimeAdd'         => $bankTime['to_bank'],
						'bankTimeSubtract'    => $bankTime['from_bank'],
						'bankNewBalance'      => $bankTime['new_balance'],
						'observation'         => 'Paystub generated',
					]);
				}

				$this->payrollModel->updateTaskStatus($post);
				$this->update_total_yearly($post);
			}
		} else {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		}

		return redirect()->to(base_url('payroll/payrollSearchForm/' . $contractType . '/' . $idPeriod . '/' . $idEmployee));
	}

	/**
	 * Paystub de bonificacion: Bonus (solo Gross Salary, sin horas) o Bank Time Bonus
	 * (con el Gross Salary se calculan las horas que salen del bank time). Un bono de cada tipo por empleado y periodo.
	 * @since 06/12/2026
	 */
	public function bonusPaystub($paystubType, $idPeriod, $idEmployee)
	{
		$paystubType = (int)$paystubType;
		$infoPeriod  = $this->generalModel->get_period(['idPeriod' => (int)$idPeriod]);
		$infoUser    = $this->generalModel->get_user(['idUser' => (int)$idEmployee]);
		if (!in_array($paystubType, [PAYSTUB_BONUS, PAYSTUB_BANK_TIME_BONUS], true) || !$infoPeriod || !$infoUser || $infoUser[0]['employee_subcontractor'] != 2) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Select the period and the employee for the bonus.');
			return redirect()->to(base_url('payroll/payrollSearchForm'));
		}
		$year = (int)$infoPeriod[0]['year_period'];

		$data['paystubType'] = $paystubType;
		$data['infoPeriod']  = $infoPeriod;
		$data['infoUser']    = $infoUser[0];
		$data['bonuses']     = $this->generalModel->get_paystub_by_period([
			'idEmployee'  => (int)$idEmployee,
			'idPeriod'    => (int)$idPeriod,
			'paystubType' => [PAYSTUB_BONUS, PAYSTUB_BANK_TIME_BONUS],
		]) ?: [];

		// un solo bono de cada tipo por empleado y periodo: si ya existe se abre, si no se crea uno nuevo
		$data['infoPaystub'] = false;
		foreach ($data['bonuses'] as $bonus) {
			if ((int)$bonus['paystub_type'] === $paystubType) {
				$data['infoPaystub'] = [$bonus];
				break;
			}
		}

		$data['bankTimeBalance'] = $this->generalModel->get_bank_time_balance((int)$idEmployee);
		$data['infoTotalYear']   = $this->generalModel->get_total_yearly(['idUser' => (int)$idEmployee, 'year' => $year]);

		$cppSettings            = $this->payrollModel->get_cpp_settings(['year' => $year]);
		$data['cppSettings']    = $cppSettings ? $cppSettings[0] : null;
		$eiSettings             = $this->payrollModel->get_ei_settings(['year' => $year]);
		$data['eiSettings']     = $eiSettings ? $eiSettings[0] : null;
		$taxTables              = $this->payrollModel->get_tax_tables(['year' => $year]);
		$data['taxTablesReady'] = $taxTables && count($taxTables) == 2;
		$data['payrollModel']   = $this->payrollModel;
		$data['dashboardURL']   = $this->session->get('dashboardURL');

		return $this->renderTopOnly('App\Modules\Payroll\Views\list_paystub_bonus', $data);
	}

	/**
	 * Guarda el bono (Apply = borrador, Generate = generado). Taxes igual que el paystub regular;
	 * al generar se acumula en el ano y el Bank Time Bonus descuenta las horas del bank time.
	 * @since 06/12/2026
	 */
	public function save_bonus_paystub()
	{
		$post        = $this->request->getPost();
		$paystubType = (int)($post['paystubType'] ?? 0);
		$idUser      = (int)($post['hddIdUser'] ?? 0);
		$idPeriod    = (int)($post['hddIdPeriod'] ?? 0);
		$idPaystub   = (int)($post['hddIdPaytsub'] ?? 0);
		$btnGenerate = $post['btnGenerate'] ?? null;
		$backUrl     = base_url('payroll/bonusPaystub/' . $paystubType . '/' . $idPeriod . '/' . $idUser);
		$fail        = function (string $message) use ($backUrl) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> ' . $message);
			return redirect()->to($backUrl);
		};

		$infoPeriod = $this->generalModel->get_period(['idPeriod' => $idPeriod]);
		$infoUser   = $this->generalModel->get_user(['idUser' => $idUser]);
		if (!in_array($paystubType, [PAYSTUB_BONUS, PAYSTUB_BANK_TIME_BONUS], true) || !$infoPeriod || !$infoUser || $infoUser[0]['employee_subcontractor'] != 2) {
			return $fail('Invalid bonus.');
		}
		if ($infoPeriod[0]['approved'] != 1) {
			return $fail('The period must be approved before saving paystubs.');
		}

		// un solo bono de cada tipo por empleado y periodo
		if (!$idPaystub && $this->generalModel->get_paystub_by_period(['idEmployee' => $idUser, 'idPeriod' => $idPeriod, 'paystubType' => $paystubType])) {
			return $fail('The employee already has a ' . ($paystubType === PAYSTUB_BONUS ? 'Bonus' : 'Bank Time Bonus') . ' in this period.');
		}

		// un bono guardado: debe ser del mismo empleado, periodo y tipo, y no estar generado
		if ($idPaystub) {
			$saved = $this->generalModel->get_paystub_by_period(['idPaytsub' => $idPaystub]);
			if (!$saved || $saved[0]['fk_id_employee'] != $idUser || $saved[0]['fk_id_period'] != $idPeriod || $saved[0]['paystub_type'] != $paystubType) {
				return $fail('Invalid bonus.');
			}
			if ($saved[0]['commit'] == 1) {
				return $fail('This paystub was already generated.');
			}
		}

		$gross = $post['bonus_gross_salary'] ?? '';
		if (!is_numeric($gross) || $gross <= 0) {
			return $fail('Enter the Gross Salary of the bonus.');
		}
		$gross = round((float)$gross, 2);

		$user = $infoUser[0];
		$post = array_merge($post, [
			'paystubType'          => $paystubType,
			'hddIdPaytsub'         => $idPaystub ?: '',
			'hddYear'              => $infoPeriod[0]['year_period'],
			'hddEmployeeRate'      => $user['employee_rate'],
			'hddEmployeeType'      => $user['employee_type'],
			'hddTotalWorkedHours'  => 0,
			'hddRegularHours'      => 0,
			'hddOvertimeHours'     => 0,
			'hddCostRegularSalary' => 0,
			'hddCostOvertime'      => 0,
			'hddCostVacation'      => 0,
			'hddBankTimeBalance'   => 0,
			'gross_salary'         => $gross,
			'quickbooks_check'     => 0,
		]);

		// Bank Time Bonus: horas del banco calculadas para atras con el saldo actual
		$bonusBank = null;
		if ($paystubType === PAYSTUB_BANK_TIME_BONUS) {
			if ($user['bank_time'] != 1) {
				return $fail('The employee is not using Bank Time.');
			}
			$bonusBank = BankTimeCalculator::bonus(
				$gross,
				(float)$user['employee_rate'],
				BankTimeCalculator::vacationRate($user['employee_type']),
				$this->generalModel->get_bank_time_balance($idUser)
			);
			if ($bonusBank['error']) {
				return $fail($bonusBank['error']);
			}
			$post['hddRegularHours']      = $bonusBank['hours'];
			$post['hddCostRegularSalary'] = $bonusBank['cost_regular'];
			$post['hddCostVacation']      = $bonusBank['cost_vacation'];
			$post['hddBankTimeBalance']   = $bonusBank['balance'];
		}

		$error = $this->apply_employee_taxes($post, (int)$infoPeriod[0]['year_period']);
		if ($error) {
			return $fail($error);
		}

		$idPaystub = $this->payrollModel->savePaystub($post);
		if (!$idPaystub) {
			return $fail('Ask for help');
		}
		session()->setFlashdata('retornoExito', 'You have saved the Bonus!!');

		if (isset($btnGenerate)) {
			if ($bonusBank && !$this->generalModel->get_bank_time(['idPaystub' => $idPaystub])) {
				$this->generalModel->saveBankTimeBalance([
					'idPeriod'         => $idPeriod,
					'idEmployee'       => $idUser,
					'idPaystub'        => $idPaystub,
					'bankTimeAdd'      => 0,
					'bankTimeSubtract' => $bonusBank['hours'],
					'bankNewBalance'   => $bonusBank['new_balance'],
					'observation'      => 'Bank Time Bonus',
				]);
			}
			$this->update_total_yearly($post);
		}

		return redirect()->to($backUrl);
	}

	/**
	 * Borra un bono en borrador (AJAX)
	 * @since 06/12/2026
	 */
	public function delete_bonus_paystub()
	{
		$idPaystub = (int)$this->request->getPost('idPaystub');

		if ($this->payrollModel->deleteBonusDraft($idPaystub)) {
			session()->setFlashdata('retornoExito', 'The bonus draft was deleted.');
			return $this->response->setJSON(['status' => 'success']);
		}

		return $this->response->setJSON(['status' => 'error', 'message' => 'Only bonus drafts can be deleted.']);
	}

	/**
	 * Acumula el paystub generado en payroll_total_yearly (con el registro actual del ano, no el de la pagina)
	 * @since 06/12/2026
	 */
	protected function update_total_yearly(array $post): void
	{
		$infoTotalYear = $this->generalModel->get_total_yearly([
			'idUser' => $post['hddIdUser'],
			'year'   => $post['hddYear'],
		]);
		$post['hddIdTotalYearly'] = $infoTotalYear ? $infoTotalYear[0]['id_total_yearly'] : '';
		$this->payrollModel->updatePayrollTotalYearly($post, $infoTotalYear);
	}

	/**
	 * EE CPP, EE CPP2, EE EI y TAX del empleado, calculados en el servidor con la configuracion del ano.
	 * Los campos editados a mano (manual[]) guardan el valor ingresado. Requiere $post['gross_salary'].
	 * @since 06/12/2026 (sale de save_paystub para usarlo tambien en los bonos)
	 * @return string|null mensaje de error
	 */
	protected function apply_employee_taxes(array &$post, int $year): ?string
	{
		// Federal y Provincial siempre se calculan; el Total Tax (su suma) si se puede ajustar a mano
		$manualLabels = ['ee_cpp' => 'CPP', 'ee_cpp2' => 'CPP2', 'ee_ei' => 'EI', 'tax' => 'Total Tax'];
		$manual       = array_values(array_intersect(array_keys($manualLabels), (array)($post['manual'] ?? [])));
		$manualValues = [];
		foreach ($manual as $field) {
			$value = trim((string)($post[$field] ?? ''));
			if (!is_numeric($value) || $value < 0) {
				return 'Enter a valid amount for ' . $manualLabels[$field] . '.';
			}
			$manualValues[$field] = round((float)$value, 2);
		}
		$post['manual_deductions'] = $manual ? implode(',', $manual) : null;

		$cpp = $this->calculate_cpp($post, $year);
		if ($cpp === false) {
			return 'There is no CPP configuration for ' . $year . '.';
		}
		$post['ee_cpp']  = $manualValues['ee_cpp'] ?? $cpp['ee_cpp'];
		$post['ee_cpp2'] = $manualValues['ee_cpp2'] ?? $cpp['ee_cpp2'];

		$ei = $this->calculate_ei($post, $year);
		if ($ei === false) {
			return 'There is no EI configuration for ' . $year . '.';
		}
		$post['ee_ei'] = $manualValues['ee_ei'] ?? $ei['ee_ei'];

		// TAX = Federal + Provincial de las tablas de la CRA con el claim code elegido (CC1 por defecto)
		// Si el Total Tax se ingresa a mano se puede guardar aunque el pago este fuera de la tabla
		$claimCode = (int)($post['claim_code'] ?? TaxTableCalculator::DEFAULT_CLAIM_CODE);
		$taxes     = $this->calculate_tax((float)$post['gross_salary'], $year, $claimCode);
		if ($taxes['error'] && !isset($manualValues['tax'])) {
			return $taxes['error'];
		}
		$post['claim_code']     = $claimCode;
		$post['federal_tax']    = (float)($taxes['federal_tax'] ?? 0);
		$post['provincial_tax'] = (float)($taxes['provincial_tax'] ?? 0);
		$post['tax']            = $manualValues['tax'] ?? round($post['federal_tax'] + $post['provincial_tax'], 2);

		return null;
	}

	/**
	 * EE CPP / EE CPP2 / EE EI para un Gross Salary (AJAX), al cambiar el valor confirmado con QuickBooks
	 * @since 27/10/2026
	 */
	public function calculateCpp()
	{
		$gross = $this->request->getPost('gross');
		if (!is_numeric($gross) || $gross < 0) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid Gross Salary.']);
		}

		$post = [
			'gross_salary' => round((float)$gross, 2),
			'hddIdUser'    => $this->request->getPost('idUser'),
		];
		$year = (int)$this->request->getPost('year');

		$cpp = $this->calculate_cpp($post, $year);
		if ($cpp === false) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'There is no CPP configuration for this year.']);
		}
		$ei = $this->calculate_ei($post, $year);
		if ($ei === false) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'There is no EI configuration for this year.']);
		}
		$taxes = $this->calculate_tax($post['gross_salary'], $year, (int)($this->request->getPost('claimCode') ?? TaxTableCalculator::DEFAULT_CLAIM_CODE));
		$money = fn($value) => $value === null ? '' : number_format($value, 2, '.', '');

		return $this->response->setJSON([
			'status'  => 'success',
			'ee_cpp'  => number_format($cpp['ee_cpp'], 2, '.', ''),
			'ee_cpp2' => number_format($cpp['ee_cpp2'], 2, '.', ''),
			'ee_ei'   => number_format($ei['ee_ei'], 2, '.', ''),
			'er_ei'   => number_format($ei['er_ei'], 2, '.', ''),
			'federal_tax'    => $money($taxes['federal_tax']),
			'provincial_tax' => $money($taxes['provincial_tax']),
			'tax_error'      => $taxes['error'],
			'formulas' => [
				'ee_cpp'         => $cpp['formulas']['ee_cpp'],
				'ee_cpp2'        => $cpp['formulas']['ee_cpp2'],
				'ee_ei'          => $ei['formula'],
				'federal_tax'    => $taxes['formulas']['federal_tax'],
				'provincial_tax' => $taxes['formulas']['provincial_tax'],
			],
		]);
	}

	/**
	 * Federal y Provincial tax del paystub con las tablas de la CRA del ano
	 * @since 27/10/2026
	 * @return array{federal_tax: ?float, provincial_tax: ?float, tax: ?float, error: ?string, formulas: array}
	 */
	protected function calculate_tax(float $gross, int $year, int $claimCode): array
	{
		$federalRow    = $this->payrollModel->get_tax_table_row($year, 'federal', $gross);
		$provincialRow = $this->payrollModel->get_tax_table_row($year, 'provincial', $gross);

		$result = TaxTableCalculator::calculate($federalRow, $provincialRow, $gross, $claimCode);
		$tables = $this->payrollModel->get_tax_tables(['year' => $year]);
		if (!$tables || count($tables) < 2) {
			$result['error'] = 'There are no Federal and Provincial tax tables for ' . $year . '.';
		}
		$result['formulas'] = [
			'federal_tax'    => TaxTableCalculator::explain($federalRow, $gross, $claimCode),
			'provincial_tax' => TaxTableCalculator::explain($provincialRow, $gross, $claimCode),
		];
		return $result;
	}

	/**
	 * Calcula EE EI del paystub con la configuracion del ano y el EI acumulado del empleado
	 * @since 27/10/2026
	 * @return array|false
	 */
	protected function calculate_ei(array $post, int $year)
	{
		$settings = $this->payrollModel->get_ei_settings(['year' => $year]);
		if (!$settings) {
			return false;
		}

		$totalYear = $this->generalModel->get_total_yearly(['idUser' => $post['hddIdUser'] ?? '', 'year' => $year]);

		$args = [
			$settings[0],
			(float)$post['gross_salary'],
			$totalYear ? (float)$totalYear[0]['total_year_ee_ei'] : 0,
		];

		return EiCalculator::calculate(...$args) + ['formula' => EiCalculator::explain(...$args)];
	}

	/**
	 * Calcula EE CPP / EE CPP2 del paystub con la configuracion del ano y el acumulado anual del empleado
	 * @since 26/10/2026
	 * @return array|false
	 */
	protected function calculate_cpp(array $post, int $year)
	{
		$settings = $this->payrollModel->get_cpp_settings(['year' => $year]);
		if (!$settings) {
			return false;
		}

		$gross = isset($post['gross_salary'])
			? (float)$post['gross_salary']
			: (float)($post['hddCostRegularSalary'] ?? 0) + (float)($post['hddCostOvertime'] ?? 0) + (float)($post['hddCostVacation'] ?? 0);

		$totalYear = $this->generalModel->get_total_yearly(['idUser' => $post['hddIdUser'] ?? '', 'year' => $year]);
		$totalYear = $totalYear ? $totalYear[0] : [];

		$args = [
			$settings[0],
			$gross,
			(float)($totalYear['total_year_gross_salary'] ?? 0),
			(float)($totalYear['total_year_ee_cpp'] ?? 0),
			(float)($totalYear['total_year_ee_cpp2'] ?? 0),
		];

		return CppCalculator::calculate(...$args) + ['formulas' => CppCalculator::explain(...$args)];
	}

	/**
	 * Configuracion CPP / CPP2 por ano
	 * @since 26/10/2026
	 */
	public function cppSettings()
	{
		$data['info']    = $this->payrollModel->get_cpp_settings();
		$data['canEdit'] = session()->get('rol') == ID_ROL_SUPER_ADMIN;

		return $this->render('App\Modules\Payroll\Views\cpp_settings_list', $data);
	}

	/**
	 * Cargo modal - formulario configuracion CPP
	 * @since 26/10/2026
	 */
	public function cargarModalCppSettings()
	{
		$idCppSetting        = $this->request->getPost('idCppSetting');
		$data['information'] = false;

		if ($idCppSetting !== null && $idCppSetting !== 'x') {
			$info                = $this->payrollModel->get_cpp_settings(['idCppSetting' => (int)$idCppSetting]);
			$data['information'] = $info ? $info[0] : false;
		}

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_cpp_settings', $data));
	}

	/**
	 * Guardar configuracion CPP; si el ano no tiene periodos se generan los 24
	 * @since 26/10/2026
	 */
	public function save_cpp_settings()
	{
		$post         = $this->request->getPost();
		$idCppSetting = $post['hddIdCppSetting'] ?? '';
		$year         = (int)($post['year'] ?? 0);

		if (session()->get('rol') != ID_ROL_SUPER_ADMIN) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Only the super admin can change the CPP configuration.']);
		}
		if ($year < 2026 || $year > (int)date('Y') + 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid year.']);
		}

		$fields = ['basic_exemption', 'contribution_rate', 'max_contribution', 'ympe', 'yampe', 'cpp2_rate', 'cpp2_max_contribution'];
		foreach ($fields as $field) {
			if (!isset($post[$field]) || !is_numeric($post[$field]) || (float)$post[$field] < 0) {
				return $this->response->setJSON(['status' => 'error', 'message' => 'All values are required and must be positive numbers.']);
			}
		}
		if ((float)$post['contribution_rate'] > 100 || (float)$post['cpp2_rate'] > 100) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The rates are percentages, e.g. 5.95']);
		}
		if ((float)$post['yampe'] <= (float)$post['ympe']) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The YAMPE must be greater than the YMPE.']);
		}

		$existing = $this->payrollModel->get_cpp_settings(['year' => $year]);
		if ($existing && $existing[0]['id_cpp_setting'] != $idCppSetting) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'There is already a configuration for ' . $year . '.']);
		}

		if (!$this->payrollModel->saveCppSettings($post)) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the configuration.']);
		}

		$msj = 'CPP configuration for ' . $year . ' saved.';
		if (!$this->generalModel->get_period(['year_period' => $year])) {
			if ($this->payrollModel->generateYearPeriods($year)) {
				$msj .= ' The periods for ' . $year . ' were generated and approved, review them in Payroll Periods.';
			} else {
				$msj .= ' Error generating the periods, generate them from Payroll Periods.';
			}
		}

		session()->setFlashdata('retornoExito', $msj);
		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Configuracion EI por ano
	 * @since 27/10/2026
	 */
	public function eiSettings()
	{
		$data['info']    = $this->payrollModel->get_ei_settings();
		$data['canEdit'] = session()->get('rol') == ID_ROL_SUPER_ADMIN;

		return $this->render('App\Modules\Payroll\Views\ei_settings_list', $data);
	}

	/**
	 * Cargo modal - formulario configuracion EI
	 * @since 27/10/2026
	 */
	public function cargarModalEiSettings()
	{
		$idEiSetting         = $this->request->getPost('idEiSetting');
		$data['information'] = false;

		if ($idEiSetting !== null && $idEiSetting !== 'x') {
			$info                = $this->payrollModel->get_ei_settings(['idEiSetting' => (int)$idEiSetting]);
			$data['information'] = $info ? $info[0] : false;
		}

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_ei_settings', $data));
	}

	/**
	 * Guardar configuracion EI
	 * @since 27/10/2026
	 */
	public function save_ei_settings()
	{
		$post        = $this->request->getPost();
		$idEiSetting = $post['hddIdEiSetting'] ?? '';
		$year        = (int)($post['year'] ?? 0);

		if (session()->get('rol') != ID_ROL_SUPER_ADMIN) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Only the super admin can change the EI configuration.']);
		}
		if ($year < 2026 || $year > (int)date('Y') + 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid year.']);
		}

		foreach (['max_insurable_earnings', 'rate'] as $field) {
			if (!isset($post[$field]) || !is_numeric($post[$field]) || (float)$post[$field] <= 0) {
				return $this->response->setJSON(['status' => 'error', 'message' => 'All values are required and must be positive numbers.']);
			}
		}
		if ((float)$post['rate'] > 100) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The rate is a percentage, e.g. 1.63']);
		}

		$existing = $this->payrollModel->get_ei_settings(['year' => $year]);
		if ($existing && $existing[0]['id_ei_setting'] != $idEiSetting) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'There is already a configuration for ' . $year . '.']);
		}

		if (!$this->payrollModel->saveEiSettings($post)) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the configuration.']);
		}

		session()->setFlashdata('retornoExito', 'EI configuration for ' . $year . ' saved.');
		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Tablas de impuestos de la CRA (Federal y Provincial) por ano
	 * @since 27/10/2026
	 */
	public function taxTables()
	{
		$data['canEdit'] = session()->get('rol') == ID_ROL_SUPER_ADMIN;

		// agrupadas por ano: [ano => ['federal' => fila, 'provincial' => fila]]
		$data['tables'] = [];
		foreach ($this->payrollModel->get_tax_tables() ?: [] as $table) {
			$data['tables'][$table['year']][$table['table_type']] = $table;
		}

		return $this->render('App\Modules\Payroll\Views\tax_tables_list', $data);
	}

	/**
	 * Cargo modal - subir tabla de impuestos
	 * @since 27/10/2026
	 */
	public function cargarModalTaxTable()
	{
		$data['year']      = $this->request->getPost('year');
		$data['tableType'] = $this->request->getPost('tableType');
		$data['hasTable']  = (bool)$this->payrollModel->get_tax_tables(['year' => (int)$data['year'], 'tableType' => (string)$data['tableType']]);

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_tax_table', $data));
	}

	/**
	 * Descargar una tabla de impuestos como CSV: la cargada para ese ano y tipo,
	 * o la plantilla (solo el encabezado) si todavia no hay ninguna
	 * @since 08/12/2026
	 */
	public function taxTableCsv(int $year, string $tableType)
	{
		if (!in_array((int)session()->get('rol'), [ID_ROL_SUPER_ADMIN, ID_ROL_ACCOUNTING], true)) {
			return redirect()->to(base_url('payroll/taxTables'));
		}
		if (!in_array($tableType, ['federal', 'provincial'], true)) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$rows     = $this->payrollModel->get_tax_table_rows($year, $tableType);
		$fileName = $rows ? "tax_table_{$tableType}_{$year}.csv" : "tax_table_{$tableType}_{$year}_template.csv";

		return $this->response
			->setContentType('text/csv; charset=utf-8')
			->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
			->setBody(TaxTableCalculator::toCsv($rows));
	}

	/**
	 * Subir el CSV de una tabla de impuestos; reemplaza la del mismo ano y tipo
	 * @since 27/10/2026
	 */
	public function save_tax_table()
	{
		$year      = (int)$this->request->getPost('year');
		$tableType = $this->request->getPost('tableType');
		$file      = $this->request->getFile('taxFile');

		if (session()->get('rol') != ID_ROL_SUPER_ADMIN) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Only the super admin can upload tax tables.']);
		}
		if ($year < 2026 || $year > (int)date('Y') + 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid year.']);
		}
		if (!in_array($tableType, ['federal', 'provincial'], true)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Invalid table type.']);
		}
		if (!$file || !$file->isValid() || strtolower($file->getClientExtension()) !== 'csv') {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select a valid CSV file.']);
		}
		if ($file->getSize() > 2 * 1024 * 1024) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The file is too big (2 MB maximum).']);
		}

		try {
			$rows = TaxTableCalculator::parseCsv(file_get_contents($file->getTempName()));
		} catch (InvalidArgumentException $e) {
			return $this->response->setJSON(['status' => 'error', 'message' => esc($e->getMessage())]);
		}

		if (!$this->payrollModel->saveTaxTable($year, $tableType, $file->getClientName(), $rows)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the tax table.']);
		}

		$last = end($rows);
		session()->setFlashdata('retornoExito', ucfirst($tableType) . ' tax table ' . $year . ' loaded: ' . count($rows) . ' rows, pay from 0 to ' . number_format($last['pay_less_than'], 2) . '.');
		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Payroll form search - review paystubs
	 * @since 28/02/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function reviewPaystubs()
	{
		$data['workersList'] = $this->generalModel->get_user(['state' => 1]);

		if ($this->request->is('post')) {
			$data['year']       = $this->request->getPost('year');
			$data['idEmployee'] = $this->request->getPost('employee');

			$data['info'] = $this->generalModel->get_paystub_by_period([
				'year'       => $data['year'],
				'idEmployee' => $data['idEmployee'],
			]);
		}

		$data['dashboardURL'] = $this->session->get('dashboardURL');

		return $this->renderTopOnly('App\Modules\Payroll\Views\form_search_paystubs', $data);
	}

	/**
	 * Payroll form search - review total yearly
	 * @since 28/02/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function reviewYearly()
	{
		$data['workersList'] = $this->generalModel->get_user(['state' => 1]);

		if ($this->request->is('post')) {
			$data['year']       = $this->request->getPost('year');
			$data['idEmployee'] = $this->request->getPost('employee');

			$data['info'] = $this->generalModel->get_total_yearly([
				'year'   => $data['year'],
				'idUser' => $data['idEmployee'],
			]);
		}

		$data['dashboardURL'] = $this->session->get('dashboardURL');

		return $this->renderTopOnly('App\Modules\Payroll\Views\form_search_total_yearly', $data);
	}

	/**
	 * Remittance: detalle por periodo (por empleado) y resumen del ano (por periodo)
	 * GET: year, period (id del periodo o "yearly"), drafts (1 = incluir borradores)
	 * @since 25/11/2026
	 */
	public function remittance()
	{
		if (!in_array((int)session()->get('rol'), [ID_ROL_SUPER_ADMIN, ID_ROL_ACCOUNTING], true)) {
			return redirect()->to(base_url($this->session->get('dashboardURL')));
		}

		$includeDrafts = $this->request->getGet('drafts') == 1;
		$period        = (string)$this->request->getGet('period');
		$year          = (int)$this->request->getGet('year');

		// Si llega un periodo, el ano sale del periodo
		if (ctype_digit($period) && ($periodYear = $this->payrollModel->get_period_year((int)$period))) {
			$year = $periodYear;
		}
		// Solo los anos que tienen periodos; por defecto el actual (o el ultimo que haya)
		$years = $this->payrollModel->get_period_years();
		if (!in_array($year, $years, true)) {
			$year = in_array((int)date('Y'), $years, true) ? (int)date('Y') : (int)(end($years) ?: date('Y'));
		}

		$periods = $this->payrollModel->get_periods_year($year);
		$ids     = array_map('intval', array_column($periods, 'id_period'));

		// Por defecto: el ultimo periodo del ano que ya empezo
		if ($period !== 'yearly' && !in_array((int)$period, $ids, true)) {
			$period = 'yearly';
			foreach ($periods as $p) {
				if ($p['date_start'] <= date('Y-m-d')) {
					$period = (string)$p['id_period'];
				}
			}
		}

		$data = [
			'year'          => $year,
			'years'         => $years,
			'periods'       => $periods,
			'period'        => $period,
			'includeDrafts' => $includeDrafts,
		];

		if ($period === 'yearly') {
			$rows = $this->payrollModel->get_remittance_yearly($year, $includeDrafts);

			$accumulated = 0;
			foreach ($rows as &$row) {
				$accumulated += (float)$row['remittance'];
				$row['accumulated'] = $accumulated;
			}
			unset($row);

			$data['rows']  = $rows;
			$data['total'] = $this->sum_remittance($rows);
		} else {
			$data += $this->remittance_period_data($periods, (int)$period, $includeDrafts);
		}

		$data['summary'] = $this->remittance_summary($data['total']);

		return $this->render('App\Modules\Payroll\Views\remittance', $data);
	}

	/**
	 * Remittance de un periodo: filas por empleado, totales (general, Field y Admin) y periodos vecinos
	 * @since 07/12/2026
	 */
	private function remittance_period_data(array $periods, int $idPeriod, bool $includeDrafts): array
	{
		$pos  = array_search($idPeriod, array_map('intval', array_column($periods, 'id_period')), true);
		$rows = $this->payrollModel->get_remittance_period($idPeriod, $includeDrafts);

		return [
			'currentPeriod' => $periods[$pos],
			'periodNumber'  => $pos + 1,
			'prevPeriod'    => $periods[$pos - 1] ?? null,
			'nextPeriod'    => $periods[$pos + 1] ?? null,
			'rows'          => $rows,
			'total'         => $this->sum_remittance($rows),
			'totalDirect'   => $this->sum_remittance(array_filter($rows, fn($r) => $r['employee_type_paystub'] == 1)),
			'totalAdmin'    => $this->sum_remittance(array_filter($rows, fn($r) => $r['employee_type_paystub'] == 2)),
			'drafts'        => count(array_filter($rows, fn($r) => $r['commit'] == 2)),
			'wcb'           => $this->remittance_wcb($periods[0], $periods[$pos], $includeDrafts),
		];
	}

	/**
	 * WCB - acumulado del ano hasta el periodo (incluido): Direct (Field), Admin y Total
	 * @since 07/12/2026
	 */
	private function remittance_wcb(array $firstPeriod, array $period, bool $includeDrafts): array
	{
		$year  = $this->payrollModel->get_period_year((int)$period['id_period']);
		$empty = $this->sum_remittance([]);
		$wcb   = ['direct' => $empty, 'admin' => $empty, 'total' => $empty];

		foreach ($this->payrollModel->get_remittance_accumulated($year, $period['date_start'], $includeDrafts) as $row) {
			$key = match ($row['employee_type_paystub']) {
				null    => 'total',
				'2', 2  => 'admin',
				default => 'direct',
			};
			$wcb[$key] = array_map('floatval', $row);
		}
		$wcb['dateStart'] = $firstPeriod['date_start'];
		$wcb['dateFinish'] = $period['date_finish'];

		return $wcb;
	}

	/**
	 * Resumen del remittance (CPP, EI, Tax) y comparacion con QuickBooks
	 * @since 07/12/2026
	 */
	private function remittance_summary(array $t): array
	{
		$summary = [
			'cpp'      => $t['ee_cpp'] + $t['ee_cpp2'] + $t['er_cpp'] + $t['er_cpp2'],
			'ei'       => $t['ee_ei'] + $t['er_ei'],
			'tax'      => $t['tax'],
			// Canada Life: el empleador aporta lo mismo que se descuenta al empleado
			'employee' => $t['ee_cpp'] + $t['ee_cpp2'] + $t['ee_ei'] + $t['tax'] + $t['gwl_deductions'],
			'employer' => $t['er_cpp'] + $t['er_cpp2'] + $t['er_ei'] + $t['gwl_deductions'],
		];
		$summary['total'] = $summary['cpp'] + $summary['ei'] + $summary['tax'];

		return $summary;
	}

	/**
	 * Remittance de un periodo en PDF (descarga), con el nombre del voucher:
	 * "VCI - Payroll Remittance Voucher - P 024 - Nov 08 - Nov 21, 2026 - $26,652.63.pdf"
	 * GET: drafts (1 = incluir borradores)
	 * @since 07/12/2026
	 */
	public function remittancePDF($idPeriod)
	{
		if (!in_array((int)session()->get('rol'), [ID_ROL_SUPER_ADMIN, ID_ROL_ACCOUNTING], true)) {
			return redirect()->to(base_url($this->session->get('dashboardURL')));
		}

		$idPeriod      = (int)$idPeriod;
		$includeDrafts = $this->request->getGet('drafts') == 1;
		$year          = $this->payrollModel->get_period_year($idPeriod);
		if (!$year) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$data = $this->remittance_period_data($this->payrollModel->get_periods_year($year), $idPeriod, $includeDrafts);
		$back = 'payroll/remittance?' . http_build_query(['period' => $idPeriod] + ($includeDrafts ? ['drafts' => 1] : []));
		if (!$data['rows']) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> No paystubs were found for this period.');
			return redirect()->to(base_url($back));
		}

		$data['summary']       = $this->remittance_summary($data['total']);
		$data['includeDrafts'] = $includeDrafts;

		$p          = $data['currentPeriod'];
		$number     = sprintf('%03d', $data['periodNumber']);
		$periodText = date('M d', strtotime($p['date_start'])) . ' - ' . date('M d, Y', strtotime($p['date_finish']));
		$fileName   = 'VCI - Payroll Remittance Voucher - P ' . $number . ' - ' . $periodText
			. ' - $' . number_format($data['summary']['total'], 2) . ($data['drafts'] > 0 ? ' - DRAFT' : '') . '.pdf';

		$builder = new PdfBuilder();
		$pdf     = $builder->createWithHeader(
			'REMITTANCE - PERIOD ' . $data['periodNumber'],
			'Period ' . $data['periodNumber'] . ' - ' . date('l, F d, Y', strtotime($p['date_start'])) . ' - ' . date('l, F d, Y', strtotime($p['date_finish']))
				. ($data['drafts'] > 0 ? "\nDRAFT - includes " . $data['drafts'] . ' draft paystub(s) that have not been generated' : ''),
			'L',
			[10, $data['drafts'] > 0 ? 27 : 24, 10, 14] // la linea DRAFT baja el encabezado
		);
		$pdf->SetTitle(substr($fileName, 0, -4)); // titulo de la pestana del visor
		$pdf->vciFooter = 'V Contracting Inc - Payroll Remittance - Printed ' . date('M d, Y g:i A');
		$pdf->setPrintFooter(true);
		$pdf->writeHTML(view('App\Modules\Payroll\Views\remittance_pdf', $data), true, false, true, false, '');
		$pdf->lastPage();

		if (ob_get_length()) {
			ob_end_clean();
		}

		return $this->response
			->setHeader('Content-Type', 'application/pdf')
			// inline: se ve primero en el navegador; al descargar desde el visor conserva el nombre del voucher
			->setHeader('Content-Disposition', 'inline; filename="' . $fileName . '"; filename*=UTF-8\'\'' . rawurlencode($fileName))
			->setBody($pdf->Output($fileName, 'S'));
	}

	/**
	 * Suma las columnas de dinero del remittance
	 * @since 25/11/2026
	 */
	private function sum_remittance(array $rows): array
	{
		$columns = ['gross_salary', 'ee_cpp', 'ee_cpp2', 'er_cpp', 'er_cpp2', 'ee_ei', 'er_ei', 'tax', 'gwl_deductions', 'remittance', 'net_pay'];
		$total   = array_fill_keys($columns, 0.0);

		foreach ($rows as $row) {
			foreach ($columns as $c) {
				$total[$c] += (float)$row[$c];
			}
		}
		// Por periodo, los bonos no cuentan como otro empleado
		$idEmployees        = array_column($rows, 'fk_id_employee');
		$total['employees'] = $idEmployees ? count(array_unique($idEmployees)) : count($rows);

		return $total;
	}

	/**
	 * T4 slips del ano: revision de casillas por empleado, PDF y XLS
	 * GET: year, box85 (1 = incluir Canada Life en la casilla 85)
	 * @since 25/11/2026
	 */
	public function t4()
	{
		if (!$this->can_manage_bank_time()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		[$year, $box85] = $this->t4_params();
		$rows = $this->t4_rows($year, $box85);

		$total = array_fill_keys(['14', '16', '16A', '18', '22', '24', '26', '85'], 0.0);
		foreach ($rows as $row) {
			foreach ($total as $box => $value) {
				$total[$box] += (float)($row['t4']['boxes'][$box] ?? $row['t4']['other'][$box] ?? 0);
			}
		}

		$data = [
			'year'      => $year,
			'box85'     => $box85,
			'rows'      => $rows,
			'total'     => $total,
			'employer'  => $this->t4_employer(),
			'warnings'  => count(array_filter($rows, fn($r) => $r['t4']['warnings'])),
			'hasCpp'    => (bool)$this->payrollModel->get_cpp_settings(['year' => $year]),
			'hasEi'     => (bool)$this->payrollModel->get_ei_settings(['year' => $year]),
		];

		return $this->render('App\Modules\Payroll\Views\t4_list', $data);
	}

	/**
	 * T4: modal con los datos del empleado de las casillas 45 y 28
	 * @since 25/11/2026
	 */
	public function cargarModalT4Employee()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setStatusCode(403);
		}

		$infoUser = $this->generalModel->get_user(['idUser' => (int)$this->request->getPost('idUser')]);
		if (!$infoUser) {
			return $this->response->setStatusCode(404);
		}

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_t4_employee', ['user' => $infoUser[0]]));
	}

	/**
	 * T4: guardar codigo dental (45) y exenciones (28) del empleado
	 * @since 25/11/2026
	 */
	public function save_t4_employee()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You do not have permission to change T4 data.']);
		}

		$idUser = (int)$this->request->getPost('hddIdUser');
		$dental = (int)$this->request->getPost('dental_code');

		if (!$this->generalModel->get_user(['idUser' => $idUser])) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Employee not found.']);
		}
		if (!isset(\App\Libraries\T4Calculator::DENTAL_CODES[$dental])) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select the dental benefits code (box 45).']);
		}

		$saved = $this->payrollModel->saveT4Employee(
			$idUser,
			$dental,
			$this->request->getPost('cpp_exempt') == 1 ? 1 : 0,
			$this->request->getPost('ei_exempt') == 1 ? 1 : 0
		);
		if (!$saved) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the T4 data. Ask for help.']);
		}

		session()->setFlashdata('retornoExito', 'T4 data saved.');
		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * T4: PDF de un empleado o de todos (descarga)
	 * GET: year, employee (vacio = todos), box85
	 * @since 25/11/2026
	 */
	public function t4PDF()
	{
		if (!$this->can_manage_bank_time()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		[$year, $box85] = $this->t4_params();
		$idUser = (int)$this->request->getGet('employee') ?: null;
		$rows   = $this->t4_rows($year, $box85, $idUser);

		if (!$rows) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> There are no generated paystubs for ' . $year . '.');
			return redirect()->to(base_url('payroll/t4?year=' . $year . ($box85 ? '&box85=1' : '')));
		}

		$employer = $this->t4_employer();
		$slip     = new \App\Libraries\T4SlipPdf('T4 ' . $year);
		foreach ($rows as $row) {
			$slip->addSlip($year, $employer, $row, $row['t4']);
		}

		$fileName = $idUser
			? 'T4_' . $year . '_' . preg_replace('/[^A-Za-z0-9]+/', '_', trim($rows[0]['last_name'] . '_' . $rows[0]['first_name'])) . '.pdf'
			: 'T4_' . $year . '_all_employees.pdf';

		return $this->response
			->setHeader('Content-Type', 'application/pdf')
			->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
			->setBody($slip->output($fileName));
	}

	/**
	 * T4: XLS con una fila por empleado y una columna por casilla
	 * GET: year, box85
	 * @since 25/11/2026
	 */
	public function t4XLS()
	{
		if (!$this->can_manage_bank_time()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		[$year, $box85] = $this->t4_params();
		$rows = $this->t4_rows($year, $box85);

		$headers = [
			'Last name', 'First name', 'SIN (12)', 'Address', 'Province (10)',
			'Employment income (14)', 'EE CPP (16)', 'EE CPP2 (16A)', 'EE EI (18)', 'Income tax (22)',
			'EI insurable earnings (24)', 'CPP pensionable earnings (26)',
			'CPP exempt (28)', 'EI exempt (28)', 'Dental code (45)', 'Canada Life (85)',
			'Generated paystubs', 'Drafts', 'Warnings',
		];

		$spreadsheet = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
		$sheet       = $spreadsheet->getActiveSheet();
		$sheet->setTitle('T4 ' . $year);
		$sheet->fromArray($headers, null, 'A1');
		$sheet->getStyle('A1:S1')->getFont()->setBold(true);

		$line = 2;
		foreach ($rows as $row) {
			$b = $row['t4']['boxes'];
			$sheet->fromArray([
				$row['last_name'], $row['first_name'], $b['12'], trim($row['address'] . ' ' . $row['postal_code']), $b['10'],
				$b['14'], $b['16'], $b['16A'], $b['18'], $b['22'], $b['24'], $b['26'],
				$b['28']['cpp'] ? 'Yes' : '', $b['28']['ei'] ? 'Yes' : '', $b['45'], $row['t4']['other']['85'] ?? null,
				(int)$row['paystubs'], (int)$row['drafts'], implode(' ', $row['t4']['warnings']),
			], null, 'A' . $line, true);
			$sheet->getCell('C' . $line)->setValueExplicit($b['12'], \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
			$line++;
		}

		if ($rows) {
			$last = $line - 1;
			$sheet->setCellValue('A' . $line, 'TOTAL');
			foreach (['F', 'G', 'H', 'I', 'J', 'K', 'L', 'P'] as $col) {
				$sheet->setCellValue($col . $line, "=SUM({$col}2:{$col}{$last})");
			}
			$sheet->getStyle('A' . $line . ':S' . $line)->getFont()->setBold(true);
			$sheet->getStyle('F2:L' . $line)->getNumberFormat()->setFormatCode('#,##0.00');
			$sheet->getStyle('P2:P' . $line)->getNumberFormat()->setFormatCode('#,##0.00');
		}
		foreach (range('A', 'R') as $col) {
			$sheet->getColumnDimension($col)->setAutoSize(true);
		}

		ob_start();
		(new \PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet))->save('php://output');
		$content = ob_get_clean();

		return $this->response
			->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
			->setHeader('Content-Disposition', 'attachment;filename=T4_' . $year . '.xlsx')
			->setHeader('Cache-Control', 'max-age=0')
			->setBody($content);
	}

	/**
	 * T4: ano (por defecto el actual) y casilla 85 del query string
	 * @since 25/11/2026
	 */
	private function t4_params(): array
	{
		$year = (int)$this->request->getGet('year');
		if ($year < 2022 || $year > (int)date('Y')) {
			$year = (int)date('Y');
		}
		return [$year, $this->request->getGet('box85') == 1];
	}

	/**
	 * T4: empleados del ano con sus casillas calculadas
	 * @since 25/11/2026
	 */
	private function t4_rows(int $year, bool $box85, ?int $idUser = null): array
	{
		$cpp = $this->payrollModel->get_cpp_settings(['year' => $year]);
		$ei  = $this->payrollModel->get_ei_settings(['year' => $year]);

		$rows = [];
		foreach ($this->payrollModel->get_t4_employees($year, $idUser) as $row) {
			$row['t4'] = \App\Libraries\T4Calculator::calculate($row, $cpp ? $cpp[0] : null, $ei ? $ei[0] : null, $box85);
			$rows[]    = $row;
		}
		return $rows;
	}

	/**
	 * T4: datos del empleador (Config\T4, se pueden cambiar en .env)
	 * @since 25/11/2026
	 */
	private function t4_employer(): array
	{
		$config = config(\Config\T4::class);
		return [
			'name'           => $config->employerName,
			'address'        => array_values(array_filter(array_map('trim', explode('|', $config->employerAddress)))),
			'businessNumber' => strtoupper(str_replace(' ', '', $config->businessNumber)),
		];
	}

	/**
	 * Roles que administran el bank time (los mismos de Generate Paystubs)
	 * @since 25/11/2026
	 */
	private function can_manage_bank_time(): bool
	{
		return in_array((int)session()->get('rol'), [ID_ROL_SUPER_ADMIN, ID_ROL_ACCOUNTING], true);
	}

	/**
	 * Bank Time: empleados con su saldo actual
	 * @since 25/11/2026
	 */
	public function bankTime()
	{
		if (!$this->can_manage_bank_time()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		$data['info'] = $this->payrollModel->get_bank_time_employees();

		return $this->render('App\Modules\Payroll\Views\bank_time_list', $data);
	}

	/**
	 * Bank Time: historial de movimientos de un empleado
	 * @since 25/11/2026
	 */
	public function bankTimeHistory($idUser)
	{
		if (!$this->can_manage_bank_time()) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}

		$infoUser = $this->generalModel->get_user(['idUser' => (int)$idUser]);
		if (!$infoUser) {
			return redirect()->to(base_url('payroll/bankTime'));
		}

		return $this->render('App\Modules\Payroll\Views\bank_time_history', $this->bank_time_history_data($infoUser[0], true));
	}

	/**
	 * Bank Time del usuario en sesion (solo lectura)
	 * @since 25/11/2026
	 */
	public function myBankTime()
	{
		$infoUser = $this->generalModel->get_user(['idUser' => (int)session()->get('id')]);

		return $this->render('App\Modules\Payroll\Views\bank_time_history', $this->bank_time_history_data($infoUser[0], false));
	}

	/**
	 * My Paystubs: paystubs generados del usuario en sesion, su bank time y sus T4
	 * GET: year (por defecto el actual)
	 * @since 07/12/2026
	 */
	public function myPaystubs()
	{
		$idUser   = (int)session()->get('id');
		$infoUser = $this->generalModel->get_user(['idUser' => $idUser]);
		if (!$infoUser) {
			return redirect()->to(base_url(session()->get('dashboardURL')));
		}
		$user = $infoUser[0];

		$currentYear = (int)date('Y');
		$year = (int)$this->request->getGet('year');
		if ($year < 2022 || $year > $currentYear) {
			$year = $currentYear;
		}

		// Solo paystubs generados (commit = 1): los borradores todavia pueden cambiar
		$paystubs = $this->generalModel->get_paystub_by_period(['idEmployee' => $idUser, 'year' => $year]) ?: [];
		$paystubs = array_values(array_filter($paystubs, fn($p) => (int)$p['commit'] === 1));

		$data = [
			'user'      => $user,
			'year'      => $year,
			'years'     => range($currentYear, 2022),
			'paystubs'  => $paystubs,
			'bankTime'  => $user['bank_time'] == 1,
			'balance'   => $user['bank_time'] == 1 ? $this->generalModel->get_bank_time_balance($idUser) : 0.0,
			// T4 solo para empleados (no subcontratistas) y de anos ya terminados
			't4Years'   => $user['employee_subcontractor'] != 1 ? $this->payrollModel->get_employee_t4_years($idUser, $currentYear) : [],
		];

		return $this->render('App\Modules\Payroll\Views\my_paystubs', $data);
	}

	/**
	 * My Paystubs: T4 del usuario en sesion (descarga)
	 * Solo de anos ya terminados y sin paystubs en borrador
	 * @since 07/12/2026
	 */
	public function myT4PDF($year)
	{
		$year   = (int)$year;
		$idUser = (int)session()->get('id');

		$available = array_column($this->payrollModel->get_employee_t4_years($idUser, (int)date('Y')), 'year');
		if (!in_array($year, array_map('intval', $available), true)) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> The T4 for ' . $year . ' is not available.');
			return redirect()->to(base_url('payroll/myPaystubs'));
		}

		$rows = $this->t4_rows($year, false, $idUser);
		if (!$rows) {
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> The T4 for ' . $year . ' is not available.');
			return redirect()->to(base_url('payroll/myPaystubs'));
		}

		$slip = new \App\Libraries\T4SlipPdf('T4 ' . $year);
		$slip->addSlip($year, $this->t4_employer(), $rows[0], $rows[0]['t4']);

		$fileName = 'T4_' . $year . '_' . preg_replace('/[^A-Za-z0-9]+/', '_', trim($rows[0]['last_name'] . '_' . $rows[0]['first_name'])) . '.pdf';

		return $this->response
			->setHeader('Content-Type', 'application/pdf')
			->setHeader('Content-Disposition', 'attachment; filename="' . $fileName . '"')
			->setBody($slip->output($fileName));
	}

	/**
	 * Datos del historial: movimientos y totales por tipo
	 * @since 25/11/2026
	 */
	private function bank_time_history_data(array $user, bool $canEdit): array
	{
		$movements = $this->generalModel->get_bank_time(['idUser' => $user['id_user']]) ?: [];

		$totals = ['manual_in' => 0.0, 'manual_out' => 0.0, 'period_in' => 0.0, 'period_out' => 0.0];
		foreach ($movements as $m) {
			$prefix = $m['fk_id_period'] == 0 ? 'manual' : 'period';
			$totals[$prefix . '_in']  += (float)$m['time_in'];
			$totals[$prefix . '_out'] += (float)$m['time_out'];
		}

		return [
			'user'      => $user,
			'movements' => $movements,
			'balance'   => $movements ? (float)$movements[0]['balance'] : 0.0,
			'totals'    => $totals,
			'canEdit'   => $canEdit,
		];
	}

	/**
	 * Cargo modal - agregar o quitar horas del bank time a mano
	 * @since 25/11/2026
	 */
	public function cargarModalBankTime()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setStatusCode(403);
		}

		$idUser   = (int)$this->request->getPost('idUser');
		$infoUser = $this->generalModel->get_user(['idUser' => $idUser]);
		if (!$infoUser) {
			return $this->response->setStatusCode(404);
		}

		$data['user']    = $infoUser[0];
		$data['balance'] = $this->generalModel->get_bank_time_balance($idUser);

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_bank_time', $data));
	}

	/**
	 * Guardar movimiento manual del bank time (agregar o quitar horas)
	 * @since 25/11/2026
	 */
	public function save_bank_time()
	{
		if (!$this->can_manage_bank_time()) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You do not have permission to change the bank time.']);
		}

		$idUser      = (int)$this->request->getPost('hddIdUser');
		$type        = $this->request->getPost('movement');
		$hours       = $this->request->getPost('hours');
		$observation = trim((string)$this->request->getPost('observation'));

		$infoUser = $this->generalModel->get_user(['idUser' => $idUser]);
		if (!$infoUser) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Employee not found.']);
		}
		if ($infoUser[0]['bank_time'] != 1) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The employee is not using bank time. Activate it in Employee Settings first.']);
		}
		if (!in_array($type, ['add', 'subtract'], true)) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Select if the hours are added or removed.']);
		}
		if (!is_numeric($hours) || (float)$hours <= 0 || (float)$hours > 9999) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Enter a valid number of hours.']);
		}
		if ($observation === '') {
			return $this->response->setJSON(['status' => 'error', 'message' => 'The note is required.']);
		}

		$hours   = round((float)$hours, 3);
		$balance = $this->generalModel->get_bank_time_balance($idUser);
		if ($type === 'subtract' && $hours > $balance) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'You cannot remove more hours than the current balance (' . number_format($balance, 3) . ' h).']);
		}

		$saved = $this->generalModel->saveBankTimeBalance([
			'idPeriod'         => 0,
			'idEmployee'       => $idUser,
			'bankTimeAdd'      => $type === 'add' ? $hours : 0,
			'bankTimeSubtract' => $type === 'subtract' ? $hours : 0,
			'bankNewBalance'   => round($balance + ($type === 'add' ? $hours : -$hours), 3),
			'observation'      => $observation,
		]);

		if (!$saved) {
			return $this->response->setJSON(['status' => 'error', 'message' => 'Error saving the bank time. Ask for help.']);
		}

		session()->setFlashdata('retornoExito', 'Bank time ' . ($type === 'add' ? 'added' : 'removed') . ': ' . number_format($hours, 3) . ' h.');
		return $this->response->setJSON(['status' => 'success']);
	}

	/**
	 * Payroll form search - time sheet, por periodo (antes por rango de fechas)
	 * GET payrollSearchTimeSheet/{idPeriod}/{idEmployee} muestra el resultado directamente.
	 * @since 10/04/2022
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 * @review 16/12/2026 - filtro por periodo
	 */
	public function payrollSearchTimeSheet($idPeriod = 'x', $idEmployee = '')
	{
		$data['dashboardURL'] = $this->session->get('dashboardURL');

		if ($this->request->is('post')) {
			$idPeriod   = $this->request->getPost('period');
			$idEmployee = $this->request->getPost('employee');
		}

		$idPeriod   = ctype_digit((string)$idPeriod) ? (int)$idPeriod : 0;
		$idEmployee = ctype_digit((string)$idEmployee) ? (int)$idEmployee : 0;
		$infoPeriod = $idPeriod ? $this->generalModel->get_period(['idPeriod' => $idPeriod]) : false;

		if (!$infoPeriod) {
			$data['errorMessage'] = $idPeriod ? 'The period does not exist.' : null;
			return $this->renderTopOnly('App\Modules\Payroll\Views\form_search_time_sheet', $data + $this->time_sheet_form_data());
		}

		$data['infoPeriod']   = $infoPeriod;
		$data['periodNumber'] = $this->period_number($infoPeriod[0]);
		$data['idEmployee']   = $idEmployee ?: '';

		// Semanas del periodo (1 y 2) para los subtotales al final de cada empleado
		$periodWeeks = $this->generalModel->get_weak_period(['idPeriod' => $idPeriod]) ?: [];
		usort($periodWeeks, fn($a, $b) => (int)$a['weak_number'] <=> (int)$b['weak_number']);
		$data['periodWeeks'] = $periodWeeks;

		$allTasks = $this->generalModel->get_payroll_full([
			'idPeriod'   => $idPeriod,
			'idEmployee' => $data['idEmployee'],
		]);

		$grouped = [];
		foreach ($allTasks as $task) {
			$uid = $task['fk_id_user'];
			if (!isset($grouped[$uid])) {
				$grouped[$uid] = [
					'fk_id_user'    => $uid,
					'employee_name' => $task['employee_name'],
					'tasks'         => [],
				];
			}
			$grouped[$uid]['tasks'][] = $task;
		}
		$data['info'] = array_values($grouped);

		return $this->renderTopOnly('App\Modules\Payroll\Views\list_payroll_time_sheet', $data);
	}

	/**
	 * Datos del formulario de Payroll Report by Period: anos, periodos del ano y empleados.
	 * Por defecto el ultimo periodo que ya empezo.
	 * @since 16/12/2026
	 */
	private function time_sheet_form_data(): array
	{
		$years = $this->payrollModel->get_period_years();
		$year  = in_array((int)date('Y'), $years, true) ? (int)date('Y') : (int)(end($years) ?: date('Y'));

		$periods = $this->payrollModel->get_periods_year($year);
		$today   = date('Y-m-d');
		$default = null;
		foreach ($periods as $p) {
			if ($p['date_start'] <= $today) {
				$default = (int)$p['id_period'];
			}
		}

		return [
			'years'         => $years,
			'selectedYear'  => $year,
			'periods'       => $periods,
			'periodLabels'  => $this->periodLabels($periods),
			'defaultPeriod' => $default,
			'workersList'   => $this->generalModel->get_user(['state' => 1]) ?: [],
		];
	}

	/**
	 * Numero del periodo dentro de su ano (Period 7), igual que en Remittance y en periodList
	 * @since 16/12/2026
	 */
	private function period_number(array $period): ?int
	{
		$ids = array_map('intval', array_column($this->payrollModel->get_periods_year((int)$period['year_period']), 'id_period'));
		$pos = array_search((int)$period['id_period'], $ids, true);

		return $pos === false ? null : $pos + 1;
	}

	/**
	 * Form Payroll Check - used by cron
	 * @since 12/04/2022
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function payroll_check()
	{
		$records = $this->generalModel->get_payroll_check();

		foreach ($records as $data) {
			$fechaStart   = date('Y-m-d G:i:s', strtotime($data['start']));
			$fechaActual  = date('Y-m-d G:i:s');
			$hours        = abs((strtotime($fechaStart) - strtotime($fechaActual)) / 3600);
			$hours        = round($hours);

			if ($hours > 18) {
				$this->updatePayrollAutomatically($data['id_task'], $data['start']);
			} elseif ($hours > 14) {
				$this->sendSMSWorkerTask($data['fk_id_user']);
			}
		}
	}

	/**
	 * Close finish time payroll - automatically
	 * @since 13/04/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function updatePayrollAutomatically($idTask, $start)
	{
		$finish = date('Y-m-d G:i:s');
		$this->payrollModel->updateWorkingTimePayrollCheck($start, $finish, (int)$idTask);
		$this->save_period($idTask);

		return true;
	}

	/**
	 * Send text message to employee when they haven't checked out
	 * @since 13/4/2022
	 * @author BMOTTAG
	 * @review 15/05/2026 - new CI4 version
	 */
	public function sendSMSWorkerTask($idUser)
	{
		$userInfo = $this->generalModel->get_user(['idUser' => $idUser]);

		if (!$userInfo || empty($userInfo[0]['movil'])) {
			return false;
		}

		$mensaje  = "VCI TIME SHEET";
		$mensaje .= "\n" . $userInfo[0]['first_name'] . ' ' . $userInfo[0]['last_name'];
		$mensaje .= "\nThis message is to remind you that you have been working more than 14 hours, it is possible that you forgot to check out, if it is the case please login the system and check out.";

		$smsService = new \App\Libraries\SmsService();

		try {
			$smsService->send('+1' . $userInfo[0]['movil'], $mensaje);
		} catch (\Exception $e) {
			log_message('error', 'payroll_check SMS error for user ' . $idUser . ': ' . $e->getMessage());
		}

		return true;
	}

	/**
	 * Generate PAYSTUB PDF
	 * @param int $idPaytsub
	 * @since 24/12/2022
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function generaPaystubPDF($idPaytsub)
	{
		$infoPaystub = $this->generalModel->get_paystub_by_period(['idPaytsub' => (int)$idPaytsub]);
		if (!$infoPaystub) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		// Admin/Accounting ven cualquier paystub (incluso borradores); el empleado solo los suyos ya generados
		$isOwnGenerated = (int)$infoPaystub[0]['fk_id_employee'] === (int)session()->get('id')
			&& (int)$infoPaystub[0]['commit'] === 1;
		if (!$this->can_manage_bank_time() && !$isOwnGenerated) {
			throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
		}

		$data['paystub'] = $infoPaystub[0];
		$data['ytd']     = $this->payrollModel->get_paystub_ytd($infoPaystub[0]);

		$builder = new PdfBuilder();
		$pdf     = $builder->create('Paystub - ' . $infoPaystub[0]['employee']);

		//la cabecera arranca a la altura del logo (PdfBuilder lo pone en y = 8)
		$pdf->SetY(8);
		$html = view('App\Modules\Payroll\Views\report_paystub', $data);
		$pdf->writeHTML($html, true, false, true, false, '');
		$pdf->lastPage();

		if (ob_get_length()) {
			ob_end_clean();
		}

		return $this->response
			->setHeader('Content-Type', 'application/pdf')
			->setBody($pdf->Output('paystub_' . $idPaytsub . '.pdf', 'I'));
	}

	/**
	 * Employee list by contract type (AJAX)
	 * @since 11/9/2022
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function employeeList()
	{
		$identificador = $this->request->getPost('identificador');

		// Bank Time Bonus: solo empleados con bank time activo y horas en el banco
		if ((int)$this->request->getPost('paystubType') === PAYSTUB_BANK_TIME_BONUS) {
			$html = "<option value=''>Select...</option>";
			foreach ($this->payrollModel->get_bank_time_bonus_employees() as $fila) {
				$html .= "<option value='" . esc($fila['id_user']) . "'>" . esc($fila['employee']) . ' — ' . number_format((float)$fila['balance'], 2) . ' h available</option>';
			}
			return $this->response
				->setContentType('text/html; charset=utf-8')
				->setBody($html);
		}

		$lista         = $this->generalModel->get_user([
			'state'                  => 1,
			'employee_subcontractor' => $identificador,
		]);

		$html = "<option value=''>Select...</option>";
		if ($lista) {
			foreach ($lista as $fila) {
				$html .= "<option value='" . esc($fila['id_user']) . "'>" . esc($fila['first_name']) . ' ' . esc($fila['last_name']) . '</option>';
			}
		}

		return $this->response
			->setContentType('text/html; charset=utf-8')
			->setBody($html);
	}

	/**
	 * Period list by year (AJAX)
	 * @since 23/12/2022
	 * @author BMOTTAG
	 * @review 01/05/2026 - new CI4 version
	 */
	public function periodList()
	{
		$identificador = $this->request->getPost('identificador');
		$lista         = $this->generalModel->get_period(['year_period' => $identificador]);

		$html = "<option value=''>Select...</option>";
		if ($lista) {
			$labels = $this->periodLabels($lista);
			foreach ($lista as $fila) {
				$html .= "<option value='" . esc($fila['id_period']) . "'>" . esc($labels[$fila['id_period']]) . '</option>';
			}
		}

		return $this->response
			->setContentType('text/html; charset=utf-8')
			->setBody($html);
	}

	/**
	 * Nombre de cada periodo de un ano para las listas: "Period N - fecha inicio - fecha fin",
	 * numerado por fecha de inicio como en remittance
	 * @param array $periods periodos de un mismo ano (id_period, date_start, date_finish)
	 * @return array id_period => nombre
	 * @since 16/12/2026
	 */
	private function periodLabels(array $periods): array
	{
		usort($periods, fn($a, $b) => strcmp($a['date_start'], $b['date_start']));

		$labels = [];
		foreach ($periods as $i => $p) {
			$labels[$p['id_period']] = 'Period ' . ($i + 1) . ' - ' . date('F j, Y', strtotime($p['date_start'])) . ' - ' . date('F j, Y', strtotime($p['date_finish']));
		}
		return $labels;
	}

	/**
	 * Cargo modal - formulario para editar las horas por job code
	 * @since 2/2/2018
	 * @review 30/04/2026 - new CI4 version
	 */
	public function cargarModalJobCode()
	{
		$idTask = $this->request->getPost('idTask');

		$jobs        = $this->generalModel->get_basic_search([
			'table'  => 'param_jobs',
			'order'  => 'job_description',
			'column' => 'state',
			'id'     => 1,
		]);
		$information = $this->payrollModel->get_taskbyid((int)$idTask);

		$data = [
			'jobs'        => $jobs,
			'information' => $information,
			'hours_start' => $this->separarHorasMinutosEntero($information['hours_start_project']),
			'hours_end'   => $this->separarHorasMinutosEntero($information['hours_end_project']),
		];

		return $this->response
			->setContentType('text/html')
			->setBody(view('App\Modules\Payroll\Views\modal_job_code', $data));
	}

	/**
	 * Separa las horas y los minutos de un valor decimal
	 * @since 2/2/2018
	 * @review 30/04/2026 - new CI4 version
	 */
	protected function separarHorasMinutosEntero($horas_decimal): array
	{
		$horas           = intval($horas_decimal);
		$minutos_decimal = $horas_decimal - $horas;
		$minutos         = round($minutos_decimal * 60);

		return ['horas' => $horas, 'minutos' => $minutos];
	}

	/**
	 * Update task with WO job codes and hours
	 * @since 2/2/2018
	 * @author BMOTTAG
	 * @review 30/04/2026 - new CI4 version
	 */
	public function updateTaskWithWO()
	{
		$post   = $this->request->getPost();
		$idTask = $post['hddIdentificador'];

		$data = ['idRecord' => $idTask];

		if ($this->payrollModel->updateTaskWithWO($post)) {
			$data['result'] = true;
			session()->setFlashdata('retornoExito', 'You have updated the payroll hour');
		} else {
			$data['result'] = 'error';
			session()->setFlashdata('retornoError', '<strong>Error!!!</strong> Ask for help');
		}

		return $this->response->setJSON($data);
	}

	public function reverseGeocode()
	{
		$lat = $this->request->getGet('lat');
		$lon = $this->request->getGet('lon');

		$data = reverse_geocode($lat, $lon);

		return $this->response->setJSON($data);
	}
}

/*
 * Crew Hours: el supervisor indica la hora real de inicio y fin de los trabajadores de su proyecto.
 * @since 16/12/2026
 */
$(function () {

	var MAX_SHIFT_MINUTES = 16 * 60;
	var pageLoadedAt = Date.now();

	function showError(message) {
		Swal.fire({
			title: "Error!",
			html: message ? $("<div>").text(message).html().replace(/\n/g, "<br>") : "Error. Reload the web page.",
			icon: "error"
		});
	}

	function toMinutes(value) {
		var match = /^(\d{2}):(\d{2})$/.exec(value || "");
		return match ? parseInt(match[1], 10) * 60 + parseInt(match[2], 10) : null;
	}

	// Duracion en minutos; si el fin es menor o igual que el inicio el turno pasa la medianoche
	function shiftMinutes(start, finish) {
		var diff = finish - start;
		return diff <= 0 ? diff + 1440 : diff;
	}

	function formatHours(minutes) {
		var h = Math.floor(minutes / 60);
		var m = minutes % 60;
		return h + ":" + (m < 10 ? "0" : "") + m + " (" + (minutes / 60).toFixed(2) + " h)";
	}

	// Hora actual del servidor (segundos)
	function serverNow() {
		var form = $("#crewForm");
		return parseInt(form.data("now"), 10) + Math.floor((Date.now() - pageLoadedAt) / 1000);
	}

	function updateRowHours(row) {
		var start = toMinutes(row.find(".crew-start").val());
		var finish = toMinutes(row.find(".crew-finish").val());
		var cell = row.find(".crew-hours-cell");

		if (start === null || finish === null) {
			cell.html("-");
			return;
		}

		var minutes = shiftMinutes(start, finish);
		var text = formatHours(minutes);
		if (finish <= start) {
			text += "<br><small class='text-muted'>ends next day</small>";
		}
		cell.html(minutes > MAX_SHIFT_MINUTES ? "<span class='text-danger'>" + text + "</span>" : text);
	}

	// Error de la fila o null si esta bien
	function validateRow(row) {
		var name = row.find("strong").first().text();
		var start = toMinutes(row.find(".crew-start").val());
		var finish = toMinutes(row.find(".crew-finish").val());

		if (start === null || finish === null) {
			return name + ": enter the start and finish time.";
		}

		var minutes = shiftMinutes(start, finish);
		if (minutes > MAX_SHIFT_MINUTES) {
			return name + ": the shift can not be longer than 16 hours.";
		}

		var dateTs = parseInt($("#crewForm").data("date-ts"), 10);
		var finishTs = dateTs + (start + minutes) * 60;
		if (finishTs > serverNow()) {
			return name + ": the start and finish time can not be in the future.";
		}

		return null;
	}

	function loadJobs(date, selectJob) {
		$(".btn-date").removeClass("btn-primary").addClass("btn-default");
		$(".btn-date[data-date='" + date + "']").removeClass("btn-default").addClass("btn-primary");

		$("#crewWorkers").html("");
		$("#noJobs").hide();
		$("#div_load").show();

		$.ajax({
			type: "POST",
			url: base_url + "payroll/supervisorHoursJobs",
			data: { date: date },
			dataType: "json",
			cache: false,
			success: function (resp) {
				$("#div_load").hide();
				if (resp.status !== "success") {
					showError(resp.message);
					return;
				}

				var select = $("#crewJob");
				select.data("date", date).empty().append($("<option>").val("").text("Select..."));
				$.each(resp.jobs, function (i, job) {
					select.append($("<option>").val(job.id_job).text(job.job_description + " (" + job.workers + " worker" + (job.workers == 1 ? "" : "s") + ")"));
				});

				$("#jobGroup").show();
				$("#noJobs").toggle(resp.jobs.length === 0);

				var jobs = $.map(resp.jobs, function (job) { return String(job.id_job); });
				if (resp.jobs.length === 1) {
					selectJob = jobs[0];
				}
				if (selectJob && $.inArray(String(selectJob), jobs) !== -1) {
					select.val(String(selectJob));
				}
				select.trigger("change");
			},
			error: function () {
				$("#div_load").hide();
				showError();
			}
		});
	}

	function loadWorkers() {
		var date = $("#crewJob").data("date");
		var job = $("#crewJob").val();

		$("#crewWorkers").html("");
		if (!job) {
			return;
		}

		$("#div_load").show();
		$.ajax({
			type: "POST",
			url: base_url + "payroll/supervisorHoursWorkers",
			data: { date: date, job: job },
			cache: false,
			success: function (html) {
				$("#div_load").hide();
				$("#crewWorkers").html(html);
				$("#crewWorkers .crew-row").each(function () {
					updateRowHours($(this));
				});
			},
			error: function (xhr) {
				$("#div_load").hide();
				$("#crewWorkers").html(xhr.responseText || "");
			}
		});
	}

	$("#crewJob").select2();

	$(".btn-date").on("click", function () {
		loadJobs($(this).data("date"));
	});

	$("#crewJob").on("change", loadWorkers);

	// Al cambiar una hora se recalcula y se marca la fila
	$("#crewWorkers").on("change input", ".crew-start, .crew-finish", function () {
		var row = $(this).closest(".crew-row");
		row.find(".crew-check").prop("checked", true);
		updateRowHours(row);
	});

	$("#crewWorkers").on("change", "#crewSelectAll", function () {
		$("#crewWorkers .crew-check:not(:disabled)").prop("checked", $(this).is(":checked"));
	});

	$("#crewWorkers").on("click", "#btnApplyCrew", function () {
		var start = $("#applyStart").val();
		var finish = $("#applyFinish").val();
		var rows = $("#crewWorkers .crew-check:checked").closest(".crew-row");

		if (!start && !finish) {
			showError("Enter the start and/or finish time to apply.");
			return;
		}
		if (rows.length === 0) {
			showError("Select at least one worker.");
			return;
		}

		rows.each(function () {
			if (start) {
				$(this).find(".crew-start").val(start);
			}
			if (finish) {
				$(this).find(".crew-finish").val(finish);
			}
			updateRowHours($(this));
		});
	});

	$("#crewWorkers").on("click", "#btnSaveCrewHours", function () {
		var btn = $(this);
		var form = $("#crewForm");
		var rows = $("#crewWorkers .crew-check:checked").closest(".crew-row");

		if (rows.length === 0) {
			showError("Select at least one worker.");
			return;
		}

		var errors = [];
		var data = { date: form.data("date"), job: form.data("job") };
		var summary = "";

		rows.each(function () {
			var row = $(this);
			var error = validateRow(row);
			if (error) {
				errors.push(error);
				return;
			}
			var id = row.data("task");
			data["rows[" + id + "][start]"] = row.find(".crew-start").val();
			data["rows[" + id + "][finish]"] = row.find(".crew-finish").val();
			summary += $("<div>").text(row.find("strong").first().text() + ": " + row.find(".crew-start").val() + " - " + row.find(".crew-finish").val()).html() + "<br>";
		});

		if (errors.length) {
			showError(errors.join("\n"));
			return;
		}

		Swal.fire({
			title: "Update the payroll hours?",
			html: summary + "<br>The hours recorded by the workers will be replaced.",
			icon: "question",
			showCancelButton: true,
			confirmButtonColor: "#3085d6",
			cancelButtonColor: "#d33",
			confirmButtonText: "Yes, save them!",
			cancelButtonText: "Cancel"
		}).then(function (result) {
			if (!result.isConfirmed) {
				return;
			}

			btn.prop("disabled", true);
			$("#div_load").show();

			$.ajax({
				type: "POST",
				url: base_url + "payroll/save_supervisor_hours",
				data: data,
				dataType: "json",
				cache: false,
				success: function (resp) {
					if (resp.status === "success") {
						window.location.href = base_url + "payroll/supervisorHours?date=" + encodeURIComponent(data.date) + "&job=" + encodeURIComponent(data.job);
						return;
					}
					$("#div_load").hide();
					btn.prop("disabled", false);
					showError(resp.message);
				},
				error: function () {
					$("#div_load").hide();
					btn.prop("disabled", false);
					showError();
				}
			});
		});
	});

	// Volver a la fecha y proyecto despues de guardar
	if (typeof crewHours !== "undefined" && crewHours.date) {
		loadJobs(crewHours.date, crewHours.job);
	}
});

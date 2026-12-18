<?php
	/**
	 * Paystub ② Taxes & Deductions: valores calculados de CPP, CPP2, EI y TAX y helpers de las filas
	 * Lo incluyen list_payroll y list_paystub_bonus dentro de su bloque PHP.
	 * Requiere: $grossForTaxes, $infoPaystub, $paystubCommitted, $idUser, $infoTotalYear, $infoPeriod,
	 *           $cppSettings, $eiSettings, $taxTablesReady, $payrollModel
	 */
						//EE CPP / EE CPP2 calculados con la configuracion del ano y el acumulado anual (ER = EE)
						//$formulas: formula con valores que se muestra debajo de cada campo calculado
						$cppCalc = null;
						$formulas = ['ee_cpp' => '', 'ee_cpp2' => '', 'ee_ei' => ''];
						if($cppSettings){
							$cppArgs = [
								$cppSettings,
								$grossForTaxes,
								$infoTotalYear ? (float)$infoTotalYear[0]['total_year_gross_salary'] : 0,
								$infoTotalYear ? (float)$infoTotalYear[0]['total_year_ee_cpp'] : 0,
								$infoTotalYear ? (float)$infoTotalYear[0]['total_year_ee_cpp2'] : 0,
							];
							$cppCalc = \App\Libraries\CppCalculator::calculate(...$cppArgs);
							$formulas = \App\Libraries\CppCalculator::explain(...$cppArgs) + $formulas;
						}
						//EE EI = Gross Salary x tasa del ano, con tope en la prima maxima anual (ER = EE x 1.4)
						$eiCalc = null;
						if($eiSettings){
							$eiArgs = [
								$eiSettings,
								$grossForTaxes,
								$infoTotalYear ? (float)$infoTotalYear[0]['total_year_ee_ei'] : 0,
							];
							$eiCalc = \App\Libraries\EiCalculator::calculate(...$eiArgs);
							$formulas['ee_ei'] = \App\Libraries\EiCalculator::explain(...$eiArgs);
						}
						//TAX = Federal + Provincial de las tablas de la CRA, con el claim code del paystub (CC1 por defecto)
						$claimCode = $infoPaystub && $infoPaystub[0]['claim_code'] !== null ? (int)$infoPaystub[0]['claim_code'] : \App\Libraries\TaxTableCalculator::DEFAULT_CLAIM_CODE;
						$taxCalc = ['federal_tax' => null, 'provincial_tax' => null, 'tax' => null, 'error' => null];
						$formulas += ['federal_tax' => '', 'provincial_tax' => ''];
						if($taxTablesReady){
							$federalRow = $payrollModel->get_tax_table_row((int)$infoPeriod[0]['year_period'], 'federal', (float)$grossForTaxes);
							$provincialRow = $payrollModel->get_tax_table_row((int)$infoPeriod[0]['year_period'], 'provincial', (float)$grossForTaxes);
							$taxCalc = \App\Libraries\TaxTableCalculator::calculate($federalRow, $provincialRow, (float)$grossForTaxes, $claimCode);
							$formulas['federal_tax'] = \App\Libraries\TaxTableCalculator::explain($federalRow, (float)$grossForTaxes, $claimCode);
							$formulas['provincial_tax'] = \App\Libraries\TaxTableCalculator::explain($provincialRow, (float)$grossForTaxes, $claimCode);
						}
						//valores calculados: se muestran debajo del campo cuando el usuario lo edita a mano
						$calcValues = [
							'ee_cpp'         => $cppCalc ? $cppCalc['ee_cpp'] : null,
							'ee_cpp2'        => $cppCalc ? $cppCalc['ee_cpp2'] : null,
							'ee_ei'          => $eiCalc ? $eiCalc['ee_ei'] : null,
							'federal_tax'    => $taxCalc['federal_tax'],
							'provincial_tax' => $taxCalc['provincial_tax'],
							'tax'            => $taxCalc['federal_tax'] === null ? null : round((float)$taxCalc['federal_tax'] + (float)$taxCalc['provincial_tax'], 2),
						];
						//si el paystub ya se genero se muestran los valores guardados, sin formulas (el acumulado ya los incluye)
						if($paystubCommitted){
							$cppCalc = ['ee_cpp' => $infoPaystub[0]['ee_cpp'], 'ee_cpp2' => $infoPaystub[0]['ee_cpp2']];
							$eiCalc = ['ee_ei' => $infoPaystub[0]['ee_ei'], 'er_ei' => $infoPaystub[0]['er_ei']];
							//paystubs anteriores a las tablas solo tienen el TAX total
							$taxCalc = $infoPaystub[0]['claim_code'] === null
								? ['federal_tax' => $infoPaystub[0]['tax'], 'provincial_tax' => null, 'error' => null]
								: ['federal_tax' => $infoPaystub[0]['federal_tax'], 'provincial_tax' => $infoPaystub[0]['provincial_tax'], 'error' => null];
							$formulas = ['ee_cpp' => '', 'ee_cpp2' => '', 'ee_ei' => '', 'federal_tax' => $infoPaystub[0]['claim_code'] === null ? 'Total income tax (saved before the tax tables)' : '', 'provincial_tax' => ''];
						}
						$money = fn($value) => $value === null ? '' : number_format((float)$value, 2, '.', '');

						//valores del empleado que se muestran; los editados a mano en el borrador se toman del paystub guardado
						$manualFields = $infoPaystub && !empty($infoPaystub[0]['manual_deductions']) ? explode(',', $infoPaystub[0]['manual_deductions']) : [];
						$deductionValues = [
							'ee_cpp'         => $cppCalc ? $cppCalc['ee_cpp'] : null,
							'ee_cpp2'        => $cppCalc ? $cppCalc['ee_cpp2'] : null,
							'ee_ei'          => $eiCalc ? $eiCalc['ee_ei'] : null,
							'federal_tax'    => $taxCalc['federal_tax'],
							'provincial_tax' => $taxCalc['provincial_tax'],
							'tax'            => $calcValues['tax'],
						];
						//TAX calculado = Federal + Provincial (en un paystub generado, con los valores guardados)
						if($paystubCommitted){
							$calcValues['tax'] = $taxCalc['federal_tax'] === null ? null : round((float)$taxCalc['federal_tax'] + (float)$taxCalc['provincial_tax'], 2);
							$deductionValues['tax'] = $infoPaystub[0]['tax'];
						}
						foreach($manualFields as $field){
							if(array_key_exists($field, $deductionValues)){
								$deductionValues[$field] = $infoPaystub[0][$field];
							}
						}
						$isManual = fn($field) => in_array($field, $manualFields);
						$taxesManual = $isManual('tax');
						//ER CPP = EE CPP, ER CPP2 = EE CPP2, ER EI = EE EI x 1.4 (con el valor del empleado, calculado o manual)
						$erValues = [
							'er_cpp'  => $deductionValues['ee_cpp'],
							'er_cpp2' => $deductionValues['ee_cpp2'],
							'er_ei'   => $deductionValues['ee_ei'] === null ? null : round((float)$deductionValues['ee_ei'] * 1.4, 2),
						];
						if($paystubCommitted){
							$erValues = ['er_cpp' => $infoPaystub[0]['er_cpp'], 'er_cpp2' => $infoPaystub[0]['er_cpp2'], 'er_ei' => $infoPaystub[0]['er_ei']];
						}

						//fila del empleado: valor calculado con opcion de editarlo a mano
						//$note = false: el calculado ya se muestra en la formula de la fila (Total Tax)
						$deductionCell = function($field, $note = true) use ($deductionValues, $calcValues, $isManual, $money, $paystubCommitted, $idUser){
							$manual = $isManual($field);
							return '<input type="text" id="' . $field . '_' . $idUser . '" name="' . $field . '" value="' . $money($deductionValues[$field]) . '"'
								. ' data-calc="' . $money($calcValues[$field]) . '" class="calc-value ee-value' . ($manual ? ' manual-on' : '') . '" placeholder="—"' . ($manual ? '' : ' readonly') . ' >'
								. ($note ? '<p class="help-block calc-formula manual-note" style="' . ($manual && !$paystubCommitted ? '' : 'display:none') . '">Calculated: <span>' . ($calcValues[$field] === null ? '—' : '$ ' . $money($calcValues[$field])) . '</span></p>' : '');
						};
						$deductionLabel = function($field, $label, $editable = true) use ($isManual, $paystubCommitted, $idUser){
							$manual = $isManual($field);
							$html = '<b>' . $label . '</b> <small class="text-muted calc-label">' . ($manual ? '(manual)' : '(calculated)') . '</small>';
							if(!$editable){
								return $html;
							}
							return $html
								. ' <label class="manual-toggle" title="Edit the value manually"><input type="checkbox" name="manual[]" value="' . $field . '" class="manual-check" data-user="' . $idUser . '"'
								. ($manual ? ' checked' : '') . ($paystubCommitted ? ' disabled' : '') . '> Edit</label>';
						};

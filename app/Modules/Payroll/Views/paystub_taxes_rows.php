<?php
	/**
	 * Paystub ② Taxes & Deductions: filas de la tabla (CPP, CPP2, EI, claim code, taxes, GWL)
	 * Requiere las variables de paystub_taxes_calc.php
	 */
?>
												<tr>
													<td>
														<?php echo $deductionLabel('ee_cpp', 'CPP'); ?>
														<p class="help-block calc-formula formula-ee-cpp"><?php echo $formulas['ee_cpp']; ?></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('ee_cpp'); ?></td>
													<td class="text-right">
														<input type="text" value="<?php echo $money($erValues['er_cpp']); ?>" class="calc-value er-cpp" placeholder="—" readonly >
														<p class="help-block calc-formula"><?php echo $formulas['ee_cpp'] !== '' || $isManual('ee_cpp') ? '= EE CPP' : ''; ?></p>
													</td>
												</tr>
												<tr>
													<td>
														<?php echo $deductionLabel('ee_cpp2', 'CPP2'); ?>
														<p class="help-block calc-formula formula-ee-cpp2"><?php echo $formulas['ee_cpp2']; ?></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('ee_cpp2'); ?></td>
													<td class="text-right">
														<input type="text" value="<?php echo $money($erValues['er_cpp2']); ?>" class="calc-value er-cpp2" placeholder="—" readonly >
														<p class="help-block calc-formula"><?php echo $formulas['ee_cpp2'] !== '' || $isManual('ee_cpp2') ? '= EE CPP2' : ''; ?></p>
													</td>
												</tr>
												<tr>
													<td>
														<?php echo $deductionLabel('ee_ei', 'EI'); ?>
														<p class="help-block calc-formula formula-ee-ei"><?php echo $formulas['ee_ei']; ?></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('ee_ei'); ?></td>
													<td class="text-right">
														<input type="text" value="<?php echo $money($erValues['er_ei']); ?>" class="calc-value er-ei" placeholder="—" readonly >
														<p class="help-block calc-formula"><?php echo $formulas['ee_ei'] !== '' || $isManual('ee_ei') ? '= EE EI x 1.4' : ''; ?></p>
													</td>
												</tr>
												<tr>
													<td style="vertical-align:middle">
														<label class="control-label" for="claim_code_<?php echo $idUser; ?>" style="margin:0">Claim code:</label>
														<p class="help-block calc-formula">Column of the CRA tax tables (TD1). CC 1 by default.</p>
													</td>
													<td class="text-right">
														<select id="claim_code_<?php echo $idUser; ?>" name="claim_code" class="form-control input-sm claim-code" data-user="<?php echo $idUser; ?>" <?php echo $paystubCommitted ? 'disabled' : ''; ?>>
															<?php for ($cc = 0; $cc <= \App\Libraries\TaxTableCalculator::MAX_CLAIM_CODE; $cc++) { ?>
																<option value="<?php echo $cc; ?>" <?php echo $cc == $claimCode ? 'selected' : ''; ?>>CC <?php echo $cc; ?></option>
															<?php } ?>
														</select>
													</td>
													<td></td>
												</tr>
												<tr>
													<td>
														<?php echo $deductionLabel('federal_tax', 'Federal Tax', false); ?>
														<p class="help-block calc-formula formula-federal-tax"><?php echo $formulas['federal_tax']; ?></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('federal_tax'); ?></td>
													<td></td>
												</tr>
												<tr>
													<td>
														<?php echo $deductionLabel('provincial_tax', 'Provincial Tax', false); ?>
														<p class="help-block calc-formula formula-provincial-tax"><?php echo $formulas['provincial_tax']; ?></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('provincial_tax'); ?></td>
													<td></td>
												</tr>
												<tr>
													<td>
														<?php echo $deductionLabel('tax', 'Total Tax'); ?>
														<p class="help-block calc-formula formula-tax">Calculated: Federal + Provincial = <span><?php echo $calcValues['tax'] === null ? '—' : '$ ' . $money($calcValues['tax']); ?></span></p>
													</td>
													<td class="text-right"><?php echo $deductionCell('tax', false); ?></td>
													<td></td>
												</tr>
												<tr>
													<td style="vertical-align:middle"><label class="control-label" for="gwl_deductions" style="margin:0">GWL Deductions: *</label></td>
													<td class="text-right"><input type="text" id="gwl_deductions" value="<?php echo $infoPaystub?$infoPaystub[0]['gwl_deductions']:""; ?>" name="gwl_deductions" class="form-control input-sm text-right" placeholder="GWL Deductions" required ></td>
													<td></td>
												</tr>

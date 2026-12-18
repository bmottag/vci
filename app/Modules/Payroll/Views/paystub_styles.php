<?php /* Estilos de los pasos del paystub (regular y bonos) */ ?>
<style>
	/* formula de los campos calculados del paystub (CPP, CPP2, EI) */
	.calc-formula { font-size: 11px; line-height: 1.35; margin: 3px 0 0; color: #8a8a8a; }
	.calc-formula:empty { display: none; }

	/* pasos del paystub: ① Gross Salary, ② Taxes & Deductions, ③ Result */
	.paystub-step > .panel-heading { background: #f5f7fa; color: #333; font-weight: 600; font-size: 14px; }
	.paystub-step .step-num { display: inline-block; width: 22px; height: 22px; line-height: 22px; border-radius: 50%; background: #337ab7; color: #fff; text-align: center; font-size: 12px; margin-right: 6px; }
	.deductions-table > thead > tr > th { border-bottom-width: 1px; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #888; }
	.deductions-table > tbody > tr > td { vertical-align: top; }
	.deductions-table td:nth-child(2), .deductions-table td:nth-child(3) { width: 26%; }
	.deductions-table .calc-value { width: 100%; border: 0; background: transparent; text-align: right; font-size: 16px; font-weight: bold; color: #333; padding: 0; }
	.deductions-table .calc-value::placeholder { color: #bbb; font-weight: normal; }
	/* campos del empleado editados a mano */
	.deductions-table .calc-value.manual-on { border: 1px solid #f0ad4e; border-radius: 3px; background: #fff; padding: 2px 4px; }
	.deductions-table .manual-toggle { font-size: 11px; font-weight: normal; color: #337ab7; margin: 0 0 0 4px; cursor: pointer; }
	.deductions-table .manual-toggle input { margin: 0 2px 0 0; vertical-align: -2px; }
	.result-summary > thead > tr > th { border-bottom-width: 1px; font-size: 11px; text-transform: uppercase; letter-spacing: .5px; color: #888; }
	.result-summary .net-pay td { border-top: 2px solid #3c763d; font-size: 18px; font-weight: bold; color: #3c763d; }
	.remittance-box { background: #f5f7fa; border-left: 3px solid #337ab7; padding: 8px 10px; margin-bottom: 12px; }
	.detail-toggle { display: inline-block; font-size: 12px; }
	.detail-toggle .fa { transition: transform .2s; }
	.detail-toggle.collapsed .fa { transform: rotate(-90deg); }
	.detail-table { font-size: 12px; margin-bottom: 8px; }
	.detail-table > thead > tr > th { border-bottom-width: 1px; font-size: 11px; text-transform: uppercase; color: #888; }
	/* ② y ③ con la misma altura en pantallas grandes */
	@media (min-width: 1200px) {
		.paystub-eq { display: flex; clear: both; }
		.paystub-eq > [class*="col-"] { display: flex; flex-direction: column; }
		.paystub-eq .paystub-step { flex: 1; }
	}
</style>

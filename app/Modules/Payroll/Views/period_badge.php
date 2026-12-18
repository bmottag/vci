<?php
/**
 * Etiqueta del header: "PERIOD 7 · 2026" y debajo las fechas del periodo
 * $badgeColor / $badgeSubColor: fondo y color del texto secundario (por defecto el vino de Generate Paystubs)
 * @since 16/12/2026
 */
if (empty($infoPeriod)) {
	return;
}

$badgeStart  = strtotime($infoPeriod[0]['date_start']);
$badgeFinish = strtotime($infoPeriod[0]['date_finish']);
// Si el periodo cruza de ano se muestra el ano en las dos fechas
$badgeDates = date('Y', $badgeStart) === date('Y', $badgeFinish)
	? date('M j', $badgeStart) . ' &ndash; ' . date('M j, Y', $badgeFinish)
	: date('M j, Y', $badgeStart) . ' &ndash; ' . date('M j, Y', $badgeFinish);

// Solo colores hexadecimales (#rrggbb)
$isHex    = fn($c) => is_string($c) && preg_match('/^#[0-9a-fA-F]{6}$/', $c);
$badgeBg  = $isHex($badgeColor ?? null) ? $badgeColor : '#900C3F';
$badgeSub = $isHex($badgeSubColor ?? null) ? $badgeSubColor : '#f4cce4';
?>
<span style="display: inline-block; background-color: <?= $badgeBg; ?>; color: #fff; border-radius: 4px; padding: 5px 14px; text-align: center; line-height: 1.25; white-space: nowrap;">
	<span style="font-size: 18px; font-weight: bold; letter-spacing: .5px;">
		PERIOD<?= !empty($periodNumber) ? ' ' . (int)$periodNumber : ''; ?>
		<small style="color: <?= $badgeSub; ?>; font-weight: normal;">&middot; <?= (int)$infoPeriod[0]['year_period']; ?></small>
	</span>
	<br>
	<span style="font-size: 13px; color: <?= $badgeSub; ?>;"><?= $badgeDates; ?></span>
</span>

<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');
$APPLICATION->SetPageProperty('HIDE_LEFT_BLOCK', 'Y');
$APPLICATION->SetTitle('Калькулятор распила');

$queryString = isset($_SERVER['QUERY_STRING']) ? trim((string)$_SERVER['QUERY_STRING']) : '';
$iframeSrc = '/cutt-calc/index.html';
if ($queryString !== '') {
	$iframeSrc .= '?' . $queryString;
}
?>
<div class="container bx-content-seection" style="max-width: 1400px;">
	<div class="row">
		<div class="bx-content col-xs-12">
			<iframe
				src="<?= htmlspecialchars($iframeSrc, ENT_QUOTES, 'UTF-8') ?>"
				title="Калькулятор распила"
				loading="lazy"
				style="width:100%;height:calc(100vh - 170px);min-height:900px;border:0;display:block;background:#fff;"
			></iframe>
		</div>
	</div>
</div>
<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>

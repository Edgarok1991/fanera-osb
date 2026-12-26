<?php
require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');
$APPLICATION->SetPageProperty('HIDE_LEFT_BLOCK', 'Y');
$APPLICATION->SetTitle('Калькулятор распила');

$queryString = isset($_SERVER['QUERY_STRING']) ? trim((string)$_SERVER['QUERY_STRING']) : '';
// embed.php avoids Bitrix rewriting index.html → /index/
$files = glob(__DIR__ . '/assets/index-*.js') ?: [];
$ver = $files ? max(array_map('filemtime', $files)) : time();
$iframeSrc = '/cutt-calc/embed.php?v=' . rawurlencode((string)$ver);
if ($queryString !== '') {
	$iframeSrc .= '&' . $queryString;
}
?>
<div class="container bx-content-seection" style="max-width: 1400px;">
	<div class="row">
		<div class="bx-content col-xs-12">
			<iframe
				id="cutt-calc-frame"
				src="<?= htmlspecialchars($iframeSrc, ENT_QUOTES, 'UTF-8') ?>"
				title="Калькулятор распила"
				loading="eager"
				scrolling="no"
				style="width:100%;height:900px;min-height:600px;border:0;display:block;background:#fff;overflow:hidden;"
			></iframe>
		</div>
	</div>
</div>
<script>
(function () {
	var frame = document.getElementById('cutt-calc-frame');
	if (!frame) return;

	window.addEventListener('message', function (event) {
		var data = event.data;
		if (!data || data.type !== 'cutt-calc-resize') return;
		var height = Number(data.height);
		if (!Number.isFinite(height) || height < 400) return;
		frame.style.height = Math.ceil(height) + 'px';
	});
})();
</script>
<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>

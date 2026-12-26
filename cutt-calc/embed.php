<?php
/**
 * Serves the SPA HTML without Bitrix URL-rewrite (index.html → /index/).
 * Picks newest hashed assets and busts cache via mtime.
 */
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

$dir = __DIR__ . '/assets';

$pickNewest = static function (string $pattern) use ($dir): ?array {
	$files = glob($dir . '/' . $pattern) ?: [];
	if (!$files) return null;
	usort($files, static function ($a, $b) {
		return filemtime($b) <=> filemtime($a);
	});
	$path = $files[0];
	return [
		'name' => basename($path),
		'ver' => (string)filemtime($path),
	];
};

$js = $pickNewest('index-*.js') ?: $pickNewest('index.js');
$css = $pickNewest('index-*.css') ?: $pickNewest('index.css');
if (!$js) {
	http_response_code(500);
	echo 'cutt-calc assets missing';
	exit;
}
$jsSrc = '/cutt-calc/assets/' . $js['name'] . '?v=' . rawurlencode($js['ver']);
$cssHref = $css
	? '/cutt-calc/assets/' . $css['name'] . '?v=' . rawurlencode($css['ver'])
	: '';
$buildId = $js['ver'];
?>
<!doctype html>
<html lang="ru">
  <head>
    <meta charset="UTF-8" />
    <link rel="icon" type="image/svg+xml" href="/cutt-calc/icon.svg" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta http-equiv="Cache-Control" content="no-store" />
    <meta name="cutt-calc-build" content="<?= htmlspecialchars($buildId, ENT_QUOTES, 'UTF-8') ?>" />
    <title>CuttCalc - Калькулятор раскроя листовых материалов</title>
    <meta name="description" content="Калькулятор раскроя" />
    <script type="module" crossorigin src="<?= htmlspecialchars($jsSrc, ENT_QUOTES, 'UTF-8') ?>"></script>
    <?php if ($cssHref !== ''): ?>
    <link rel="stylesheet" crossorigin href="<?= htmlspecialchars($cssHref, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
  </head>
  <body>
    <div id="root"></div>
  </body>
</html>

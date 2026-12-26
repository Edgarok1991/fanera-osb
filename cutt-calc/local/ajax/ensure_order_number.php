<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/include/provisional_order_number.php';

use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=UTF-8');

$raw = file_get_contents('php://input');
$input = [];
if (is_string($raw) && $raw !== '') {
	try {
		$decoded = Json::decode($raw);
		if (is_array($decoded)) {
			$input = $decoded;
		}
	} catch (\Throwable $e) {
		$input = [];
	}
}
if (!$input) {
	$input = array_merge($_GET, $_POST);
}

$source = mb_strtolower(trim((string)($input['source'] ?? 'raspil')));
if ($source !== 'basket') {
	$source = 'raspil';
}
$basketItemId = (int)($input['basketItemId'] ?? 0);
$positionKey = trim((string)($input['positionKey'] ?? ''));
$assign = !isset($input['assign']) || (string)$input['assign'] !== '0';

/*
 * One shared reservation per visitor (FUSER):
 * - first add-to-cart OR first raspil calculate creates the number
 * - the other action always reuses it (never issues a second number)
 */
$orderNumber = 0;
if ($assign) {
	$orderNumber = (int)faneraOrderNumberEnsureOnce($source);
} else {
	$orderNumber = (int)faneraOrderNumberSessionGet();
	if ($orderNumber <= 0) {
		$orderNumber = (int)faneraOrderNumberFindReserved(faneraOrderNumberFuserId());
		if ($orderNumber > 0) {
			faneraOrderNumberSessionSet($orderNumber);
		}
	}
	if ($orderNumber > 0) {
		faneraOrderNumberTouchSource($source);
	}
}

$blankNumber = (int)faneraOrderNumberResolveBlank(
	$basketItemId,
	$positionKey !== '' ? $positionKey : ($basketItemId > 0 ? 'basket:' . $basketItemId : 'manual')
);
$blankMap = faneraOrderNumberGetBlankMap();

echo Json::encode([
	'status' => 'ok',
	'orderNumber' => $orderNumber > 0 ? (string)$orderNumber : '',
	'blankNumber' => $blankNumber > 0 ? (string)$blankNumber : '1',
	'blankMap' => $blankMap,
]);
die();

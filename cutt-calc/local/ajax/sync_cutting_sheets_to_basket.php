<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require __DIR__ . '/basket_cutting_helpers.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=UTF-8');

if (!Loader::includeModule('sale') || !Loader::includeModule('iblock')) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не удалось подключить модули Bitrix',
  ]);
  die();
}

$raw = file_get_contents('php://input');
$input = [];
if (is_string($raw) && strlen($raw) > 0) {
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
  $input = $_POST;
}

$toPositiveNumber = static function ($value): float {
  $number = (float)str_replace(',', '.', (string)$value);
  return $number > 0 ? $number : 0.0;
};

$parentBasketId = (int)($input['basketItemId'] ?? 0);
$resetToDefault = filter_var($input['resetToDefault'] ?? false, FILTER_VALIDATE_BOOLEAN);
$sheetsCount = $resetToDefault
  ? 1
  : max(0, (int)floor($toPositiveNumber($input['sheetsCount'] ?? 0)));

if ($parentBasketId <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не указана позиция товара в корзине',
  ]);
  die();
}

$result = faneraCuttingUpdateParentBasketQuantity($parentBasketId, $sheetsCount);
if (!$result['updated']) {
  echo Json::encode([
    'status' => 'error',
    'message' => $result['message'] ?? 'Не удалось обновить количество листов',
  ]);
  die();
}

if (Loader::includeModule('aspro.next') && class_exists('CNext')) {
  CNext::clearBasketCounters();
}

echo Json::encode([
  'status' => 'ok',
  'message' => 'Количество листов в корзине обновлено',
  'basketItemId' => $parentBasketId,
  'quantity' => (int)$result['quantity'],
]);
die();

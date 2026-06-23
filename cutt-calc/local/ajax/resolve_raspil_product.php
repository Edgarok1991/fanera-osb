<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require __DIR__ . '/catalog_raspil_helpers.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=UTF-8');

if (!Loader::includeModule('iblock') || !Loader::includeModule('catalog')) {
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

$sectionId = (int)($input['sectionId'] ?? 0);
$sortEnumId = (int)($input['sortEnumId'] ?? 0);
$sheetLength = (int)round($toPositiveNumber($input['sheetLength'] ?? 0));
$sheetWidth = (int)round($toPositiveNumber($input['sheetWidth'] ?? 0));
$thickness = round($toPositiveNumber($input['thickness'] ?? 0), 1);

$result = faneraRaspilResolveProduct($sectionId, $sortEnumId, $sheetLength, $sheetWidth, $thickness);

if (!$result['found']) {
  echo Json::encode([
    'status' => 'not_found',
    'message' => $result['message'] ?? 'Товар не найден',
  ]);
  die();
}

echo Json::encode([
  'status' => 'ok',
  'productId' => (int)$result['productId'],
  'name' => (string)$result['name'],
  'price' => (float)$result['price'],
  'currency' => (string)$result['currency'],
  'canBuy' => (bool)$result['canBuy'],
  'priceUnit' => (string)($result['priceUnit'] ?? 'шт'),
]);
die();

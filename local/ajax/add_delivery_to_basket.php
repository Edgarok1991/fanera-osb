<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/include/basket_delivery_helpers.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=UTF-8');

if (!Loader::includeModule('sale') || !Loader::includeModule('catalog') || !Loader::includeModule('iblock')) {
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

$price = round($toPositiveNumber($input['price'] ?? 0), 2);
$address = trim((string)($input['address'] ?? ''));

$result = faneraAddDeliveryToBasket($price, $address);

if (!$result['added']) {
  echo Json::encode([
    'status' => 'error',
    'message' => $result['message'] ?? 'Не удалось добавить доставку в корзину',
  ]);
  die();
}

echo Json::encode([
  'status' => 'ok',
  'message' => 'Доставка добавлена в корзину',
  'basketItemId' => (int)$result['basketItemId'],
]);
die();

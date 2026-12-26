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

if (!Loader::includeModule('sale')) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не удалось подключить модуль sale',
  ]);
  die();
}

$basketItemId = (int)($_GET['basketItemId'] ?? $_POST['basketItemId'] ?? 0);
if ($basketItemId <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не указана позиция корзины',
  ]);
  die();
}

$state = faneraCuttingGetRaspilStateForBasketItem($basketItemId);
if (!$state['found']) {
  echo Json::encode([
    'status' => 'ok',
    'parts' => [],
    'productName' => $state['productName'] ?? '',
    'materialSectionId' => (int)($state['materialSectionId'] ?? 0),
    'materialSortEnumId' => (int)($state['materialSortEnumId'] ?? 0),
  ]);
  die();
}

echo Json::encode([
  'status' => 'ok',
  'parts' => $state['parts'] ?? [],
  'sheetLength' => (int)($state['sheetLength'] ?? 0),
  'sheetWidth' => (int)($state['sheetWidth'] ?? 0),
  'thickness' => (int)($state['thickness'] ?? 0),
  'calcMode' => (string)($state['calcMode'] ?? ''),
  'fragmentVariant' => (string)($state['fragmentVariant'] ?? ''),
  'productName' => (string)($state['productName'] ?? ''),
  'materialSectionId' => (int)($state['materialSectionId'] ?? 0),
  'materialSortEnumId' => (int)($state['materialSortEnumId'] ?? 0),
]);
die();

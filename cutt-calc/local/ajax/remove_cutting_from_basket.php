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

$parentBasketId = (int)($input['basketItemId'] ?? 0);
$calcModes = $input['calcModes'] ?? [];
if (!is_array($calcModes)) {
  $calcModes = [];
}

$allowedModes = [];
foreach ($calcModes as $mode) {
  $mode = mb_strtolower(trim((string)$mode));
  if (in_array($mode, ['individual', 'fragments'], true)) {
    $allowedModes[$mode] = $mode;
  }
}

if ($parentBasketId <= 0 || !$allowedModes) {
  echo Json::encode([
    'status' => 'ok',
    'removed' => [],
    'message' => 'Нечего удалять',
  ]);
  die();
}

$getBasketPropValue = static function (int $basketId, string $code): string {
  if ($basketId <= 0 || $code === '') {
    return '';
  }

  $dbProps = CSaleBasket::GetPropsList(
    [],
    [
      'BASKET_ID' => $basketId,
      'CODE' => $code,
    ],
    false,
    false,
    ['VALUE']
  );
  $prop = $dbProps->Fetch();

  return $prop ? trim((string)$prop['VALUE']) : '';
};

$resolveCalcMode = static function (int $basketId, string $name) use ($getBasketPropValue): string {
  $mode = mb_strtolower($getBasketPropValue($basketId, 'RASPIL_CALC_MODE'));
  if (in_array($mode, ['individual', 'fragments'], true)) {
    return $mode;
  }

  if (preg_match('/индивидуальным/ui', $name)) {
    return 'individual';
  }

  if (preg_match('/одинаковым/ui', $name)) {
    return 'fragments';
  }

  if ($getBasketPropValue($basketId, 'RASPIL_PARTS_JSON') !== ''
    || $getBasketPropValue($basketId, 'RASPIL_PART_LENGTH') !== '') {
    return 'individual';
  }

  return 'fragments';
};

$fUserId = (int)CSaleBasket::GetBasketUserID(true);
$siteId = SITE_ID;
$removed = [];

$dbBasketItems = CSaleBasket::GetList(
  [],
  [
    'FUSER_ID' => $fUserId,
    'LID' => $siteId,
    'ORDER_ID' => 'NULL',
  ]
);

while ($arBasket = $dbBasketItems->Fetch()) {
  $currentBasketId = (int)$arBasket['ID'];
  if ($currentBasketId <= 0) {
    continue;
  }

  $linkedParentId = (int)$getBasketPropValue($currentBasketId, 'RASPIL_PARENT_BASKET_ID');
  if ($linkedParentId !== $parentBasketId) {
    continue;
  }

  $productId = (int)$arBasket['PRODUCT_ID'];
  $iblockId = $productId > 0 ? (int)CIBlockElement::GetIBlockByID($productId) : 0;
  if ($iblockId !== 29) {
    continue;
  }

  $name = trim((string)($arBasket['NAME'] ?? ''));
  $itemMode = $resolveCalcMode($currentBasketId, $name);
  if (!isset($allowedModes[$itemMode])) {
    continue;
  }

  if (isset($_SESSION['local']['raspil_info'][$productId]) && is_array($_SESSION['local']['raspil_info'][$productId])) {
    unset($_SESSION['local']['raspil_info'][$productId]);
  }

  if (function_exists('faneraCuttingClearLayoutPartsSession')) {
    faneraCuttingClearLayoutPartsSession($parentBasketId);
  }

  if (CSaleBasket::Delete($currentBasketId)) {
    $removed[] = [
      'basketItemId' => $currentBasketId,
      'calcMode' => $itemMode,
    ];
  }
}

if (Loader::includeModule('aspro.next') && class_exists('CNext')) {
  CNext::clearBasketCounters();
}

echo Json::encode([
  'status' => 'ok',
  'removed' => $removed,
  'message' => $removed ? 'Связанные услуги распила удалены из корзины' : 'Подходящие услуги распила не найдены',
]);
die();

<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require __DIR__ . '/basket_cutting_helpers.php';
require __DIR__ . '/catalog_raspil_helpers.php';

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

$source = mb_strtolower(trim((string)($input['source'] ?? 'menu')));
$basketItemId = (int)($input['basketItemId'] ?? 0);
$productId = (int)($input['productId'] ?? 0);
$calcMode = mb_strtolower(trim((string)($input['calcMode'] ?? 'fragments')));
$calcMode = in_array($calcMode, ['fragments', 'individual'], true) ? $calcMode : 'fragments';
$sheetLength = (int)round($toPositiveNumber($input['sheetLength'] ?? 0));
$sheetWidth = (int)round($toPositiveNumber($input['sheetWidth'] ?? 0));
$thickness = (int)round($toPositiveNumber($input['thickness'] ?? 0));
$calculatedSheetsCount = max(0, (int)floor($toPositiveNumber($input['calculatedSheetsCount'] ?? 0)));
$sheetsCountFromClient = max(0, (int)floor($toPositiveNumber($input['sheetsCount'] ?? 0)));
$sheetsCount = $calculatedSheetsCount > 0 ? $calculatedSheetsCount : $sheetsCountFromClient;
$metersPerSheet = (int)round($toPositiveNumber($input['metersPerSheet'] ?? 0));
$partLength = (int)round($toPositiveNumber($input['partLength'] ?? 0));
$partWidth = (int)round($toPositiveNumber($input['partWidth'] ?? 0));
$partQuantity = max(1, (int)floor($toPositiveNumber($input['partQuantity'] ?? 1)));
$metersPerDetail = (int)round($toPositiveNumber($input['metersPerDetail'] ?? 0));
$totalMeters = (int)round($toPositiveNumber($input['totalMeters'] ?? 0));
$totalCost = (float)round($toPositiveNumber($input['totalCost'] ?? 0), 2);
$fragmentVariant = trim((string)($input['fragmentVariant'] ?? ''));
$individualParts = [];
$layoutParts = [];
if (isset($input['layoutParts']) && is_array($input['layoutParts'])) {
  foreach ($input['layoutParts'] as $partRow) {
    if (!is_array($partRow)) {
      continue;
    }

    $rowLength = (int)round($toPositiveNumber($partRow['length'] ?? 0));
    $rowWidth = (int)round($toPositiveNumber($partRow['width'] ?? 0));
    $rowQuantity = max(1, (int)floor($toPositiveNumber($partRow['quantity'] ?? 1)));
    if ($rowLength <= 0 || $rowWidth <= 0 || $rowQuantity <= 0) {
      continue;
    }

    $layoutParts[] = [
      'id' => isset($partRow['id']) ? (int)$partRow['id'] : null,
      'length' => $rowLength,
      'width' => $rowWidth,
      'quantity' => $rowQuantity,
      'label' => trim((string)($partRow['label'] ?? '')),
      'canRotate' => !isset($partRow['canRotate']) || (bool)$partRow['canRotate'],
      'sourceType' => trim((string)($partRow['sourceType'] ?? 'individual')) ?: 'individual',
    ];
  }
}
if (isset($input['parts']) && is_array($input['parts'])) {
  foreach ($input['parts'] as $partRow) {
    if (!is_array($partRow)) {
      continue;
    }

    $rowLength = (int)round($toPositiveNumber($partRow['length'] ?? 0));
    $rowWidth = (int)round($toPositiveNumber($partRow['width'] ?? 0));
    $rowQuantity = max(1, (int)floor($toPositiveNumber($partRow['quantity'] ?? 1)));
    if ($rowLength <= 0 || $rowWidth <= 0 || $rowQuantity <= 0) {
      continue;
    }

    $individualParts[] = [
      'length' => $rowLength,
      'width' => $rowWidth,
      'quantity' => $rowQuantity,
    ];
  }
}

if ($thickness <= 0 || $totalCost <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Недостаточно данных для добавления распила в корзину',
  ]);
  die();
}

if ($sheetsCount <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Сначала выполните расчёт раскроя — количество листов берётся из статистики результатов',
  ]);
  die();
}

$modeSuffix = $calcMode === 'individual'
  ? 'по индивидуальным размерам'
  : 'по одинаковым размерам';

if ($calcMode === 'individual') {
  if (!empty($individualParts)) {
    $partLength = (int)$individualParts[0]['length'];
    $partWidth = (int)$individualParts[0]['width'];
    $partQuantity = array_reduce(
      $individualParts,
      static fn($sum, $row) => $sum + (int)$row['quantity'],
      0
    );

    if ($totalMeters <= 0) {
      $totalMeters = array_reduce(
        $individualParts,
        static fn($sum, $row) => $sum + (int)ceil(($row['length'] / 1000) + ($row['width'] / 1000)) * (int)$row['quantity'],
        0
      );
    }
  }

  if ($partLength <= 0 || $partWidth <= 0) {
    echo Json::encode([
      'status' => 'error',
      'message' => 'Для индивидуального расчета укажите длину и ширину детали',
    ]);
    die();
  }
} elseif ($sheetLength <= 0 || $sheetWidth <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Недостаточно данных формата листа для добавления распила',
  ]);
  die();
}

$fUserId = (int)CSaleBasket::GetBasketUserID();
$parentBasketName = '';

$isRaspilCatalogProduct = static function (int $productId): bool {
  if ($productId <= 0) {
    return false;
  }
  return (int)CIBlockElement::GetIBlockByID($productId) === 29;
};

$parentBasketId = 0;
if ($source === 'basket' && $basketItemId > 0) {
  $parentBasketItem = CSaleBasket::GetList(
    ['ID' => 'ASC'],
    [
      'ID' => $basketItemId,
      'FUSER_ID' => $fUserId,
      'LID' => SITE_ID,
      'ORDER_ID' => 'NULL',
    ],
    false,
    false,
    ['ID', 'PRODUCT_ID', 'NAME']
  )->Fetch();

  if ($parentBasketItem && !$isRaspilCatalogProduct((int)$parentBasketItem['PRODUCT_ID'])) {
    $parentBasketId = (int)$parentBasketItem['ID'];
    $parentBasketName = trim((string)$parentBasketItem['NAME']);
  } else {
    echo Json::encode([
      'status' => 'error',
      'message' => 'Не найдена исходная позиция в корзине для привязки распила',
    ]);
    die();
  }
}

if ($parentBasketId <= 0 && $productId > 0) {
  if ($isRaspilCatalogProduct($productId)) {
    echo Json::encode([
      'status' => 'error',
      'message' => 'Нельзя добавить услугу распила как материал для раскроя',
    ]);
    die();
  }

  $addProductResult = faneraRaspilAddProductToBasket($productId, $sheetsCount);
  if (!$addProductResult['added']) {
    echo Json::encode([
      'status' => 'error',
      'message' => $addProductResult['message'] ?? 'Не удалось добавить товар в корзину',
    ]);
    die();
  }

  $parentBasketId = (int)$addProductResult['basketItemId'];
  $productRow = CIBlockElement::GetByID($productId)->Fetch();
  if ($productRow && !empty($productRow['NAME'])) {
    $parentBasketName = trim((string)$productRow['NAME']);
  }
}

if ($parentBasketId <= 0) {
  $dbBasketItems = CSaleBasket::GetList(
    ['ID' => 'ASC'],
    [
      'FUSER_ID' => $fUserId,
      'LID' => SITE_ID,
      'ORDER_ID' => 'NULL',
      'CAN_BUY' => 'Y',
    ],
    false,
    false,
    ['ID', 'PRODUCT_ID', 'NAME']
  );

  while ($basketItem = $dbBasketItems->Fetch()) {
    if (!$isRaspilCatalogProduct((int)$basketItem['PRODUCT_ID'])) {
      $parentBasketId = (int)$basketItem['ID'];
      $parentBasketName = trim((string)$basketItem['NAME']);
      break;
    }
  }
}

if ($parentBasketId <= 0) {
  echo Json::encode([
    'status' => 'error',
    'message' => $productId > 0
      ? 'Не удалось добавить выбранный товар в корзину'
      : 'Выберите материал фанеры или добавьте товар в корзину и откройте распил из позиции',
  ]);
  die();
}

if ($parentBasketName === '' && $parentBasketId > 0) {
  $parentBasketRow = CSaleBasket::GetList(
    [],
    [
      'ID' => $parentBasketId,
      'ORDER_ID' => 'NULL',
    ],
    false,
    false,
    ['ID', 'NAME']
  )->Fetch();
  if ($parentBasketRow && !empty($parentBasketRow['NAME'])) {
    $parentBasketName = trim((string)$parentBasketRow['NAME']);
  }
}

$serviceProduct = CIBlockElement::GetList(
  [],
  [
    'IBLOCK_ID' => 29,
    '=PROPERTY_RASPILTOLSHCHINA' => $thickness,
    'ACTIVE' => 'Y',
  ],
  false,
  ['nTopCount' => 1],
  ['ID', 'NAME']
)->Fetch();

if (!$serviceProduct || empty($serviceProduct['ID'])) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Для выбранной толщины не найден товар-услуга распила',
  ]);
  die();
}

$serviceName = $parentBasketName !== ''
  ? 'Распил ' . $parentBasketName . ' ' . $modeSuffix
  : (
    $calcMode === 'individual'
      ? sprintf(
        'Распил %d×%d мм, толщина %d мм (%s, листов: %d)',
        max($partLength, $partWidth),
        min($partLength, $partWidth),
        $thickness,
        $modeSuffix,
        $sheetsCount
      )
      : sprintf(
        'Распил %d×%d мм, толщина %d мм (%s, листов: %d)',
        max($sheetLength, $sheetWidth),
        min($sheetLength, $sheetWidth),
        $thickness,
        $modeSuffix,
        $sheetsCount
      )
  );

$basketProps = [
  [
    'NAME' => 'Тип позиции',
    'CODE' => 'RASPIL_SERVICE',
    'VALUE' => 'Y',
    'SORT' => 100,
  ],
  [
    'NAME' => 'Привязка к позиции корзины',
    'CODE' => 'RASPIL_PARENT_BASKET_ID',
    'VALUE' => (string)$parentBasketId,
    'SORT' => 110,
  ],
  [
    'NAME' => 'Режим расчета',
    'CODE' => 'RASPIL_CALC_MODE',
    'VALUE' => $calcMode,
    'SORT' => 120,
  ],
  [
    'NAME' => 'Толщина листа',
    'CODE' => 'RASPIL_THICKNESS',
    'VALUE' => (string)$thickness,
    'SORT' => 130,
  ],
  [
    'NAME' => 'Количество листов',
    'CODE' => 'RASPIL_SHEETS_COUNT',
    'VALUE' => (string)$sheetsCount,
    'SORT' => 140,
  ],
  [
    'NAME' => 'UID распила',
    'CODE' => 'RASPIL_UID',
    'VALUE' => uniqid('raspil_', true),
    'SORT' => 190,
  ],
];

if ($calcMode === 'individual') {
  $basketProps[] = [
    'NAME' => 'Длина детали, мм',
    'CODE' => 'RASPIL_PART_LENGTH',
    'VALUE' => (string)$partLength,
    'SORT' => 150,
  ];
  $basketProps[] = [
    'NAME' => 'Ширина детали, мм',
    'CODE' => 'RASPIL_PART_WIDTH',
    'VALUE' => (string)$partWidth,
    'SORT' => 160,
  ];
  $basketProps[] = [
    'NAME' => 'Количество деталей',
    'CODE' => 'RASPIL_PART_QUANTITY',
    'VALUE' => (string)$partQuantity,
    'SORT' => 170,
  ];
  $basketProps[] = [
    'NAME' => 'Погонных метров на деталь',
    'CODE' => 'RASPIL_METERS_PER_DETAIL',
    'VALUE' => (string)$metersPerDetail,
    'SORT' => 180,
  ];
  $basketProps[] = [
    'NAME' => 'Погонных метров всего',
    'CODE' => 'RASPIL_TOTAL_METERS',
    'VALUE' => (string)$totalMeters,
    'SORT' => 185,
  ];
  if (!empty($individualParts)) {
    $basketProps[] = [
      'NAME' => 'Индивидуальные детали (JSON)',
      'CODE' => 'RASPIL_PARTS_JSON',
      'VALUE' => Json::encode($individualParts),
      'SORT' => 188,
    ];
  }
} else {
  $basketProps[] = [
    'NAME' => 'Вариант распила',
    'CODE' => 'RASPIL_FRAGMENT_VARIANT',
    'VALUE' => $fragmentVariant ?: '-',
    'SORT' => 150,
  ];
  $basketProps[] = [
    'NAME' => 'Погонных метров на лист',
    'CODE' => 'RASPIL_METERS_PER_SHEET',
    'VALUE' => (string)$metersPerSheet,
    'SORT' => 160,
  ];
}

if ($sheetLength > 0) {
  $basketProps[] = [
    'NAME' => 'Длина листа, мм',
    'CODE' => 'RASPIL_SHEET_LENGTH',
    'VALUE' => (string)$sheetLength,
    'SORT' => 192,
  ];
}

if ($sheetWidth > 0) {
  $basketProps[] = [
    'NAME' => 'Ширина листа, мм',
    'CODE' => 'RASPIL_SHEET_WIDTH',
    'VALUE' => (string)$sheetWidth,
    'SORT' => 193,
  ];
}

if (!empty($layoutParts)) {
  $basketProps[] = [
    'NAME' => 'Детали раскроя (JSON)',
    'CODE' => 'RASPIL_LAYOUT_PARTS_JSON',
    'VALUE' => Json::encode($layoutParts, JSON_UNESCAPED_UNICODE),
    'SORT' => 195,
  ];
}

$rewriteFields = [
  'NAME' => $serviceName,
  'CUSTOM_PRICE' => 'Y',
  'PRICE' => $totalCost,
  'CURRENCY' => 'RUB',
  'IGNORE_CALLBACK_FUNC' => 'Y',
  'PRODUCT_PROVIDER_CLASS' => '',
];

$addedBasketId = Add2BasketByProductID((int)$serviceProduct['ID'], 1, $rewriteFields, $basketProps);
if (!$addedBasketId) {
  $errorMessage = 'Не удалось добавить строку распила в корзину';
  if ($ex = $GLOBALS['APPLICATION']->GetException()) {
    $errorMessage = $ex->GetString();
  }

  echo Json::encode([
    'status' => 'error',
    'message' => $errorMessage,
  ]);
  die();
}

if (!isset($_SESSION['local']['raspil_info']) || !is_array($_SESSION['local']['raspil_info'])) {
  $_SESSION['local']['raspil_info'] = [];
}
if (!isset($_SESSION['local']['raspil_info'][(int)$serviceProduct['ID']]) || !is_array($_SESSION['local']['raspil_info'][(int)$serviceProduct['ID']])) {
  $_SESSION['local']['raspil_info'][(int)$serviceProduct['ID']] = [];
}

if ($calcMode === 'individual') {
  $_SESSION['local']['raspil_info'][(int)$serviceProduct['ID']][] = [
    'calc_variant' => 1,
    'depth' => $thickness,
    'detail_quantity' => $partQuantity,
    'sheets_count' => $sheetsCount,
    'langth' => $partLength,
    'width' => $partWidth,
    'curPrice' => $totalCost,
  ];
} else {
  $_SESSION['local']['raspil_info'][(int)$serviceProduct['ID']][] = [
    'calc_variant' => 2,
    'depth' => $thickness,
    'detail_quantity' => $sheetsCount,
    'data_sawed_variant' => $fragmentVariant,
    'langth' => $sheetLength,
    'width' => $sheetWidth,
    'curPrice' => $totalCost,
  ];
}

if (Loader::includeModule('aspro.next') && class_exists('CNext')) {
  CNext::clearBasketCounters();
}

if ($parentBasketId > 0 && $sheetsCount > 0) {
  faneraCuttingUpdateParentBasketQuantity($parentBasketId, $sheetsCount);
}

echo Json::encode([
  'status' => 'ok',
  'message' => 'Распил добавлен в корзину',
  'basketItemId' => (int)$addedBasketId,
  'parentBasketId' => $parentBasketId,
  'productBasketId' => $parentBasketId,
  'productId' => $productId > 0 ? $productId : null,
]);
die();

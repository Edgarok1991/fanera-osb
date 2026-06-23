<?php

const FANERA_CATALOG_IBLOCK_ID = 18;
const FANERA_ROOT_SECTION_ID = 205;
const RASPIL_OSB_SECTION_ID = 206;
const RASPIL_DVP_SECTION_ID = 208;

const FANERA_PROP_SORT = 'SORT_FANERY';
const FANERA_PROP_FORMAT = 'FORMAT_FANERY';
const FANERA_PROP_THICKNESS = 'TOLSHCHINA_FANERY';

if (!function_exists('faneraRaspilSectionBelongsTo')) {
  function faneraRaspilSectionBelongsTo(int $sectionId, int $rootSectionId): bool
  {
    if ($sectionId <= 0 || $rootSectionId <= 0) {
      return false;
    }

    if ($sectionId === $rootSectionId) {
      return true;
    }

    $parentId = $sectionId;
    while ($parentId > 0) {
      $section = CIBlockSection::GetByID($parentId)->Fetch();
      if (!$section) {
        return false;
      }

      $parentId = (int)($section['IBLOCK_SECTION_ID'] ?? 0);
      if ($parentId === $rootSectionId) {
        return true;
      }
    }

    return false;
  }
}

if (!function_exists('faneraRaspilGetCategoryConfig')) {
  /**
   * @return array<string, mixed>|null
   */
  function faneraRaspilGetCategoryConfig(int $sectionId): ?array
  {
    static $cache = [];

    if ($sectionId <= 0) {
      return null;
    }

    if (isset($cache[$sectionId])) {
      return $cache[$sectionId];
    }

    $section = CIBlockSection::GetByID($sectionId)->Fetch();
    if (!$section || (int)($section['IBLOCK_ID'] ?? 0) !== FANERA_CATALOG_IBLOCK_ID) {
      return null;
    }

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_OSB_SECTION_ID)) {
      return $cache[$sectionId] = [
        'materialType' => 'osb',
        'sortProperty' => 'BREND',
        'formatProperty' => 'FORMAT_OSB',
        'thicknessProperty' => 'TOLSHCHINA_OSB',
        'sortLabel' => 'Бренд',
        'requiresSort' => true,
        'priceUnit' => 'шт',
      ];
    }

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_DVP_SECTION_ID)) {
      return $cache[$sectionId] = [
        'materialType' => 'dvp',
        'sortProperty' => null,
        'formatProperty' => 'FORMAT_PLITY',
        'thicknessProperty' => 'TOLSHCHINA_PLITY',
        'sortLabel' => null,
        'requiresSort' => false,
        'priceUnit' => 'шт',
      ];
    }

    if (faneraRaspilSectionBelongsTo($sectionId, FANERA_ROOT_SECTION_ID)) {
      return $cache[$sectionId] = [
        'materialType' => 'fanera',
        'sortProperty' => FANERA_PROP_SORT,
        'formatProperty' => FANERA_PROP_FORMAT,
        'thicknessProperty' => FANERA_PROP_THICKNESS,
        'sortLabel' => 'Сорт',
        'requiresSort' => true,
        'priceUnit' => 'лист',
      ];
    }

    return null;
  }
}

if (!function_exists('faneraRaspilAppendCategoryMeta')) {
  /**
   * @param array<string, mixed> $category
   * @return array<string, mixed>
   */
  function faneraRaspilAppendCategoryMeta(array $category): array
  {
    $sectionId = (int)($category['id'] ?? 0);
    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config) {
      return $category;
    }

    return array_merge($category, [
      'materialType' => (string)$config['materialType'],
      'sortLabel' => $config['sortLabel'],
      'requiresSort' => (bool)$config['requiresSort'],
      'priceUnit' => (string)$config['priceUnit'],
    ]);
  }
}

if (!function_exists('faneraRaspilGetCategories')) {
  /**
   * @return array<int, array{id: int, code: string, name: string, materialType?: string, sortLabel?: string|null, requiresSort?: bool, priceUnit?: string}>
   */
  function faneraRaspilGetCategories(): array
  {
    $categories = [];
    $rsSections = CIBlockSection::GetList(
      ['SORT' => 'ASC', 'NAME' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => FANERA_ROOT_SECTION_ID,
        'ACTIVE' => 'Y',
        'GLOBAL_ACTIVE' => 'Y',
      ],
      false,
      ['ID', 'NAME', 'CODE']
    );

    while ($section = $rsSections->Fetch()) {
      $sectionId = (int)$section['ID'];
      if ($sectionId <= 0) {
        continue;
      }

      $categories[] = faneraRaspilAppendCategoryMeta([
        'id' => $sectionId,
        'code' => (string)($section['CODE'] ?? ''),
        'name' => trim((string)($section['NAME'] ?? '')),
      ]);
    }

    foreach ([RASPIL_OSB_SECTION_ID, RASPIL_DVP_SECTION_ID] as $rootSectionId) {
      $section = CIBlockSection::GetByID($rootSectionId)->Fetch();
      if (!$section || ($section['ACTIVE'] ?? 'N') !== 'Y') {
        continue;
      }

      $categories[] = faneraRaspilAppendCategoryMeta([
        'id' => $rootSectionId,
        'code' => (string)($section['CODE'] ?? ''),
        'name' => trim((string)($section['NAME'] ?? '')),
      ]);
    }

    return $categories;
  }
}

if (!function_exists('faneraRaspilFindFormatEnumIdsByProperty')) {
  /**
   * @return int[]
   */
  function faneraRaspilFindFormatEnumIdsByProperty(string $propertyCode, int $sheetLength, int $sheetWidth): array
  {
    $length = max($sheetLength, $sheetWidth);
    $width = min($sheetLength, $sheetWidth);
    if ($length <= 0 || $width <= 0 || $propertyCode === '') {
      return [];
    }

    $property = CIBlockProperty::GetList([], [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'CODE' => $propertyCode,
    ])->Fetch();
    if (!$property || empty($property['ID'])) {
      return [];
    }

    $propertyId = (int)$property['ID'];
    $rsEnums = CIBlockPropertyEnum::GetList(
      ['SORT' => 'ASC'],
      ['PROPERTY_ID' => $propertyId]
    );

    $enumIds = [];
    while ($enum = $rsEnums->Fetch()) {
      $label = mb_strtolower(trim((string)($enum['VALUE'] ?? '')));
      if (!preg_match('/(\d+)\s*[*xх×]\s*(\d+)/u', $label, $matches)) {
        continue;
      }

      $enumLength = max((int)$matches[1], (int)$matches[2]);
      $enumWidth = min((int)$matches[1], (int)$matches[2]);
      if ($enumLength === $length && $enumWidth === $width) {
        $enumIds[] = (int)$enum['ID'];
      }
    }

    return array_values(array_unique($enumIds));
  }
}

if (!function_exists('faneraRaspilFindFormatEnumIdByProperty')) {
  function faneraRaspilFindFormatEnumIdByProperty(string $propertyCode, int $sheetLength, int $sheetWidth): int
  {
    $enumIds = faneraRaspilFindFormatEnumIdsByProperty($propertyCode, $sheetLength, $sheetWidth);
    return $enumIds[0] ?? 0;
  }
}

if (!function_exists('faneraRaspilFindFormatEnumId')) {
  function faneraRaspilFindFormatEnumId(int $sheetLength, int $sheetWidth): int
  {
    return faneraRaspilFindFormatEnumIdByProperty(FANERA_PROP_FORMAT, $sheetLength, $sheetWidth);
  }
}

if (!function_exists('faneraRaspilFindThicknessEnumIdByProperty')) {
  function faneraRaspilFindThicknessEnumIdByProperty(string $propertyCode, float $thickness): int
  {
    if ($thickness <= 0 || $propertyCode === '') {
      return 0;
    }

    $property = CIBlockProperty::GetList([], [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'CODE' => $propertyCode,
    ])->Fetch();
    if (!$property || empty($property['ID'])) {
      return 0;
    }

    $propertyId = (int)$property['ID'];
    $rsEnums = CIBlockPropertyEnum::GetList(
      ['SORT' => 'ASC'],
      ['PROPERTY_ID' => $propertyId]
    );

    $bestMatchId = 0;
    $bestDiff = PHP_FLOAT_MAX;

    while ($enum = $rsEnums->Fetch()) {
      $label = trim((string)($enum['VALUE'] ?? ''));
      if (!preg_match('/^(\d+(?:[.,]\d+)?)\s*мм$/u', $label, $matches)) {
        continue;
      }

      $enumValue = (float)str_replace(',', '.', $matches[1]);
      $diff = abs($enumValue - $thickness);
      if ($diff < 0.05 && $diff < $bestDiff) {
        $bestDiff = $diff;
        $bestMatchId = (int)$enum['ID'];
      }
    }

    return $bestMatchId;
  }
}

if (!function_exists('faneraRaspilFindThicknessEnumId')) {
  function faneraRaspilFindThicknessEnumId(int $thickness): int
  {
    return faneraRaspilFindThicknessEnumIdByProperty(FANERA_PROP_THICKNESS, (float)$thickness);
  }
}

if (!function_exists('faneraRaspilGetSortsForSection')) {
  /**
   * @return array<int, array{id: int, name: string}>
   */
  function faneraRaspilGetSortsForSection(int $sectionId): array
  {
    if ($sectionId <= 0) {
      return [];
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config || empty($config['requiresSort']) || empty($config['sortProperty'])) {
      return [];
    }

    $sortProperty = (string)$config['sortProperty'];
    $sortMap = [];
    $rsElements = CIBlockElement::GetList(
      ['NAME' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => $sectionId,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'ACTIVE' => 'Y',
        'ACTIVE_DATE' => 'Y',
        '!PROPERTY_' . $sortProperty => false,
      ],
      ['PROPERTY_' . $sortProperty],
      false,
      ['ID', 'PROPERTY_' . $sortProperty]
    );

    while ($row = $rsElements->Fetch()) {
      $enumId = (int)($row['PROPERTY_' . $sortProperty . '_ENUM_ID'] ?? 0);
      $enumValue = trim((string)($row['PROPERTY_' . $sortProperty . '_VALUE'] ?? ''));
      if ($enumId <= 0 || $enumValue === '') {
        continue;
      }
      $sortMap[$enumId] = [
        'id' => $enumId,
        'name' => $enumValue,
      ];
    }

    $sorts = array_values($sortMap);
    usort($sorts, static fn($a, $b) => strcmp($a['name'], $b['name']));

    return $sorts;
  }
}

if (!function_exists('faneraRaspilResolveProduct')) {
  /**
   * @return array{found: bool, productId?: int, name?: string, price?: float, currency?: string, canBuy?: bool, priceUnit?: string, message?: string}
   */
  function faneraRaspilResolveProduct(int $sectionId, int $sortEnumId, int $sheetLength, int $sheetWidth, float $thickness): array
  {
    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config) {
      return [
        'found' => false,
        'message' => 'Выбранная категория не поддерживается для распила',
      ];
    }

    if ($thickness <= 0 || $sheetLength <= 0 || $sheetWidth <= 0) {
      return [
        'found' => false,
        'message' => 'Укажите формат листа и толщину',
      ];
    }

    if (!empty($config['requiresSort']) && $sortEnumId <= 0) {
      $label = mb_strtolower((string)($config['sortLabel'] ?? 'параметр'));
      return [
        'found' => false,
        'message' => 'Укажите ' . $label,
      ];
    }

    $formatEnumIds = faneraRaspilFindFormatEnumIdsByProperty(
      (string)$config['formatProperty'],
      $sheetLength,
      $sheetWidth
    );
    if (!$formatEnumIds) {
      return [
        'found' => false,
        'message' => 'Для выбранного формата листа не найдено соответствие в каталоге',
      ];
    }

    $thicknessEnumId = faneraRaspilFindThicknessEnumIdByProperty(
      (string)$config['thicknessProperty'],
      $thickness
    );
    if ($thicknessEnumId <= 0) {
      return [
        'found' => false,
        'message' => 'Для выбранной толщины не найдено соответствие в каталоге',
      ];
    }

    $filter = [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'SECTION_ID' => $sectionId,
      'INCLUDE_SUBSECTIONS' => 'Y',
      'ACTIVE' => 'Y',
      'ACTIVE_DATE' => 'Y',
      'PROPERTY_' . $config['formatProperty'] => count($formatEnumIds) === 1 ? $formatEnumIds[0] : $formatEnumIds,
      'PROPERTY_' . $config['thicknessProperty'] => $thicknessEnumId,
    ];

    if (!empty($config['requiresSort']) && !empty($config['sortProperty'])) {
      $filter['PROPERTY_' . $config['sortProperty']] = $sortEnumId;
    }

    $rsElements = CIBlockElement::GetList(
      ['CATALOG_AVAILABLE' => 'DESC', 'NAME' => 'ASC'],
      $filter,
      false,
      ['nTopCount' => 2],
      ['ID', 'NAME', 'IBLOCK_ID']
    );

    $products = [];
    while ($element = $rsElements->Fetch()) {
      $products[] = $element;
    }

    if (!$products) {
      return [
        'found' => false,
        'message' => 'Товар с выбранными параметрами не найден в каталоге',
      ];
    }

    if (count($products) > 1) {
      $hint = !empty($config['sortLabel'])
        ? ' — уточните ' . mb_strtolower((string)$config['sortLabel'])
        : '';
      return [
        'found' => false,
        'message' => 'Найдено несколько товаров с такими параметрами' . $hint,
      ];
    }

    $productId = (int)$products[0]['ID'];
    $productName = trim((string)$products[0]['NAME']);
    $price = 0.0;
    $currency = 'RUB';
    $canBuy = true;

    if (CModule::IncludeModule('catalog')) {
      $catalogProduct = CCatalogProduct::GetByID($productId);
      if ($catalogProduct) {
        $canBuy = ($catalogProduct['AVAILABLE'] ?? 'Y') === 'Y';
      }

      $basePrice = CPrice::GetBasePrice($productId);
      if (is_array($basePrice)) {
        $price = (float)($basePrice['PRICE'] ?? 0);
        $currency = (string)($basePrice['CURRENCY'] ?? 'RUB');
      }
    }

    return [
      'found' => true,
      'productId' => $productId,
      'name' => $productName,
      'price' => $price,
      'currency' => $currency,
      'canBuy' => $canBuy,
      'priceUnit' => (string)$config['priceUnit'],
    ];
  }
}

if (!function_exists('faneraRaspilAddProductToBasket')) {
  /**
   * @return array{added: bool, basketItemId?: int, message?: string}
   */
  function faneraRaspilAddProductToBasket(int $productId, int $quantity): array
  {
    if ($productId <= 0 || $quantity <= 0) {
      return [
        'added' => false,
        'message' => 'Некорректные параметры добавления товара',
      ];
    }

    if ((int)CIBlockElement::GetIBlockByID($productId) !== FANERA_CATALOG_IBLOCK_ID) {
      return [
        'added' => false,
        'message' => 'Выбранный товар не относится к каталогу',
      ];
    }

    $basketItemId = Add2BasketByProductID($productId, $quantity, [], []);
    if (!$basketItemId) {
      $message = 'Не удалось добавить товар в корзину';
      if ($ex = $GLOBALS['APPLICATION']->GetException()) {
        $message = $ex->GetString();
      }

      return [
        'added' => false,
        'message' => $message,
      ];
    }

    return [
      'added' => true,
      'basketItemId' => (int)$basketItemId,
    ];
  }
}

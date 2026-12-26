<?php

if (file_exists(__DIR__ . '/catalog_raspil_helpers.php')) {
  require_once __DIR__ . '/catalog_raspil_helpers.php';
}

if (!function_exists('faneraCuttingUpdateParentBasketQuantity')) {
  /**
   * @return array{updated: bool, quantity?: int, message?: string}
   */
  function faneraCuttingUpdateParentBasketQuantity(int $parentBasketId, int $sheetsCount): array
  {
    if ($parentBasketId <= 0 || $sheetsCount <= 0) {
      return [
        'updated' => false,
        'message' => 'Некорректные параметры количества листов',
      ];
    }

    $fUserId = (int)CSaleBasket::GetBasketUserID(true);
    $parentBasketItem = CSaleBasket::GetList(
      [],
      [
        'ID' => $parentBasketId,
        'FUSER_ID' => $fUserId,
        'LID' => SITE_ID,
        'ORDER_ID' => 'NULL',
      ],
      false,
      false,
      ['ID', 'PRODUCT_ID', 'QUANTITY']
    )->Fetch();

    if (!$parentBasketItem) {
      return [
        'updated' => false,
        'message' => 'Позиция товара в корзине не найдена',
      ];
    }

    $productId = (int)$parentBasketItem['PRODUCT_ID'];
    if ($productId > 0 && (int)CIBlockElement::GetIBlockByID($productId) === 29) {
      return [
        'updated' => false,
        'message' => 'Нельзя изменить количество у услуги распила',
      ];
    }

    $updated = CSaleBasket::Update($parentBasketId, [
      'QUANTITY' => $sheetsCount,
    ]);

    if (!$updated) {
      return [
        'updated' => false,
        'message' => 'Не удалось обновить количество листов в корзине',
      ];
    }

    return [
      'updated' => true,
      'quantity' => $sheetsCount,
    ];
  }
}

if (!function_exists('faneraCuttingGetBasketPropValue')) {
  function faneraCuttingGetBasketPropValue(int $basketId, string $code): string
  {
    if ($basketId <= 0 || $code === '' || !CModule::IncludeModule('sale')) {
      return '';
    }

    $prop = CSaleBasket::GetPropsList(
      ['SORT' => 'ASC'],
      [
        'BASKET_ID' => $basketId,
        'CODE' => $code,
      ],
      false,
      false,
      ['VALUE']
    )->Fetch();

    return trim((string)($prop['VALUE'] ?? ''));
  }
}

if (!function_exists('faneraCuttingFindServiceRowByParentId')) {
  function faneraCuttingFindServiceRowByParentId(int $parentBasketId): ?array
  {
    if ($parentBasketId <= 0 || !CModule::IncludeModule('sale')) {
      return null;
    }

    $fUserId = (int)CSaleBasket::GetBasketUserID(true);
    if ($fUserId <= 0) {
      return null;
    }

    $dbBasketItems = CSaleBasket::GetList(
      ['ID' => 'ASC'],
      [
        'FUSER_ID' => $fUserId,
        'LID' => SITE_ID,
        'ORDER_ID' => 'NULL',
      ],
      false,
      false,
      ['ID', 'NAME', 'PRODUCT_ID']
    );

    while ($basketItem = $dbBasketItems->Fetch()) {
      $linkedParentId = (int)faneraCuttingGetBasketPropValue((int)$basketItem['ID'], 'RASPIL_PARENT_BASKET_ID');
      if ($linkedParentId !== $parentBasketId) {
        continue;
      }

      if (faneraCuttingGetBasketPropValue((int)$basketItem['ID'], 'RASPIL_SERVICE') !== 'Y') {
        continue;
      }

      return $basketItem;
    }

    return null;
  }
}

if (!function_exists('faneraCuttingParseLayoutPartsJson')) {
  /**
   * @return array<int, array<string, mixed>>
   */
  function faneraCuttingParseLayoutPartsJson(string $json): array
  {
    if ($json === '') {
      return [];
    }

    try {
      $decoded = \Bitrix\Main\Web\Json::decode($json);
    } catch (\Throwable $e) {
      return [];
    }

    if (!is_array($decoded)) {
      return [];
    }

    $parts = [];
    foreach ($decoded as $row) {
      if (!is_array($row)) {
        continue;
      }

      $length = (int)round((float)str_replace(',', '.', (string)($row['length'] ?? 0)));
      $width = (int)round((float)str_replace(',', '.', (string)($row['width'] ?? 0)));
      $quantity = max(1, (int)floor((float)str_replace(',', '.', (string)($row['quantity'] ?? 1))));
      if ($length <= 0 || $width <= 0) {
        continue;
      }

      $parts[] = [
        'id' => isset($row['id']) ? (int)$row['id'] : null,
        'length' => $length,
        'width' => $width,
        'quantity' => $quantity,
        'label' => trim((string)($row['label'] ?? '')),
        'canRotate' => !isset($row['canRotate']) || (bool)$row['canRotate'],
        'sourceType' => trim((string)($row['sourceType'] ?? 'individual')) ?: 'individual',
      ];
    }

    return $parts;
  }
}

if (!function_exists('faneraCuttingSaveLayoutPartsSession')) {
  /**
   * Session backup — basket props VALUE is varchar(255) and truncates full JSON.
   *
   * @param array<int, array<string, mixed>> $parts
   */
  function faneraCuttingSaveLayoutPartsSession(int $parentBasketId, array $parts): void
  {
    if ($parentBasketId <= 0) {
      return;
    }
    if (!isset($_SESSION['local']) || !is_array($_SESSION['local'])) {
      $_SESSION['local'] = [];
    }
    if (!isset($_SESSION['local']['raspil_layout_parts']) || !is_array($_SESSION['local']['raspil_layout_parts'])) {
      $_SESSION['local']['raspil_layout_parts'] = [];
    }
    $_SESSION['local']['raspil_layout_parts'][$parentBasketId] = array_values($parts);
  }
}

if (!function_exists('faneraCuttingClearLayoutPartsSession')) {
  function faneraCuttingClearLayoutPartsSession(int $parentBasketId): void
  {
    if ($parentBasketId <= 0) {
      return;
    }
    if (!empty($_SESSION['local']['raspil_layout_parts'][$parentBasketId])) {
      unset($_SESSION['local']['raspil_layout_parts'][$parentBasketId]);
    }
  }
}

if (!function_exists('faneraCuttingLoadLayoutPartsSession')) {
  /**
   * @return array<int, array<string, mixed>>
   */
  function faneraCuttingLoadLayoutPartsSession(int $parentBasketId): array
  {
    if ($parentBasketId <= 0) {
      return [];
    }
    $rows = $_SESSION['local']['raspil_layout_parts'][$parentBasketId] ?? null;
    if (!is_array($rows) || !$rows) {
      return [];
    }
    return faneraCuttingParseLayoutPartsJson(
      \Bitrix\Main\Web\Json::encode(array_values($rows), JSON_UNESCAPED_UNICODE)
    );
  }
}

if (!function_exists('faneraCuttingWriteChunkedBasketProp')) {
  /**
   * Store a long string in basket props as RASPIL_*_CHUNKS + RASPIL_*_0..N
   * (each VALUE ≤ 240 chars — Bitrix column is varchar(255)).
   */
  function faneraCuttingWriteChunkedBasketProp(int $basketId, string $prefix, string $value): void
  {
    if ($basketId <= 0 || $prefix === '' || !class_exists('\Bitrix\Sale\Internals\BasketPropertyTable')) {
      return;
    }

    $codesToClear = [$prefix . '_JSON', $prefix . '_CHUNKS'];
    for ($i = 0; $i < 40; $i += 1) {
      $codesToClear[] = $prefix . '_' . $i;
    }

    $clearSet = array_fill_keys($codesToClear, true);
    $existing = \Bitrix\Sale\Internals\BasketPropertyTable::getList([
      'filter' => ['=BASKET_ID' => $basketId],
      'select' => ['ID', 'CODE'],
    ]);
    while ($row = $existing->fetch()) {
      $code = (string)($row['CODE'] ?? '');
      if ($code !== '' && isset($clearSet[$code])) {
        \Bitrix\Sale\Internals\BasketPropertyTable::delete((int)$row['ID']);
      }
    }

    if ($value === '') {
      return;
    }

    $chunkSize = 240;
    $length = strlen($value);
    $chunkCount = (int)ceil($length / $chunkSize);
    $sort = 195;

    \Bitrix\Sale\Internals\BasketPropertyTable::add([
      'BASKET_ID' => $basketId,
      'NAME' => 'Детали раскроя (чанки)',
      'CODE' => $prefix . '_CHUNKS',
      'VALUE' => (string)$chunkCount,
      'SORT' => $sort,
    ]);

    for ($i = 0; $i < $chunkCount; $i += 1) {
      $chunk = substr($value, $i * $chunkSize, $chunkSize);
      \Bitrix\Sale\Internals\BasketPropertyTable::add([
        'BASKET_ID' => $basketId,
        'NAME' => 'Детали раскроя [' . $i . ']',
        'CODE' => $prefix . '_' . $i,
        'VALUE' => $chunk,
        'SORT' => $sort + 1 + $i,
      ]);
    }
  }
}

if (!function_exists('faneraCuttingReadChunkedBasketProp')) {
  function faneraCuttingReadChunkedBasketProp(int $basketId, string $prefix): string
  {
    if ($basketId <= 0 || $prefix === '') {
      return '';
    }

    $chunksMeta = faneraCuttingGetBasketPropValue($basketId, $prefix . '_CHUNKS');
    $chunkCount = (int)$chunksMeta;
    if ($chunkCount > 0) {
      $json = '';
      for ($i = 0; $i < $chunkCount; $i += 1) {
        $json .= faneraCuttingGetBasketPropValue($basketId, $prefix . '_' . $i);
      }
      if ($json !== '') {
        return $json;
      }
    }

    // Legacy single prop (often truncated at 255 — may still work for tiny sets).
    return faneraCuttingGetBasketPropValue($basketId, $prefix . '_JSON');
  }
}

if (!function_exists('faneraCuttingPersistLayoutParts')) {
  /**
   * @param array<int, array<string, mixed>> $parts
   */
  function faneraCuttingPersistLayoutParts(int $parentBasketId, int $serviceBasketId, array $parts): void
  {
    faneraCuttingSaveLayoutPartsSession($parentBasketId, $parts);

    if ($serviceBasketId <= 0 || !$parts) {
      return;
    }

    try {
      $json = \Bitrix\Main\Web\Json::encode(array_values($parts), JSON_UNESCAPED_UNICODE);
    } catch (\Throwable $e) {
      return;
    }

    faneraCuttingWriteChunkedBasketProp($serviceBasketId, 'RASPIL_LAYOUT_PARTS', $json);
  }
}

if (!function_exists('faneraCuttingResolveCategorySectionId')) {
  function faneraCuttingResolveCategorySectionId(int $sectionId): int
  {
    if ($sectionId <= 0 || !function_exists('faneraRaspilSectionBelongsTo')) {
      return 0;
    }

    if (defined('RASPIL_OSB_SECTION_ID') && faneraRaspilSectionBelongsTo($sectionId, (int)RASPIL_OSB_SECTION_ID)) {
      return (int)RASPIL_OSB_SECTION_ID;
    }

    if (defined('RASPIL_DVP_SECTION_ID') && faneraRaspilSectionBelongsTo($sectionId, (int)RASPIL_DVP_SECTION_ID)) {
      return (int)RASPIL_DVP_SECTION_ID;
    }

    if (defined('RASPIL_FSF_BIRCH_SECTION_ID') && faneraRaspilSectionBelongsTo($sectionId, (int)RASPIL_FSF_BIRCH_SECTION_ID)) {
      return (int)RASPIL_FSF_BIRCH_SECTION_ID;
    }

    if (defined('RASPIL_FSF_CONIFER_SECTION_ID') && faneraRaspilSectionBelongsTo($sectionId, (int)RASPIL_FSF_CONIFER_SECTION_ID)) {
      return (int)RASPIL_FSF_CONIFER_SECTION_ID;
    }

    if (!defined('FANERA_ROOT_SECTION_ID') || !faneraRaspilSectionBelongsTo($sectionId, (int)FANERA_ROOT_SECTION_ID)) {
      return 0;
    }

    $currentSectionId = $sectionId;
    while ($currentSectionId > 0) {
      $section = CIBlockSection::GetByID($currentSectionId)->Fetch();
      if (!$section) {
        return 0;
      }

      $parentSectionId = (int)($section['IBLOCK_SECTION_ID'] ?? 0);
      if ($parentSectionId === (int)FANERA_ROOT_SECTION_ID) {
        return $currentSectionId;
      }

      $currentSectionId = $parentSectionId;
    }

    return 0;
  }
}

if (!function_exists('faneraCuttingGetMaterialSelectionForProduct')) {
  /**
   * @return array{sectionId: int, sortEnumId: int}
   */
  function faneraCuttingGetMaterialSelectionForProduct(int $productId): array
  {
    if ($productId <= 0 || !CModule::IncludeModule('iblock')) {
      return ['sectionId' => 0, 'sortEnumId' => 0];
    }

    $iblockId = (int)CIBlockElement::GetIBlockByID($productId);
    if ($iblockId <= 0) {
      return ['sectionId' => 0, 'sortEnumId' => 0];
    }

    $sectionId = 0;
    $dbGroups = CIBlockElement::GetElementGroups($productId, true, ['ID']);
    while ($group = $dbGroups->Fetch()) {
      $resolved = faneraCuttingResolveCategorySectionId((int)($group['ID'] ?? 0));
      if ($resolved > 0) {
        $sectionId = $resolved;
        break;
      }
    }

    if ($sectionId <= 0 || !function_exists('faneraRaspilGetCategoryConfig')) {
      return ['sectionId' => $sectionId, 'sortEnumId' => 0];
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    $sortPropertyCode = (string)($config['sortProperty'] ?? '');
    $requiresSort = !empty($config['requiresSort']);
    $usesSubsectionVariants = function_exists('faneraRaspilUsesSubsectionVariants')
      && faneraRaspilUsesSubsectionVariants($config);

    if (!$requiresSort) {
      return ['sectionId' => $sectionId, 'sortEnumId' => 0];
    }

    if ($usesSubsectionVariants && function_exists('faneraRaspilResolveSubsectionVariantForProduct')) {
      $variantId = faneraRaspilResolveSubsectionVariantForProduct($sectionId, $productId);
      return [
        'sectionId' => $sectionId,
        'sortEnumId' => $variantId,
      ];
    }

    if ($sortPropertyCode === '') {
      return ['sectionId' => $sectionId, 'sortEnumId' => 0];
    }

    $sortEnumId = 0;
    $sortRawValue = '';
    $dbProperty = CIBlockElement::GetProperty($iblockId, $productId, ['SORT' => 'ASC'], ['CODE' => $sortPropertyCode]);
    while ($property = $dbProperty->Fetch()) {
      $enumId = (int)($property['VALUE_ENUM_ID'] ?? 0);
      if ($enumId > 0) {
        $sortEnumId = $enumId;
        break;
      }

      $value = trim((string)($property['VALUE'] ?? ''));
      if ($value !== '' && $sortRawValue === '') {
        $sortRawValue = $value;
      }
    }

    if ($sortEnumId <= 0 && function_exists('faneraRaspilGetSortsForSection')) {
      $productName = '';
      $element = CIBlockElement::GetList(
        [],
        ['ID' => $productId, 'IBLOCK_ID' => $iblockId],
        false,
        ['nTopCount' => 1],
        ['ID', 'NAME']
      )->Fetch();
      if ($element) {
        $productName = trim((string)($element['NAME'] ?? ''));
      }

      $normalize = static function (string $value): string {
        $value = mb_strtolower($value);
        $value = preg_replace('/[^\p{L}\p{N}]+/u', '', $value);
        return trim((string)$value);
      };

      $sorts = faneraRaspilGetSortsForSection($sectionId);
      foreach ($sorts as $sortItem) {
        $candidateId = (int)($sortItem['id'] ?? 0);
        $candidateName = trim((string)($sortItem['name'] ?? ''));
        if ($candidateId <= 0 || $candidateName === '') {
          continue;
        }

        $candidateNameNorm = $normalize($candidateName);
        if ($candidateNameNorm === '') {
          continue;
        }

        $rawNorm = $normalize($sortRawValue);
        if ($rawNorm !== '' && (
          mb_strpos($rawNorm, $candidateNameNorm) !== false ||
          mb_strpos($candidateNameNorm, $rawNorm) !== false
        )) {
          $sortEnumId = $candidateId;
          break;
        }

        $productNameNorm = $normalize($productName);
        if ($productNameNorm !== '' && mb_strpos($productNameNorm, $candidateNameNorm) !== false) {
          $sortEnumId = $candidateId;
          break;
        }
      }
    }

    return [
      'sectionId' => $sectionId,
      'sortEnumId' => $sortEnumId,
    ];
  }
}

if (!function_exists('faneraCuttingGetRaspilStateForBasketItem')) {
  /**
   * @return array{found: bool, parts?: array, sheetLength?: int, sheetWidth?: int, thickness?: int, calcMode?: string, fragmentVariant?: string, productName?: string, materialSectionId?: int, materialSortEnumId?: int}
   */
  function faneraCuttingGetRaspilStateForBasketItem(int $parentBasketId): array
  {
    if ($parentBasketId <= 0 || !CModule::IncludeModule('sale')) {
      return ['found' => false];
    }

    $fUserId = (int)CSaleBasket::GetBasketUserID(true);
    $parentBasketItem = CSaleBasket::GetList(
      [],
      [
        'ID' => $parentBasketId,
        'FUSER_ID' => $fUserId,
        'LID' => SITE_ID,
        'ORDER_ID' => 'NULL',
      ],
      false,
      false,
      ['ID', 'NAME', 'PRODUCT_ID']
    )->Fetch();

    if (!$parentBasketItem) {
      return ['found' => false];
    }

    $materialSelection = faneraCuttingGetMaterialSelectionForProduct((int)($parentBasketItem['PRODUCT_ID'] ?? 0));

    $serviceRow = faneraCuttingFindServiceRowByParentId($parentBasketId);
    if (!$serviceRow) {
      return [
        'found' => false,
        'productName' => trim((string)($parentBasketItem['NAME'] ?? '')),
        'materialSectionId' => (int)($materialSelection['sectionId'] ?? 0),
        'materialSortEnumId' => (int)($materialSelection['sortEnumId'] ?? 0),
      ];
    }

    $serviceBasketId = (int)$serviceRow['ID'];
    // Chunked props first (full JSON), then session backup, then legacy truncated props.
    $layoutJson = faneraCuttingReadChunkedBasketProp($serviceBasketId, 'RASPIL_LAYOUT_PARTS');
    $parts = faneraCuttingParseLayoutPartsJson($layoutJson);

    if (!$parts) {
      $parts = faneraCuttingLoadLayoutPartsSession($parentBasketId);
    }

    if (!$parts) {
      $legacyJson = faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_PARTS_JSON');
      $parts = faneraCuttingParseLayoutPartsJson($legacyJson);
    }

    $sheetLength = (int)faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_SHEET_LENGTH');
    $sheetWidth = (int)faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_SHEET_WIDTH');
    $thickness = (int)faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_THICKNESS');
    $calcMode = faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_CALC_MODE');
    $fragmentVariant = faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_FRAGMENT_VARIANT');

    return [
      'found' => true,
      'parts' => $parts,
      'sheetLength' => $sheetLength,
      'sheetWidth' => $sheetWidth,
      'thickness' => $thickness,
      'calcMode' => $calcMode,
      'fragmentVariant' => $fragmentVariant,
      'productName' => trim((string)($parentBasketItem['NAME'] ?? '')),
      'materialSectionId' => (int)($materialSelection['sectionId'] ?? 0),
      'materialSortEnumId' => (int)($materialSelection['sortEnumId'] ?? 0),
    ];
  }
}

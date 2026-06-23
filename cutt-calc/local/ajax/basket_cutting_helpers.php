<?php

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

if (!function_exists('faneraCuttingGetRaspilStateForBasketItem')) {
  /**
   * @return array{found: bool, parts?: array, sheetLength?: int, sheetWidth?: int, thickness?: int, calcMode?: string, fragmentVariant?: string, productName?: string}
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
      ['ID', 'NAME']
    )->Fetch();

    if (!$parentBasketItem) {
      return ['found' => false];
    }

    $serviceRow = faneraCuttingFindServiceRowByParentId($parentBasketId);
    if (!$serviceRow) {
      return [
        'found' => false,
        'productName' => trim((string)($parentBasketItem['NAME'] ?? '')),
      ];
    }

    $serviceBasketId = (int)$serviceRow['ID'];
    $layoutJson = faneraCuttingGetBasketPropValue($serviceBasketId, 'RASPIL_LAYOUT_PARTS_JSON');
    $parts = faneraCuttingParseLayoutPartsJson($layoutJson);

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
    ];
  }
}

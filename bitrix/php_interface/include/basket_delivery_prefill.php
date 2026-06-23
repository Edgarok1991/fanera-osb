<?php

if (!function_exists('faneraIsRaspilBasketProductId')) {
  function faneraIsRaspilBasketProductId(int $productId): bool
  {
    if ($productId <= 0) {
      return false;
    }

    return (int)CIBlockElement::GetIBlockByID($productId) === 29;
  }
}

if (!function_exists('faneraGetBasketDeliveryPrefill')) {
  /**
   * @return array{weightKg: float, sheetsCount: float, price: float}
   */
  function faneraGetBasketDeliveryPrefill(): array
  {
    $result = [
      'weightKg' => 0.0,
      'sheetsCount' => 0.0,
      'price' => 0.0,
    ];

    if (!CModule::IncludeModule('sale')) {
      return $result;
    }

    $fUserId = (int)CSaleBasket::GetBasketUserID(true);
    if ($fUserId <= 0) {
      return $result;
    }

    $totalWeightGrams = 0.0;
    $totalPrice = 0.0;
    $sheetsCount = 0.0;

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
      ['ID', 'PRODUCT_ID', 'QUANTITY', 'WEIGHT', 'PRICE']
    );

    require_once __DIR__ . '/basket_delivery_helpers.php';

    while ($basketItem = $dbBasketItems->Fetch()) {
      $productId = (int)($basketItem['PRODUCT_ID'] ?? 0);
      if ($productId <= 0 || faneraIsRaspilBasketProductId($productId)) {
        continue;
      }

      if (faneraIsDeliveryBasketItem($basketItem)) {
        continue;
      }

      $quantity = max(0.0, (float)($basketItem['QUANTITY'] ?? 0));
      if ($quantity <= 0) {
        continue;
      }

      $sheetsCount += $quantity;
      $totalPrice += max(0.0, (float)($basketItem['PRICE'] ?? 0)) * $quantity;

      $itemWeightGrams = max(0.0, (float)($basketItem['WEIGHT'] ?? 0));
      if ($itemWeightGrams <= 0 && CModule::IncludeModule('catalog')) {
        $catalogProduct = CCatalogProduct::GetByID($productId);
        if (is_array($catalogProduct)) {
          $itemWeightGrams = max(0.0, (float)($catalogProduct['WEIGHT'] ?? 0));
        }
      }

      if ($itemWeightGrams > 0) {
        $totalWeightGrams += $itemWeightGrams * $quantity;
      }
    }

    if ($totalWeightGrams > 0) {
      $result['weightKg'] = round($totalWeightGrams / 1000, 1);
    }

    $result['sheetsCount'] = $sheetsCount;
    $result['price'] = round($totalPrice);

    return $result;
  }
}

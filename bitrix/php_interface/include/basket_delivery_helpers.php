<?php

if (!function_exists('faneraMarkDeliveryProductAvailable')) {
  function faneraMarkDeliveryProductAvailable(int $productId): void
  {
    if ($productId <= 0 || !CModule::IncludeModule('catalog')) {
      return;
    }

    $fields = [
      'ID' => $productId,
      'AVAILABLE' => 'Y',
      'CAN_BUY_ZERO' => 'Y',
      'QUANTITY_TRACE' => 'N',
      'QUANTITY' => 999999,
      'WEIGHT' => 0,
    ];

    if (CCatalogProduct::GetByID($productId)) {
      CCatalogProduct::Update($productId, $fields);
    } else {
      CCatalogProduct::Add($fields);
    }
  }
}

if (!function_exists('faneraFindDedicatedDeliveryProductId')) {
  function faneraFindDedicatedDeliveryProductId(): int
  {
    if (!CModule::IncludeModule('iblock')) {
      return 0;
    }

    $lookupFilters = [
      [
        'IBLOCK_ID' => 18,
        '=XML_ID' => 'FANERA_DELIVERY_SERVICE',
        'ACTIVE' => 'Y',
      ],
      [
        'IBLOCK_ID' => 18,
        '=CODE' => 'fanera-delivery-service',
        'ACTIVE' => 'Y',
      ],
      [
        'IBLOCK_ID' => 18,
        'NAME' => 'Доставка',
        'ACTIVE' => 'Y',
      ],
    ];

    foreach ($lookupFilters as $filter) {
      $row = CIBlockElement::GetList(
        ['ID' => 'ASC'],
        $filter,
        false,
        ['nTopCount' => 1],
        ['ID']
      )->Fetch();

      if ($row) {
        return (int)$row['ID'];
      }
    }

    return 0;
  }
}

if (!function_exists('faneraEnsureDeliveryCarrierProduct')) {
  function faneraEnsureDeliveryCarrierProduct(): int
  {
    static $productId = null;
    if ($productId !== null) {
      return $productId;
    }

    if (!CModule::IncludeModule('iblock') || !CModule::IncludeModule('catalog')) {
      return $productId = 0;
    }

    $productId = faneraFindDedicatedDeliveryProductId();
    if ($productId <= 0) {
      $sectionId = 205;
      $section = CIBlockSection::GetList(
        [],
        [
          'IBLOCK_ID' => 18,
          'ID' => $sectionId,
          'ACTIVE' => 'Y',
        ],
        false,
        ['ID']
      )->Fetch();
      if (!$section) {
        $section = CIBlockSection::GetList(
          ['ID' => 'ASC'],
          [
            'IBLOCK_ID' => 18,
            'ACTIVE' => 'Y',
          ],
          false,
          ['nTopCount' => 1],
          ['ID']
        )->Fetch();
        $sectionId = $section ? (int)$section['ID'] : 0;
      }

      $element = new CIBlockElement();
      $newProductId = (int)$element->Add([
        'IBLOCK_ID' => 18,
        'IBLOCK_SECTION_ID' => $sectionId,
        'NAME' => 'Доставка',
        'CODE' => 'fanera-delivery-service',
        'XML_ID' => 'FANERA_DELIVERY_SERVICE',
        'ACTIVE' => 'Y',
        'SORT' => 10000,
      ]);

      if ($newProductId <= 0) {
        return $productId = 0;
      }

      $productId = $newProductId;

      $basePriceGroupId = 0;
      $priceGroup = CCatalogGroup::GetList(
        ['SORT' => 'ASC'],
        ['BASE' => 'Y'],
        false,
        ['nTopCount' => 1],
        ['ID']
      )->Fetch();
      if ($priceGroup) {
        $basePriceGroupId = (int)$priceGroup['ID'];
      }

      if ($basePriceGroupId > 0) {
        CPrice::Add([
          'PRODUCT_ID' => $productId,
          'CATALOG_GROUP_ID' => $basePriceGroupId,
          'PRICE' => 0,
          'CURRENCY' => 'RUB',
        ]);
      }
    }

    faneraMarkDeliveryProductAvailable($productId);
    COption::SetOptionString('main', 'fanera_delivery_carrier_product_id', (string)$productId);

    return $productId;
  }
}

if (!function_exists('faneraResolveDeliveryCarrierProductId')) {
  function faneraResolveDeliveryCarrierProductId(): int
  {
    static $productId = null;
    if ($productId !== null) {
      return $productId;
    }

    if (!CModule::IncludeModule('iblock') || !CModule::IncludeModule('catalog')) {
      return $productId = 0;
    }

    $isAvailableProduct = static function (int $id): bool {
      if ($id <= 0 || (int)CIBlockElement::GetIBlockByID($id) !== 18) {
        return false;
      }

      $row = CIBlockElement::GetList(
        [],
        [
          'ID' => $id,
          'IBLOCK_ID' => 18,
          'ACTIVE' => 'Y',
          'CATALOG_AVAILABLE' => 'Y',
        ],
        false,
        ['nTopCount' => 1],
        ['ID']
      )->Fetch();

      return (bool)$row;
    };

    $savedId = (int)COption::GetOptionString('main', 'fanera_delivery_carrier_product_id', '0');
    if ($savedId > 0 && $isAvailableProduct($savedId)) {
      return $productId = $savedId;
    }

    $lookupFilters = [
      [
        'IBLOCK_ID' => 18,
        '=XML_ID' => 'FANERA_DELIVERY_SERVICE',
        'ACTIVE' => 'Y',
        'CATALOG_AVAILABLE' => 'Y',
      ],
      [
        'IBLOCK_ID' => 18,
        '=CODE' => 'fanera-delivery-service',
        'ACTIVE' => 'Y',
        'CATALOG_AVAILABLE' => 'Y',
      ],
      [
        'IBLOCK_ID' => 18,
        'NAME' => 'Доставка',
        'ACTIVE' => 'Y',
        'CATALOG_AVAILABLE' => 'Y',
      ],
      [
        'IBLOCK_ID' => 18,
        'ACTIVE' => 'Y',
        'CATALOG_AVAILABLE' => 'Y',
      ],
    ];

    foreach ($lookupFilters as $filter) {
      $row = CIBlockElement::GetList(
        ['ID' => 'ASC'],
        $filter,
        false,
        ['nTopCount' => 1],
        ['ID']
      )->Fetch();

      if (!$row) {
        continue;
      }

      $foundId = (int)$row['ID'];
      COption::SetOptionString('main', 'fanera_delivery_carrier_product_id', (string)$foundId);

      return $productId = $foundId;
    }

    return $productId = 0;
  }
}

if (!function_exists('faneraIsDeliveryBasketItem')) {
  function faneraIsDeliveryBasketItem(array $basketItem): bool
  {
    $basketId = (int)($basketItem['ID'] ?? 0);
    if ($basketId <= 0) {
      return false;
    }

    return faneraIsDeliveryBasketItemId($basketId);
  }
}

if (!function_exists('faneraIsDeliveryBasketItemId')) {
  function faneraIsDeliveryBasketItemId(int $basketId): bool
  {
    if ($basketId <= 0 || !CModule::IncludeModule('sale')) {
      return false;
    }

    $prop = CSaleBasket::GetPropsList(
      ['SORT' => 'ASC'],
      [
        'BASKET_ID' => $basketId,
        'CODE' => 'DELIVERY_SERVICE',
      ],
      false,
      false,
      ['ID', 'VALUE']
    )->Fetch();

    return $prop && strtoupper(trim((string)($prop['VALUE'] ?? ''))) === 'Y';
  }
}

if (!function_exists('faneraRemoveDeliveryFromBasket')) {
  function faneraRemoveDeliveryFromBasket(): void
  {
    if (!CModule::IncludeModule('sale')) {
      return;
    }

    $fUserId = (int)CSaleBasket::GetBasketUserID(true);
    if ($fUserId <= 0) {
      return;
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
      ['ID']
    );

    while ($basketItem = $dbBasketItems->Fetch()) {
      if (!faneraIsDeliveryBasketItem($basketItem)) {
        continue;
      }

      CSaleBasket::Delete((int)$basketItem['ID']);
    }
  }
}

if (!function_exists('faneraAddDeliveryToBasket')) {
  /**
   * @return array{added: bool, basketItemId?: int, message?: string}
   */
  function faneraAddDeliveryToBasket(float $price, string $address = ''): array
  {
    if ($price <= 0) {
      return [
        'added' => false,
        'message' => 'Сначала рассчитайте стоимость доставки',
      ];
    }

    if (!CModule::IncludeModule('sale') || !CModule::IncludeModule('catalog') || !CModule::IncludeModule('iblock')) {
      return [
        'added' => false,
        'message' => 'Не удалось подключить модули Bitrix',
      ];
    }

    $productId = faneraEnsureDeliveryCarrierProduct();
    if ($productId <= 0) {
      return [
        'added' => false,
        'message' => 'Не найден товар-основа для добавления доставки в корзину',
      ];
    }

    faneraRemoveDeliveryFromBasket();

    $address = trim($address);
    $serviceName = 'Доставка';
    if ($address !== '') {
      $serviceName .= ' — ' . $address;
    }

    $basketProps = [
      [
        'NAME' => 'Тип позиции',
        'CODE' => 'DELIVERY_SERVICE',
        'VALUE' => 'Y',
        'SORT' => 100,
      ],
      [
        'NAME' => 'Адрес доставки',
        'CODE' => 'DELIVERY_ADDRESS',
        'VALUE' => $address,
        'SORT' => 110,
      ],
      [
        'NAME' => 'UID доставки',
        'CODE' => 'DELIVERY_UID',
        'VALUE' => uniqid('delivery_', true),
        'SORT' => 120,
      ],
    ];

    $rewriteFields = [
      'NAME' => $serviceName,
      'CUSTOM_PRICE' => 'Y',
      'PRICE' => round($price, 2),
      'CURRENCY' => 'RUB',
      'IGNORE_CALLBACK_FUNC' => 'Y',
      'PRODUCT_PROVIDER_CLASS' => '',
    ];

    $addedBasketId = Add2BasketByProductID($productId, 1, $rewriteFields, $basketProps);
    if (!$addedBasketId) {
      $message = 'Не удалось добавить доставку в корзину';
      if ($ex = $GLOBALS['APPLICATION']->GetException()) {
        $message = $ex->GetString();
      }

      return [
        'added' => false,
        'message' => $message,
      ];
    }

    if (CModule::IncludeModule('aspro.next') && class_exists('CNext')) {
      CNext::clearBasketCounters();
    }

    return [
      'added' => true,
      'basketItemId' => (int)$addedBasketId,
    ];
  }
}

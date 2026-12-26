<?php

require_once $_SERVER['DOCUMENT_ROOT'] . '/bitrix/php_interface/include/provisional_order_number.php';

AddEventHandler('sale', 'OnBeforeOrderAccountNumberSet', 'faneraOnBeforeOrderAccountNumberSet');

AddEventHandler("sale", "OnOrderNewSendEmail", "bxModifySaleMails");

//-- ���������� ���������� �������

function bxModifySaleMails($orderID, &$eventName, &$arFields)
{
  $arOrder = CSaleOrder::GetByID($orderID);
  
  //-- �������� �������� � �����
  $order_props = CSaleOrderPropsValue::GetOrderProps($orderID);
  $phone="";
  $index = ""; 
  $country_name = "";
  $city_name = "";  
  $address = "";
  while ($arProps = $order_props->Fetch())
  {
    if ($arProps["CODE"] == "PHONE")
    {
       $phone = htmlspecialchars($arProps["VALUE"]);
    }
    if ($arProps["CODE"] == "LOCATION")
    {
        $arLocs = CSaleLocation::GetByID($arProps["VALUE"]);
        $country_name =  $arLocs["COUNTRY_NAME_ORIG"];
        $city_name = $arLocs["CITY_NAME_ORIG"];
    }

    if ($arProps["CODE"] == "INDEX")
    {
      $index = $arProps["VALUE"];   
    }

    if ($arProps["CODE"] == "ADDRESS")
    {
      $address = $arProps["VALUE"];
    }
  }

  $full_address = $index.", ".$country_name."-".$city_name.", ".$address;

  //-- �������� �������� ������ ��������
  $arDeliv = CSaleDelivery::GetByID($arOrder["DELIVERY_ID"]);
  $delivery_name = "";
  if ($arDeliv)
  {
    $delivery_name = $arDeliv["NAME"];
  }

  //-- �������� �������� ��������� �������   
  $arPaySystem = CSalePaySystem::GetByID($arOrder["PAY_SYSTEM_ID"]);
  $pay_system_name = "";
  if ($arPaySystem)
  {
    $pay_system_name = $arPaySystem["NAME"];
  }

  //-- ��������� ����� ���� � ������ �����������
  $arFields["ORDER_DESCRIPTION"] = $arOrder["USER_DESCRIPTION"]; 
  $arFields["PHONE"] =  $phone;
  $arFields["DELIVERY_NAME"] =  $delivery_name;
  $arFields["PAY_SYSTEM_NAME"] =  $pay_system_name;
  $arFields["FULL_ADDRESS"] = $full_address;   
  $arFields["PRICE_DELIVERY"] = $arOrder["PRICE_DELIVERY"]; // ��������� ��������
}

/* ------------------------------------------------------ */


AddEventHandler("sale", "OnBeforeBasketAdd", "OnBeforePresentToBasket");
function  OnBeforePresentToBasket(&$arFields)
{
   if(CModule::IncludeModule("iblock"))
   {
		//if ($arFields["IBLOCK_ID"] == 29) {
				//$arFields["NAME"] .= "!!!";
		//}
		/*
$file = '/home/f/faneraosb/public_html/bitrix/php_interface/test.log';
// Open the file to get existing content
$current = file_get_contents($file);
// Append a new person to the file
$current .= "---"."/n\n";
$current .= print_r($arFields, true);
// Write the contents back to the file
file_put_contents($file, $current);
*/
       /*$arFilter = array("IBLOCK_ID" => 1, 'ID' => $arFields['PRODUCT_ID']);
       $arSelect = array('IBLOCK_ID',"PROPERTY_KOD_NOMENKLATURY");
       $rsElement = CIBlockElement::GetList(array('SORT' => 'ASC'), $arFilter, false, false, $arSelect);
       if ($arElement = $rsElement->GetNext()) 
       {
           $arFields['PROPS'][] = array(
               'NAME'  => "��� ������������",
               'CODE'  => "KOD_NOMENKLATURY",
               'VALUE' => $arElement["PROPERTY_KOD_NOMENKLATURY_VALUE"],
               'SORT'  => 0
           );
       }
       */
   }
   return;
}

// by leann ��������� ��������
$eventManager = \Bitrix\Main\EventManager::getInstance();
$eventManager->addEventHandler('sale', 'onSaleDeliveryHandlersClassNamesBuildList', 'addCustomDeliveryServices');

function addCustomDeliveryServices(\Bitrix\Main\Event $event)
{
    $result = new \Bitrix\Main\EventResult(
        \Bitrix\Main\EventResult::SUCCESS, 
        array(
            'Sale\Handlers\Delivery\CustomHandler' => '/bitrix/php_interface/include/sale_delivery/delivery_weight_dependent_handler.php'
        )
    );

    return $result;
}

//by leann ��������������� �������
function pprint_r($var){
	print "<pre>";
	print_r($var);
	print "</pre>";
}

/*leann andrewb Loader service - new fields for page "Delivery and Payment"*/
$eventManager->addEventHandler('corsik.yadelivery', 'OnYandexAfterCalculatePrice', 'OnYandexAfterCalculatePriceHandler');
function OnYandexAfterCalculatePriceHandler(&$a, $b, $c){  
  $weight = $b["order"]["weight"] / 1000000; // tonn
  if($weight < 1){
    $weight = 1;
  }
  if($b["order"]["manipulator"] == "true"){
    $a += 20000;
  }  
  if($b["order"]["orderDeliveryFast"] == "true"){
    $a *= 2.5;
  }
  if($b["order"]["orderDeliveryTime"] == "true"){
    $a *= 2;
  }
	$weight = $b["order"]["weight"] / 1000; // kg
	if($weight < 1){
	  $weight = 1;
	}
  if($b["order"]["orderLoaderHouse"] == "true"){
	if (ceil($weight) < 10000) {
		$a += 2000 + 2000 * ceil($weight / 1000);
	} else {
		$a += 2000 + 1000 * ceil($weight / 1000);
	}
  }
  if($b["order"]["orderLoaderElevator"] == "true"){
    $a += 4000 * ceil($weight / 1000);
  }
  if($b["order"]["orderLoaderFloor"] == "true" && $b["order"]["orderLoaderFloorNumber"] > 0){
	if (ceil($weight) < 5000) {
		$a += 3000 + 200 * $b["order"]["orderLoaderFloorNumber"] * ceil($weight / 100);
	} else {
		$a += 3000 + 50 * $b["order"]["orderLoaderFloorNumber"] * ceil($weight / 100);
	}
    
  }
}
/*leann andrewb Loader service - extra service for delivery*/
use Bitrix\Main; 
Bitrix\Main\EventManager::getInstance()->addEventHandler(
	'sale',
	'onSaleDeliveryExtraServicesClassNamesBuildList',
	'extraDeliveryLoaderOnFloor'
);	
function extraDeliveryLoaderOnFloor(Main\Event $event){		
	return new Main\EventResult(
		Main\EventResult::SUCCESS,
		array(
			'extraDeliveryLoaderClassOnFloor' => '/bitrix/php_interface/include/loader_service/extraDeliveryLoaderClassOnFloor.php',
      'extraDeliveryLoaderClassFourHours' => '/bitrix/php_interface/include/loader_service/extraDeliveryLoaderClassFourHours.php',
      'extraDeliveryLoaderClassHouse' => '/bitrix/php_interface/include/loader_service/extraDeliveryLoaderClassHouse.php',
      'extraDeliveryLoaderClassElevator' => '/bitrix/php_interface/include/loader_service/extraDeliveryLoaderClassElevator.php',
      'extraDeliveryLoaderClassTime' => '/bitrix/php_interface/include/loader_service/extraDeliveryLoaderClassTime.php',
		)
	);
}
/*leann andrewb Loader service - extra service for delivery*/
AddEventHandler('main', 'OnBeforeEventSend', "OnBeforeEventSendHandler");
function OnBeforeEventSendHandler(&$arFields, &$arTemplate){                
  if($arTemplate["EVENT_NAME"] == "SALE_NEW_ORDER"){                                        
    CModule::IncludeModule("sale");
    $order = \Bitrix\Sale\Order::load($arFields["ORDER_ID"]);
    
    $shipmentCollection = $order->getShipmentCollection();
    foreach ($shipmentCollection as $shipment){
        
        if ($shipment->isSystem())
        continue;

        $dileveryId = $shipment->getField("DELIVERY_ID");
        $extraValues = $shipment->getExtraServices();

        $extraServicesManager = new \Bitrix\Sale\Delivery\ExtraServices\Manager($dileveryId, "", $extraValues);
        $extraServices = $extraServicesManager->getItems();

        $arExtras = [8 => "Y", 9 => "value", 10 => "Y", 11 => "Y", 12 => "value", 13 => "Y"];
        $EXTRA_SERVICE = [];
        foreach($extraServices as $extra){				          
          if($arExtras[$extra->getId()] == "value" && !empty($extra->getValue()) && $extra->getValue() != "N" && $extra->getValue() != 0){
            $EXTRA_SERVICE[$extra->getId()] .= $extra->getName()." (".$extra->getValue().")";
          }elseif($arExtras[$extra->getId()] == "Y" && $extra->getValue() == "Y"){
            $EXTRA_SERVICE[$extra->getId()] .= $extra->getName();
          }
        }
    }        
    
    if(is_array($EXTRA_SERVICE) && count($EXTRA_SERVICE) > 0){
      $arFields["EXTRA_SERVICE"] = "Дополнительная услуга: ".implode(" ", $EXTRA_SERVICE)."<br /><br />";
    }
  }          
}

use Bitrix\Main\Loader;
use Bitrix\Sale\Delivery\Services\Manager;
Loader::includeModule('sale');
function getDeliveryExtraServices($deliveryId)
{
    // Получаем объект службы доставки
    $deliveryService = Manager::getObjectById($deliveryId);
    
    if (!$deliveryService) {
        return [];
    }
    
    // Получаем дополнительные сервисы доставки
    $extraServicesManager = $deliveryService->getExtraServices();
    
    if (!$extraServicesManager) {
        return [];
    }
    
    // Получаем массив дополнительных сервисов
    $extraServices = $extraServicesManager->getItems();
    
    $result = [];
    foreach ($extraServices as $extraService) {
        $result[$extraService->getId()] = [
            'id' => $extraService->getId(),
            'code' => $extraService->getCode(),
            'name' => $extraService->getName(),
            'value' => $extraService->getValue(),
            'price' => $extraService->getPrice()
        ];
    }
    
    return $result;
}

/*leann разбивка отгрузок по лимиту на вес товаров в одной отгрузке */
// Получить цену товаров при создании корзины
/*
AddEventHandler('sale', 'OnSaleComponentOrderOneStepFinal', "OnSaleComponentOrderOneStepFinalHandler");
function OnSaleComponentOrderOneStepFinalHandler($ID, $arOrder, $arParams)
{
	global $USER;

	// лимит по которому разбиваются машины
	$weight_limit = 10000000;

    //Записываем стоимость товаров
    //$_SESSION['ORDER_BASKET_PRICE'] = $order->getBasket()->getPrice();
    
    //Записываем код текущей страны из свойства заказа с id = 24
    //$_SESSION['ORDER_LOCATION'] = $arUserResult['ORDER_PROP']['24'];
    
    //print_r($arOrder);
    
    //Bitrix\Sale\Basket->getWeight();
    //file_put_contents("/home/bitrix/www/test_log_2024-08-12.log", date("Y-m-d H:i:s O", time())."\n".$arOrder["ID"]."\nDELIVERY_ID=".$arOrder["DELIVERY_ID"]."\nSTATUS_ID=".$arOrder["STATUS_ID"]."\n-----\n", FILE_APPEND); 

	if ($arOrder["ID"] && $arOrder["DELIVERY_ID"] && $arOrder["STATUS_ID"] == "N" && $USER->isAdmin()) {
		$order = Bitrix\Sale\Order::load($arOrder["ID"]);
		// @var $shipmentCollection \Bitrix\Sale\ShipmentCollection
		$shipmentCollection = $order->getShipmentCollection();
		$basepricedelivery = $shipmentCollection->getBasePriceDelivery();
		$shipmentCollection->clearCollection();
		
		$weight_of_one_car = $weight_limit;
		$quontity_of_item_pack = 0;
		$delivery_summ = 0;
		$basket_weight = $order->getBasket()->getWeight();
		foreach ($order->getBasket()->getOrderableItems() as $item) {
			
			// @var $item \Bitrix\Sale\BasketItem
			// @var $shipmentItem \Bitrix\Sale\ShipmentItem
			// @var $item \Bitrix\Sale\BasketItem
			 
			// $item = $basketItems[0];
			// $item->getId();         // ID записи в корзине
			// $item->getProductId();  // ID товара
			// $item->getPrice();      // Цена за единицу
			// $item->getQuantity();   // Количество
			// $item->getFinalPrice(); // Сумма
			// $item->getWeight();     // Вес
			// $item->getField('NAME');// Любое поле товара в корзине
			// $item->canBuy();        // true, если доступно для покупки
			// $item->isDelay();       // true, если отложено

			$quontity_of_item_pack = $item->getQuantity();
			while ($quontity_of_item_pack > 0 && $item->getWeight() < $weight_limit && $item->getWeight() > 0) {
				if ($weight_of_one_car + $item->getWeight() >= $weight_limit) {
					$weight_of_one_car = 0;
					
					if ($shipment) {
						$shipment_delivery_summ = round(
							$basepricedelivery/($basket_weight/$shipment->getWeight())
						, 2, PHP_ROUND_HALF_DOWN);
						//$shipment->setBasePriceDelivery($shipment_delivery_summ, true);
						//$shipment->setField('PRICE_DELIVERY', $shipment_delivery_summ);
						$delivery_summ += $shipment_delivery_summ ;
					}
					
					// @var $shipment \Bitrix\Sale\Shipment 
					$shipment = $shipmentCollection->createItem(
						Bitrix\Sale\Delivery\Services\Manager::getObjectById(intval($arOrder["DELIVERY_ID"]))
					);
					//$shipment->getWeight();
					
					// @var $shipmentItemCollection \Bitrix\Sale\ShipmentItemCollection 
					$shipmentItemCollection = $shipment->getShipmentItemCollection();
					$shipment->setField('CURRENCY', $order->getCurrency());
				}
				
				$quantity = min(
					$quontity_of_item_pack, 
					floor(($weight_limit-$weight_of_one_car)/$item->getWeight())
				);
				$quontity_of_item_pack -= $quantity;
				$weight_of_one_car += $quantity*$item->getWeight();
				
				$shipmentItem = $shipmentItemCollection->createItem($item);
				$shipmentItem->setQuantity($quantity);
			}
		}
		
		$shipment_delivery_summ = $basepricedelivery - $delivery_summ;
		//$shipment->setBasePriceDelivery($shipment_delivery_summ, false);
		//$shipment->setField('PRICE_DELIVERY', $shipment_delivery_summ);
		
		//$shipmentCollection->calculateDelivery();

		$order->save(); 
	}

}
*/


/*leann добавление дополнительной информации в заказ */
/*leann добавление подробности о распилах из калькулятора которые лежат в сессии */

use Bitrix\Highloadblock\HighloadBlockTable as HLBT;
CModule::IncludeModule("highloadblock");

AddEventHandler("sale", "OnSaleOrderBeforeSaved", "addCustomTextToOrderComment");
function addCustomTextToOrderComment(\Bitrix\Sale\Order $order)
{
	// заполним массивы с информацией о вариантах распила и форматах листов
	$sawed_variants = [];
	//$entity_data_class = GetEntityDataClassByTable_("b_hlbd_variantraspila");
	$hlblock = HLBT::getList(["filter" => ["TABLE_NAME" => "b_hlbd_variantraspila"]])->fetch();
	$entity = HLBT::compileEntity($hlblock);
	$entity_data_class = $entity->getDataClass();
	$arData = $entity_data_class::getList(
		array(
			'select' => array('ID', 'UF_NAME', 'UF_XML_ID'),
			'order' => array('UF_SORT' => 'ASC'),
			'filter' => []
		)
	)->fetchAll();
	foreach ($arData as $key => $arHlEl) {
		$sawed_variants[$arHlEl["UF_XML_ID"]] = $arHlEl["UF_NAME"];
	}
	
	$dimensions = [];
	//$entity_data_class = GetEntityDataClassByTable_("b_hlbd_dimensions");
	$hlblock = HLBT::getList(["filter" => ["TABLE_NAME" => "b_hlbd_dimensions"]])->fetch();
	$entity = HLBT::compileEntity($hlblock);
	$entity_data_class = $entity->getDataClass();
	$arData = $entity_data_class::getList(
		array(
			'select' => array('ID', 'UF_NAME', 'UF_XML_ID'),
			'order' => array('UF_SORT' => 'ASC'),
			'filter' => []
		)
	)->fetchAll();
	foreach ($arData as $key => $arHlEl) {
		$dimensions[$arHlEl["UF_XML_ID"]] = $arHlEl["UF_NAME"];
	}
	
	// Получаем данные заказа
	//$order = $event->getParameter("ENTITY");
	//$orderFields = $order->getParameter("fields");
	
	$test_additional = "";
	// Проверяем нужно ли добавлять дополнительную информацию в заказ
	if (!empty($_SESSION["local"]["raspil_info"]) && is_array($_SESSION["local"]["raspil_info"])) {
		// Формируем информацию для добавления в заказ
		foreach ($_SESSION["local"]["raspil_info"] as $key => $value) {
			$text_additional .= "\nИнформацию по распилу с ID ".$key."\n";
			if (is_array($value)) {
				foreach ($value as $key_ => $value_) {
					if (isset($value_["calc_variant"]) && $value_["calc_variant"] == 2) {
						$text_additional .= " Распил № ".($key_+1)." на одинаковые фрагменты: \n";
						//if (isset($value_["data_dimensions_select"])) $text_additional .= "  Формат листа код ".$value_["data_dimensions_select"]."\n";
						//if (isset($value_["data_sawed_variant"])) $text_additional .= "  Вариант распила код ".$value_["data_sawed_variant"]."\n";
						if (isset($value_["data_dimensions_select"]) && isset($dimensions[$value_["data_dimensions_select"]])) $text_additional .= "  Формат листа ".$dimensions[$value_["data_dimensions_select"]]."\n";
						if (isset($value_["data_sawed_variant"]) && isset($sawed_variants[$value_["data_sawed_variant"]])) $text_additional .= "  Вариант распила ".$sawed_variants[$value_["data_sawed_variant"]]."\n";
						if (isset($value_["depth"])) $text_additional .= "  Толщина листа ".$value_["depth"]."\n";
						if (isset($value_["detail_quantity"])) $text_additional .= "  Количество листов ".$value_["detail_quantity"]."\n";
					} else {
						$text_additional .= " Распил № ".($key_+1)." по заданным размерам: \n";
						if (isset($value_["langth"])) $text_additional .= "  Длина листа ".$value_["langth"]."\n";
						if (isset($value_["width"])) $text_additional .= "  Ширина листа ".$value_["width"]."\n";
						if (isset($value_["depth"])) $text_additional .= "  Толщина листа ".$value_["depth"]."\n";
						if (isset($value_["detail_quantity"])) $text_additional .= "  Количество деталей ".$value_["detail_quantity"]."\n";
					}
				}
			}
		}
		// Добавляем текст в поле дополнительной информации (USER_DESCRIPTION)
		if (empty($order->getField('COMMENTS'))) {
			$order->setField('COMMENTS', $text_additional);
			//$orderFields['USER_DESCRIPTION'] = $text_additional;
			//$orderFields['COMMENTS'] = $text_additional;
		} else {
			$order->setField('COMMENTS', $order->getField('COMMENTS').$text_additional);
			//$orderFields['USER_DESCRIPTION'] .= $text_additional;
			//$orderFields['COMMENTS'] .= $text_additional;
		}
		
		// Отчищаем данные о информации из сессий
		unset($_SESSION["local"]["raspil_info"]);
		//$order->save();
	}
	
	$text_additional = "";
	// @var $shipmentCollection \Bitrix\Sale\ShipmentCollection
	$shipmentCollection = $order->getShipmentCollection();
	foreach ($shipmentCollection as $key=>$shipmentItem) {
		if ($shipmentItem->isSystem()) { continue; }
		$shipmentItemFieldValues = $shipmentItem->getFieldValues();
		$shipmentExtraServices = $shipmentItem->getExtraServices();
		$extraServicesCaptions = getDeliveryExtraServices($shipmentItemFieldValues["DELIVERY_ID"]);
		if (!empty($shipmentExtraServices)) {
			foreach ($shipmentExtraServices as $key => $value) {
				if (!empty($value) && $value != "N") {
					if ($value == "Y") {
						$text_additional .= $extraServicesCaptions[$key]["name"]."\n";
					} elseif (!empty($extraServicesCaptions[$key]["name"])) {
						$text_additional .= $extraServicesCaptions[$key]["name"].": ".$value."\n";
					} else {
						$text_additional .= "Услуга с ключём ".$key.": ".$value."\n";
					}
				}
			}
		}
	}
	if (!empty($text_additional)) {
		$text_additional = "Доп сервисы для ".$shipmentItemFieldValues["DELIVERY_NAME"]."(ID: ".$shipmentItemFieldValues["DELIVERY_ID"].")"."\n".$text_additional;
		$order->setField('COMMENTS', $order->getField('COMMENTS').$text_additional);
	}
	
	// Возвращаем успешный результат
	// return new \Bitrix\Main\EventResult(\Bitrix\Main\EventResult::SUCCESS);
	return new Main\EventResult(
                Main\EventResult::SUCCESS, $order
            );
}

/* leann удалим информацию о распиле из сессий для доп. инфо, если удаляется сам объект из корзины */
AddEventHandler("sale", "OnBeforeSaleBasketItemEntityDeleted", "clearSessionSawedOnBasketDelete");
function clearSessionSawedOnBasketDelete(\Bitrix\Sale\BasketItem $basketItem)
{
	$basketItemId = (int)$basketItem->getId();
	// Получаем ID товара
	$productId = $basketItem->getProductId();
	// Получаем ID инфоблока товара
	$iblockId = (int) CIBlockElement::GetIBlockByID($productId);
	
	// Если товар из инфоблока с ID 29 - распилы, очищаем $_SESSION["local"]["raspil_info"]
	if ($iblockId == 29) {
		unset($_SESSION["local"]["raspil_info"][$productId]);
	}

	// Если удаляется основная товарная позиция, удаляем все привязанные к ней строки распила.
	if ($iblockId != 29 && $basketItemId > 0) {
		$fUserId = (int)$basketItem->getField('FUSER_ID');
		$siteId = (string)$basketItem->getField('LID');
		$linkedRaspilBasketIds = [];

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
			if ($currentBasketId <= 0 || $currentBasketId === $basketItemId) {
				continue;
			}

			$dbParentProp = CSaleBasket::GetPropsList(
				[],
				[
					'BASKET_ID' => $currentBasketId,
					'CODE' => 'RASPIL_PARENT_BASKET_ID',
				],
				false,
				false,
				['VALUE']
			);
			$arParentProp = $dbParentProp->Fetch();
			if ((int)$arParentProp['VALUE'] === $basketItemId) {
				$linkedRaspilBasketIds[$currentBasketId] = $currentBasketId;
			}
		}

		// Fallback: ищем привязку напрямую по props, если цикл корзины не нашел элементы.
		if (empty($linkedRaspilBasketIds)) {
			$dbPropsFallback = CSaleBasket::GetPropsList(
				[],
				[
					'CODE' => 'RASPIL_PARENT_BASKET_ID',
					'VALUE' => (string)$basketItemId,
				]
			);

			while ($arPropFallback = $dbPropsFallback->Fetch()) {
				$propBasketId = (int)$arPropFallback['BASKET_ID'];
				if ($propBasketId > 0 && $propBasketId !== $basketItemId) {
					$linkedRaspilBasketIds[$propBasketId] = $propBasketId;
				}
			}
		}

		foreach ($linkedRaspilBasketIds as $linkedBasketId) {
			if ($linkedBasketId === $basketItemId) {
				continue;
			}

			$arLinkedBasketItem = CSaleBasket::GetList(
				[],
				[
					'ID' => $linkedBasketId,
					'ORDER_ID' => 'NULL',
				],
				false,
				false,
				['ID', 'PRODUCT_ID']
			)->Fetch();

			if (!$arLinkedBasketItem) {
				continue;
			}

			$linkedProductId = (int)$arLinkedBasketItem['PRODUCT_ID'];
			$linkedIblockId = (int)CIBlockElement::GetIBlockByID($linkedProductId);
			if ($linkedIblockId != 29) {
				continue;
			}

			unset($_SESSION["local"]["raspil_info"][$linkedProductId]);
			CSaleBasket::Delete($linkedBasketId);
		}
	}

	// After the item is actually removed, burn the reserved number if the cart is empty.
	if (function_exists('faneraOrderNumberMaybeBurnIfBasketEmpty')) {
		AddEventHandler('main', 'OnAfterEpilog', static function () {
			static $done = false;
			if ($done) {
				return;
			}
			$done = true;
			faneraOrderNumberMaybeBurnIfBasketEmpty();
		});
	}
	
	// Возвращаем успешный результат
	return new \Bitrix\Main\EventResult(\Bitrix\Main\EventResult::SUCCESS);
}

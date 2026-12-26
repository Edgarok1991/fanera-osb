<?define("STATISTIC_SKIP_ACTIVITY_CHECK", "true");?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/prolog_before.php");

if(!\Bitrix\Main\Loader::includeModule("sale") || !\Bitrix\Main\Loader::includeModule("catalog") || !\Bitrix\Main\Loader::includeModule("iblock") || !\Bitrix\Main\Loader::includeModule("aspro.next"))
{
	echo "failure";
	return;
}

if(!empty($_REQUEST["add_item"]))
{
	if($_REQUEST["add_item"] == "Y")
	{
		if($_REQUEST["quantity"])
			$_REQUEST["quantity"] = floatval($_REQUEST["quantity"]);

		$product_properties=$arSkuProp=array();
		$successfulAdd = true;
		$strErrorExt='';

		$dbBasketItems = CSaleBasket::GetList(
			array("NAME" => "ASC", "ID" => "ASC"),
			array("PRODUCT_ID" => $_REQUEST["item"], "FUSER_ID" => CSaleBasket::GetBasketUserID(), "LID" => SITE_ID, "ORDER_ID" => "NULL"),
			false, false, array("ID", "DELAY")
		)->Fetch();
		if(!empty($dbBasketItems) && $dbBasketItems["DELAY"] == "Y")
		{
			$arFields = array("DELAY" => "N", "SUBSCRIBE" => "N");
			if($_REQUEST["quantity"])
				$arFields['QUANTITY'] = $_REQUEST["quantity"];
			CSaleBasket::Update($dbBasketItems["ID"], $arFields);
		}
		else
		{
			$intProductIBlockID = (int)CIBlockElement::GetIBlockByID($_REQUEST["item"]);
			if(0 < $intProductIBlockID)
			{
				if($_REQUEST["add_props"]=="Y"){
					$arSkuProp=json_decode($_REQUEST["props"]);
					if ($intProductIBlockID == $_REQUEST["iblockID"])
					{
						if($_REQUEST["props"])
						{
							$product_properties = CIBlockPriceTools::CheckProductProperties(
								$_REQUEST["iblockID"],
								$_REQUEST["item"],
								$arSkuProp,
								$_REQUEST["prop"],
								$_REQUEST['part_props'] == 'Y'
							);
							if (!is_array($product_properties))
							{
								$strError = "CATALOG_PARTIAL_BASKET_PROPERTIES_ERROR";
								$successfulAdd = false;
							}
						}else
						{
							$strError = "CATALOG_EMPTY_BASKET_PROPERTIES_ERROR";
							$successfulAdd  = false;
						}
					}else
					{
						$skuAddProps = (isset($_REQUEST['basket_props']) && !empty($_REQUEST['basket_props']) ? $_REQUEST['basket_props'] : '');
						if ($arSkuProp || !empty($skuAddProps))
						{
							$product_properties = CIBlockPriceTools::GetOfferProperties(
								$_REQUEST["item"],
								$_REQUEST["iblockID"],
								$arSkuProp,
								$skuAddProps
							);
						}
					}
				}
			}else
			{
				$strError = 'CATALOG_ELEMENT_NOT_FOUND';
				$successfulAdd = false;
			}
			if($successfulAdd)
			{
				$arRewriteFields = array();

				if ($_REQUEST["iblockID"] != 29 || true) { // true решили сделать чтоб кастомные распилы попадали в заказ со ссылкой на элементы в ИБ иначе они просто как текст поступают.
					if(!Add2BasketByProductID($_REQUEST["item"], $_REQUEST["quantity"], $arRewriteFields, $product_properties))
					{
						if ($ex = $APPLICATION->GetException())
							$strErrorExt = $ex->GetString();
						
						$strError = "ERROR_ADD2BASKET";
						$successfulAdd = false;
					} elseif ($_REQUEST["iblockID"] == 29) {
						$_SESSION["local"]["raspil_info"][$_REQUEST["item"]][] = []; 
						foreach ($_REQUEST as $key => $value) {
							if (!is_array($value) && !is_object($value)) {
								$_SESSION["local"]["raspil_info"][$_REQUEST["item"]][count($_SESSION["local"]["raspil_info"][$_REQUEST["item"]])-1][$key] = $value;
							}
						} 
					}
				} else {
					$arItem = CIBlockElement::GetList(
						[],
						[
							'IBLOCK_ID' => $_REQUEST["iblockID"],
							'ID' => $_REQUEST["item"],
						],
						false,
						false,
						["ID", "NAME", "CATALOG_GROUP_1"])->Fetch();
						
					
					$arFields = array(
						"NAME" => "Распил листа толщиной ".$_REQUEST["depth"]." мм на фрагменты ".$_REQUEST["langth"]."x".$_REQUEST["width"]." мм, количеством: ".$_REQUEST["detail_quantity"],
						"PRODUCT_ID" => $_REQUEST["item"],
						"QUANTITY" => $_REQUEST["quantity"],
						"NOTES" => $arItem["CATALOG_GROUP_NAME_1"],
						"PRODUCT_PRICE_ID" => $arItem["CATALOG_PRICE_ID_1"],
						"PRICE" => $arItem["CATALOG_PRICE_1"],
						"CURRENCY" => $arItem["CATALOG_CURRENCY_1"],
						"LID" => SITE_ID,
						"CAN_BUY" => "Y",
						"MODULE" => "my_module",
					);
					
					if (!CSaleBasket::Add($arFields)) {
						if ($ex = $APPLICATION->GetException())
							$strErrorExt = $ex->GetString();
						
						$strError = "ERROR_ADD2BASKET";
						$successfulAdd = false;
					}
					
/*
ниже представлены попытки сменить имя другими способами чтоб не городить костыли но не вышло.
*/

/*
$file = '/home/f/faneraosb/public_html/bitrix/php_interface/test.log';
// Open the file to get existing content
$current = file_get_contents($file);
// Append a new person to the file
$current = print_r($_REQUEST, true);
$current .= print_r($arItem, true);
// Write the contents back to the file
file_put_contents($file, $current);
*/

/*

$arFields = array(
    "PRODUCT_ID" => $_REQUEST["item"],
    "PRODUCT_PRICE_ID" => 0,
    "PRICE" => 138.54,
    "CURRENCY" => "RUB",
    "WEIGHT" => 530,
    "QUANTITY" => $_REQUEST["quantity"],
    "LID" => LANG,
    "DELAY" => "N",
    "CAN_BUY" => "Y",
    "NAME" => "Чемодан кожаный",
    "CALLBACK_FUNC" => "MyBasketCallback",
    "MODULE" => "my_module",
    "NOTES" => "test",
    "ORDER_CALLBACK_FUNC" => "MyBasketOrderCallback",
    "DETAIL_PAGE_URL" => "/".LANG."/detail.php?ID=51"
  );

  $arProps = array();

  $arProps[] = array(
    "NAME" => "Цвет",
    "CODE" => "color",
    "VALUE" => "черный"
  );

  $arProps[] = array(
    "NAME" => "Размер",
    "VALUE" => "1.5 x 2.5"
  );

  $arFields["PROPS"] = $arProps;

  CSaleBasket::Add($arFields);
*/

/*

$basket = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId() , \Bitrix\Main\Context::getCurrent()->getSite());

    $basketItems = $basket->getBasketItems();
    foreach ($basketItems as $basketItem) {
        if ($basketItem->getProductId() == $_REQUEST["item"]) {
            $item = $basket->getItemById($basketItem->getId());
            if ($item) {
               $item->setField('NAME' => " test");
            }
            $basket->update();
        }
    }

$file = '/home/f/faneraosb/public_html/bitrix/php_interface/test.log';
// Open the file to get existing content
$current = file_get_contents($file);
// Append a new person to the file
$current = $_REQUEST["item"]."/n\n";
// Write the contents back to the file
file_put_contents($file, $current);

$basketItems = $basket->getBasketItems();

if($basketItems) {
  foreach($basketItems as $basketItem) {
    if($basketItem->getField('PRODUCT_ID') == $_REQUEST["item"]) {
      $productByBasketItem = $basketItem;
      $bProductInBasket = true;
      break;
    }
  }
}

$basket2 = \Bitrix\Sale\Basket::loadItemsForFUser(\Bitrix\Sale\Fuser::getId() , \Bitrix\Main\Context::getCurrent()->getSite());

//$basketItem = $basket->getExistsItem('catalog', $_REQUEST["item"]);
$basketItem = $basket2->getItemById($basketItem->getId());
if ($basketItem)
{
    $basketItem->setField('NAME', "test");
$file = '/home/f/faneraosb/public_html/bitrix/php_interface/test.log';
// Open the file to get existing content
$current = file_get_contents($file);
// Append a new person to the file
$current .= "---fuck yea2---"."/n\n";
$current .= print_r($basketItem, true);
// Write the contents back to the file
file_put_contents($file, $current);
}

$basket2->save();
*/
				}
			}
		}
		if ($successfulAdd) {
			$orderNumber = 0;
			if (function_exists('faneraOrderNumberEnsureOnce')) {
				// Same reservation as raspil-tab calculate — never a second number.
				$orderNumber = (int)faneraOrderNumberEnsureOnce('basket');
			} elseif (function_exists('faneraOrderNumberEnsure')) {
				$orderNumber = (int)faneraOrderNumberEnsure();
				if (function_exists('faneraOrderNumberMarkBasketActive')) {
					faneraOrderNumberMarkBasketActive();
				}
			}
			$addResult = array(
				'STATUS' => 'OK',
				'MESSAGE' => 'CATALOG_SUCCESSFUL_ADD_TO_BASKET',
				'MESSAGE_EXT' => $strErrorExt,
				'ORDER_NUMBER' => $orderNumber > 0 ? (string)$orderNumber : '',
			);
		} else {
			$addResult = array('STATUS' => 'ERROR', 'MESSAGE' => $strError, 'MESSAGE_EXT' => $strErrorExt);
		}

		if(class_exists('\Bitrix\Main\Web\Json'))
		{
			if(method_exists('\Bitrix\Main\Web\Json', 'encode'))
				echo \Bitrix\Main\Web\Json::encode($addResult);
			else
				echo json_encode($addResult);
		}
		else
		{
			echo json_encode($addResult);
		}
		die();
	}
}
elseif(!empty($_REQUEST["subscribe_item"]))
{
	if($_REQUEST["subscribe_item"] == "Y")
	{
		if(class_exists('\Bitrix\Catalog\Product\SubscribeManager')){
			global $USER, $DB;
			$itemID = intval($_REQUEST['item']);

			$bSubscribeProducts = (isset($_SESSION['SUBSCRIBE_PRODUCT']['LIST_PRODUCT_ID']) && $_SESSION['SUBSCRIBE_PRODUCT']['LIST_PRODUCT_ID']);
			$userId = (($USER && is_object($USER) && $USER->isAuthorized()) ? $USER->getId() : false);
			if($itemID && ($bSubscribeProducts || $userId))
			{
				$subscribeManager = new \Bitrix\Catalog\Product\SubscribeManager;
				$arSubscribeList = CNext::getUserSubscribeList($userId);
				if(!$arSubscribeList[$itemID])
				{
					$contactTypes = $subscribeManager->contactTypes;
					$contactTypeId = key($contactTypes);
					$userContact = $userId ? ($userContact = ($contactTypeId == ($defaultContactTypeId = \Bitrix\Catalog\SubscribeTable::CONTACT_TYPE_EMAIL)) ? $USER->getEmail() : false) : false;

					if($userContact)
					{
						$subscribeData = array(
							'USER_CONTACT' => $userContact,
							'ITEM_ID' => $itemID,
							'SITE_ID' => SITE_ID,
							'CONTACT_TYPE' => $contactTypeId,
							'USER_ID' => $userId,
						);

						$subscribeId = $subscribeManager->addSubscribe($subscribeData);
					}
				}
				else
				{
					if($bSubscribeProducts && !$userId)
					{
						$filter = array(
							'=SITE_ID' => SITE_ID,
							'ITEM_ID' => $itemID,
							'USER_CONTACT' => $_SESSION['SUBSCRIBE_PRODUCT']['LIST_PRODUCT_ID'][$itemID],
							array(
								'LOGIC' => 'OR',
								array('=DATE_TO' => false),
								array('>DATE_TO' => date($DB->dateFormatToPHP(\CLang::getDateFormat('FULL')), time()))
							),
						);

						$resultObject = \Bitrix\Catalog\SubscribeTable::getList(
							array(
								'select' => array(
									'ID',
									'ITEM_ID',
								),
								'filter' => $filter,
							)
						);
						if($arItem = $resultObject->Fetch())
						{
							\Bitrix\Catalog\SubscribeTable::delete($arItem['ID']);
							unset($_SESSION['SUBSCRIBE_PRODUCT']['LIST_PRODUCT_ID'][$itemID]);
						}
					}
					else
					{
						$subscribeManager->deleteManySubscriptions($arSubscribeList[$itemID], $itemID);
					}
				}
			}
			die();
		}
		else{
			$dbBasketItems = CSaleBasket::GetList(
				array("NAME" => "ASC", "ID" => "ASC"),
				array("PRODUCT_ID" => $_REQUEST["item"], "FUSER_ID" => CSaleBasket::GetBasketUserID(), "LID" => SITE_ID, "ORDER_ID" => "NULL"),
				false, false, array("ID", "PRODUCT_ID", "SUBSCRIBE", "CAN_BUY")
			)->Fetch();
			if(!empty($dbBasketItems) && $dbBasketItems["SUBSCRIBE"] == "N")
			{
				$arFields = array("SUBSCRIBE" => "Y", "CAN_BUY" => "N", "DELAY" => "N");
				CSaleBasket::Update($dbBasketItems["ID"], $arFields);
			}
			elseif(!empty($dbBasketItems) && $dbBasketItems["SUBSCRIBE"] == "Y")
			{
				CSaleBasket::Delete($dbBasketItems["ID"]);
			}
			else
			{
				$arRewriteFields = array("SUBSCRIBE" => "Y", "CAN_BUY" => "N", "DELAY" => "N");
				Add2BasketByProductID(intVal($_REQUEST["item"]), 1, $arRewriteFields, array());
			}
		}
	}
}
elseif(!empty($_REQUEST["wish_item"]))
{
	if($_REQUEST["wish_item"] == "Y")
	{
		if($_REQUEST["quantity"])
			$_REQUEST["quantity"] = floatval($_REQUEST["quantity"]);

		$successfulAdd = true;
		$strErrorExt = '';
		$dbBasketItems = CSaleBasket::GetList(
			array("NAME" => "ASC", "ID" => "ASC"),
			array("PRODUCT_ID" => $_REQUEST["item"], "FUSER_ID" => CSaleBasket::GetBasketUserID(), "LID" => SITE_ID, "ORDER_ID" => "NULL", "CAN_BUY" => "Y", "SUBSCRIBE" => "N"),
			false, false, array("ID", "PRODUCT_ID", "DELAY")
		)->Fetch();
		if(!empty($dbBasketItems) && $dbBasketItems["DELAY"] == "N")
		{
			$arFields = array("DELAY" => "Y", "SUBSCRIBE" => "N");
			if($_REQUEST["quantity"]){
				$arFields['QUANTITY'] = $_REQUEST["quantity"];
			}
			CSaleBasket::Update($dbBasketItems["ID"], $arFields);
		}
		elseif(!empty($dbBasketItems) && $dbBasketItems["DELAY"] == "Y")
		{
			CSaleBasket::Delete($dbBasketItems["ID"]);
		}
		else
		{
			if($_REQUEST["offers"] == "Y" && $_REQUEST["iblockID"])
			{
				$product_properties = $arSkuProp = array();
				$arSkuProp = json_decode($_REQUEST["props"]);
				if($arSkuProp){
					$product_properties = CIBlockPriceTools::GetOfferProperties($_REQUEST["item"], $_REQUEST["iblockID"], $arSkuProp, $skuAddProps);
				}
				$id = Add2BasketByProductID($_REQUEST["item"], $_REQUEST["quantity"], array(), $product_properties);
			}
			else
			{
				$id = Add2BasketByProductID($_REQUEST["item"], $_REQUEST["quantity"]);
			}
			if(!$id)
			{
				if ($ex = $APPLICATION->GetException())
					$strErrorExt = $ex->GetString();
				$successfulAdd=false;
				$strError = "ERROR_ADD2BASKET";
			}

			$arFields = array("DELAY" => "Y", "SUBSCRIBE" => "N");
			CSaleBasket::Update($id, $arFields);
		}
		if($successfulAdd)
			$addResult = array('STATUS' => 'OK', 'MESSAGE' => 'CATALOG_SUCCESSFUL_ADD_TO_BASKET', 'MESSAGE_EXT' => $strErrorExt);
		else
			$addResult = array('STATUS' => 'ERROR', 'MESSAGE' => $strError, 'MESSAGE_EXT' => $strErrorExt);

		if(class_exists('\Bitrix\Main\Web\Json'))
		{
			if(method_exists('\Bitrix\Main\Web\Json', 'encode'))
				echo \Bitrix\Main\Web\Json::encode($addResult);
			else
				echo json_encode($addResult);
		}
		else
		{
			echo json_encode($addResult);
		}
		die();
	}
}
elseif(!empty($_REQUEST["compare_item"]))
{
	$iblock_id = $_REQUEST["iblock_id"];
	if(!empty($_SESSION["CATALOG_COMPARE_LIST"]) && !empty($_SESSION["CATALOG_COMPARE_LIST"][$iblock_id]) && array_key_exists($_REQUEST["item"], $_SESSION["CATALOG_COMPARE_LIST"][$iblock_id]["ITEMS"]))
	{
		unset($_SESSION["CATALOG_COMPARE_LIST"][$iblock_id]["ITEMS"][$_REQUEST["item"]]);
	}
	else
	{
		$_SESSION["CATALOG_COMPARE_LIST"][$iblock_id]["ITEMS"][$_REQUEST["item"]] = CIBlockElement::GetByID($_REQUEST["item"])->Fetch();
	}
}
elseif(!empty($_REQUEST["delete_item"]))
{
	$dbBasketItems = CSaleBasket::GetList(
		array("NAME" => "ASC", "ID" => "ASC"),
		array("PRODUCT_ID" => $_REQUEST["item"], "FUSER_ID" => CSaleBasket::GetBasketUserID(), "LID" => SITE_ID, "ORDER_ID" => "NULL"),
		false, false, array("ID", "DELAY")
	)->Fetch();
	if(!empty($dbBasketItems))
		CSaleBasket::Delete($dbBasketItems["ID"]);
}

if(\Bitrix\Main\Loader::includeModule('aspro.next'))
	CNext::clearBasketCounters();

require($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/include/epilog_after.php");?>
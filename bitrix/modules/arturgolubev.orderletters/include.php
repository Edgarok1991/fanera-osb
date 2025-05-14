<?
use \Bitrix\Main\Loader;
use \Bitrix\Main\Localization\Loc;

use \Arturgolubev\Orderletters\Unitools as UTools;
use \Arturgolubev\Orderletters\Hl;

IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/arturgolubev.orderletters/include.php");

include 'autoload.php';

Class CArturgolubevOrderletters 
{
	const MODULE_ID = 'arturgolubev.orderletters';
	
	static protected $arCurrencyFormat = [];
	
	static function getSiteOption($sid, $name){
		return COption::GetOptionString(self::MODULE_ID, $name.'_'.$sid);
	}
	
	static function onOrderSaved($event){
		if(!$event->getParameter("IS_NEW")){
			$order = $event->getParameter("ENTITY");
			$oldValues = $event->getParameter("VALUES");
			$sid = $order->getField('LID');
			
			$options = [
				'send_basket' => (self::getSiteOption($sid, 'send_change_basket') == 'Y'),
				'send_delivery' => (self::getSiteOption($sid, 'send_change_delivery') == 'Y'),
			];
			
			$sendChangeLetter = 0;
			
			if($options['send_delivery']){
				if(isset($oldValues['PRICE_DELIVERY']) && ($oldValues['PRICE_DELIVERY'] != $order->getField('PRICE_DELIVERY'))){
					$sendChangeLetter = 1;
				}
				if(isset($oldValues['DELIVERY_ID']) && ($oldValues['DELIVERY_ID'] != $order->getField('DELIVERY_ID'))){
					$sendChangeLetter = 1;
				}
			}
			
			if($options['send_basket']){
				if(isset($oldValues['PRICE']) && ($oldValues['PRICE'] != $order->getField('PRICE'))){
					$realOldPrice = ($oldValues['PRICE'] - (isset($oldValues['PRICE_DELIVERY']) ? $oldValues['PRICE_DELIVERY'] : $order->getField('PRICE_DELIVERY')));
					$realNewPrice = $order->getField('PRICE') - $order->getField('PRICE_DELIVERY');
					
					if($realOldPrice != $realNewPrice){
						$sendChangeLetter = 1;
						
						// AddMessage2Log($oldValues['PRICE_DELIVERY'], 'CHANGE PRICE_DELIVERY', 0);
						// AddMessage2Log($order->getField('PRICE_DELIVERY'), 'CHANGE PRICE_DELIVERY', 0)
					}
				}
			}
			
			if($sendChangeLetter){
				$propertyCollection = $order->getPropertyCollection();
				$propUserEmail = $propertyCollection->getUserEmail();
				
				if($propUserEmail){
					$toSend = [
						'ORDER_ID' => $order->getField('ACCOUNT_NUMBER'),
						'ORDER_REAL_ID' => $order->getId(),
						'ORDER_DATE' => $order->getField('DATE_INSERT')->toString(),
						'ORDER_USER' => $order->getField('USER_ID'),
						'EMAIL' => $propUserEmail->getValue(),
						'SALE_EMAIL' => COption::GetOptionString('sale', 'order_email'),
					];
					
					CEvent::Send("SALE_AGCHANGE_ORDER", $sid, $toSend);
				}
			}
		}
	}
	
	static function onBEventAdd(&$event, &$lid, &$arFields, &$message_id){
		IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/arturgolubev.orderletters/options.php");
		
		// if($event == 'SALE_NEW_ORDER') $is_order_letter = 1;
		// if($event == 'SALE_ORDER_CANCEL') $is_order_letter = 1;
		// if($event == 'SALE_ORDER_PAID') $is_order_letter = 1;
		// if(strstr($event, 'SALE_STATUS_CHANGED')) $is_order_letter = 1;
		
		$order_id = ($arFields["ORDER_REAL_ID"]) ? IntVal($arFields["ORDER_REAL_ID"]) : IntVal($arFields["ORDER_ID"]);
		if(!$order_id && $arFields["RS_ORDER_ID"]){
			$order_id = $arFields["RS_ORDER_ID"];
		}
		
		if($order_id && Loader::includeModule('sale') && Loader::includeModule('catalog'))
		{
			$orderLoad = \Bitrix\Sale\Order::load($order_id);
			if($orderLoad){
				$table_style = 'style="border-collapse: collapse; '.COption::GetOptionString(self::MODULE_ID, "table_style_".$lid).'"';
				$td_base_style = 'padding: 4px 8px; '.COption::GetOptionString(self::MODULE_ID, "cell_style_".$lid).'';
				$img_style = COption::GetOptionString(self::MODULE_ID, "image_style_".$lid).'';
				
				$fld = $orderLoad->getFieldValues();
				$shipmentCollection = $orderLoad->getShipmentCollection();
				
				$rsSites = \CSite::GetList($by="sort", $order="asc", ["ID" => $fld["LID"]]);
				while($arRes = $rsSites->Fetch())
				{
					$arFields["SITE_SERVER_NAME"] = $arRes["SERVER_NAME"];
				}

				$siteHref = (UTools::getSetting("https_mode_".$lid) == 'Y') ? 'https://' : 'http://';
				$siteHref .= $arFields["SITE_SERVER_NAME"];
				
				$showBasketProp = (COption::GetOptionString(self::MODULE_ID, "show_basketprop_".$lid) == 'Y');
				$arPropsUserlist = COption::GetOptionString(self::MODULE_ID, "prop_userlist_".$lid);
				if($arPropsUserlist){
					$arPropsUserlist = explode(',', $arPropsUserlist);
				}
				
				$arFields["OL_PROPS_USERLIST"] = '';
				
				// echo '<pre>'; print_r($arPropsUserlist); echo '</pre>';
				
				/* stores */
				$arFields["OL_STORE_INFO"] = '';
				$arFields["OL_STORE_TITLE"] = '';
				$arFields["OL_STORE_PHONE"] = '';
				$arFields["OL_STORE_EMAIL"] = '';
				$arFields["OL_STORE_SCHEDULE"] = '';
				$arFields["OL_STORE_ADDRESS"] = '';
				$arFields["OL_STORE_DESCRIPTION"] = '';
				
				$arFields["OL_DELIVERY_EXTRA_SERVICES"] = '';
				
				
				foreach($shipmentCollection as $shipment){
					if(!$shipment->isSystem()){
						
						if(class_exists('\Bitrix\Sale\Delivery\ExtraServices\Manager')){
							$extraServiceManager = new \Bitrix\Sale\Delivery\ExtraServices\Manager($shipment->getDeliveryId());
							$extraServiceManager->setValues($shipment->getExtraServices());
							$extraService = $extraServiceManager->getItems();
							
							foreach($extraService as $service){
								$params = $service->getParams();
								$value = $service->getValue();
								
								if($params['TYPE'] == 'ENUM'){
									$value = $params['PRICES'][$value]['TITLE'];
								}elseif($params['TYPE'] == 'Y/N'){
									$value = Loc::getMessage('ARTURGOLUBEV_ORDERLETTERS_YES');
								}
								
								$arFields["OL_DELIVERY_EXTRA_SERVICES"] .= ($arFields["OL_DELIVERY_EXTRA_SERVICES"]) ? '<br>' : '';
								$arFields["OL_DELIVERY_EXTRA_SERVICES"] .= $service->getName().': '.$value.' ('.self::priceFormat($service->getCost(), $service->getOperatingCurrency()).')';
							}
						}
						
						if($shipment->getStoreId() > 0)
							$arFields["STORE_ID"] = $shipment->getStoreId();
					}
				}
				
				if($arFields["STORE_ID"]){
					$dbResult = CCatalogStore::GetList(
					   ['ID' => 'ASC'],
					   ['ID' => $arFields["STORE_ID"]],
					   false,
					   false,
					   ["*"]
					);
					while($arStoreFields = $dbResult->Fetch()){
						if($arStoreFields["TITLE"]){
							$arFields["OL_STORE_INFO"] .= '<b>'.$arStoreFields["TITLE"].'</b><br>';
							$arFields["OL_STORE_TITLE"] = $arStoreFields["TITLE"];
						}
						if($arStoreFields["PHONE"]){
							$arFields["OL_STORE_INFO"] .= Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STORE_PHONE").$arStoreFields["PHONE"].'<br>';
							$arFields["OL_STORE_PHONE"] = $arStoreFields["PHONE"];
						}
						if($arStoreFields["EMAIL"]){
							$arFields["OL_STORE_INFO"] .= Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STORE_EMAIL").$arStoreFields["EMAIL"].'<br>';
							$arFields["OL_STORE_EMAIL"] = $arStoreFields["EMAIL"];
						}
						if($arStoreFields["SCHEDULE"]){
							$arFields["OL_STORE_INFO"] .= Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STORE_SCHEDULE").$arStoreFields["SCHEDULE"].'<br>';
							$arFields["OL_STORE_SCHEDULE"] = $arStoreFields["SCHEDULE"];
						}
						if($arStoreFields["ADDRESS"]){
							$arFields["OL_STORE_INFO"] .= Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STORE_ADDRESS").$arStoreFields["ADDRESS"].'<br>';
							$arFields["OL_STORE_ADDRESS"] = $arStoreFields["ADDRESS"];
						}
						if($arStoreFields["DESCRIPTION"]){
							$arFields["OL_STORE_INFO"] .= $arStoreFields["DESCRIPTION"].'<br>';
							$arFields["OL_STORE_DESCRIPTION"] = $arStoreFields["DESCRIPTION"];
						}
						
						// echo '<pre>'; print_r($arStoreFields); echo '</pre>';
					}
				}
				
				/* prepare basket */
				$arFields["OL_WEIGHT_G"] = $arFields["OL_WEIGHT_K"] = $arFields["OL_VALUE_S"] = $arFields["OL_VALUE_M"] = 0;
				$basket = $orderLoad->getBasket();
				$bsk = [];
				$num = 0;
				foreach ($basket as $basketItem) {
					$num++;
					$tmp = $basketItem->getFieldValues();
					$tmp['NUM'] = $num;
					$tmp['IMAGE'] = '';
					
					$arFields["OL_WEIGHT_G"] += $tmp['WEIGHT'] * $tmp["QUANTITY"];
					if($tmp['DIMENSIONS']){
						if(!is_array($tmp['DIMENSIONS'])){
							$dimensions = unserialize($tmp['DIMENSIONS'], ['allowed_classes' => false]);
						}
						if(is_array($dimensions)){
							$arFields["OL_VALUE_S"] += ($dimensions["WIDTH"] * $dimensions["HEIGHT"] * $dimensions["LENGTH"]) * $tmp["QUANTITY"];
						}
					}
					
					$tmp["QUANTITY"] = $tmp["QUANTITY"]*1;
					$tmp["PRICE"] = $tmp["PRICE"]*1;
					$tmp["PRICE_FORMATED"] = '<span style="white-space: nowrap; display: inline-block;">'.self::priceFormat($tmp["PRICE"], $tmp["CURRENCY"], true).'</span>';
					$tmp["SUM"] = $tmp["PRICE"]*$tmp["QUANTITY"];
					$tmp["SUM_FORMATED"] = '<span style="white-space: nowrap; display: inline-block;">'.self::priceFormat($tmp["SUM"], $tmp["CURRENCY"], true).'</span>';
					
					if($tmp["BASE_PRICE"] != $tmp["PRICE"]){
						$tmp["OLD_PRICE"] = $tmp["BASE_PRICE"]*1;
						$tmp["OLD_PRICE_FORMATED"] = self::priceFormat($tmp["OLD_PRICE"], $tmp["CURRENCY"], true);
						
						$tmp["OLD_SUM"] = $tmp["BASE_PRICE"]*$tmp["QUANTITY"];
						$tmp["OLD_SUM_FORMATED"] = self::priceFormat($tmp["OLD_SUM"], $tmp["CURRENCY"], true);
						
						$tmp["PRICE_FORMATED"] = '<s style="white-space: nowrap; display: inline-block;">'.$tmp["OLD_PRICE_FORMATED"].'</s><br/>'.$tmp["PRICE_FORMATED"];
						$tmp["SUM_FORMATED"] = '<s style="white-space: nowrap; display: inline-block;">'.$tmp["OLD_SUM_FORMATED"].'</s><br/>'.$tmp["SUM_FORMATED"];
					}
					
					$res = CIBlockElement::GetByID($tmp["PRODUCT_ID"]);
					if($ar_res = $res->GetNext())
					{
						$tmp["IBLOCK_ID"] = $ar_res["IBLOCK_ID"];
						
						if($ar_res["PREVIEW_PICTURE"] > 0)
							$tmp["IMAGE"] = CFile::GetPath($ar_res["PREVIEW_PICTURE"]);
						elseif($ar_res["DETAIL_PICTURE"] > 0)
							$tmp["IMAGE"] = CFile::GetPath($ar_res["DETAIL_PICTURE"]);
					}
					
					$mxResult = CCatalogSku::GetProductInfo($tmp["PRODUCT_ID"]);
					if($mxResult){
						$tmp['MAIN_IBLOCK_ID'] = $mxResult["IBLOCK_ID"];
						$tmp['MAIN_PRODUCT_ID'] = $mxResult["ID"];
					}
					
					if(!$tmp["IMAGE"] && $tmp['MAIN_PRODUCT_ID']){
						$res = CIBlockElement::GetByID($tmp['MAIN_PRODUCT_ID']);
						if($ar_res = $res->GetNext()){
							if($ar_res["PREVIEW_PICTURE"] > 0)
								$tmp["IMAGE"] = CFile::GetPath($ar_res["PREVIEW_PICTURE"]);
							elseif($ar_res["DETAIL_PICTURE"] > 0)
								$tmp["IMAGE"] = CFile::GetPath($ar_res["DETAIL_PICTURE"]);
						}
					}
					if($tmp["IMAGE"]){
						$tmp["IMAGE"] = $siteHref . $tmp["IMAGE"];
					}
					
					$tmp["BASKET_PROPERTIES"] = '';
					if($showBasketProp){
						$tmp["BASKET_PROPERTIES"] .= '<br>';
						$dbBasketProp = CSaleBasket::GetPropsList(["SORT" => "ASC", "NAME" => "ASC"],
							["BASKET_ID" => $tmp["ID"]]
						);
						while ($resBasketProp = $dbBasketProp->Fetch())
						{
							if($resBasketProp["CODE"] == "CATALOG.XML_ID" || $resBasketProp["CODE"] == "PRODUCT.XML_ID") continue;
							$tmp["BASKET_PROPERTIES"] .= $resBasketProp["NAME"].': '.$resBasketProp["VALUE"].'<br>';
						}
					}

					$bsk[] = $tmp;
				}
				
				$arFields["OL_WEIGHT_K"] = $arFields["OL_WEIGHT_G"] / 1000;
				if($arFields["OL_VALUE_S"]){
					$arFields["OL_VALUE_S"] = $arFields["OL_VALUE_S"] / 1000;
					$arFields["OL_VALUE_M"] = $arFields["OL_VALUE_S"] / 1000000;
				}
				
				/* delivery */
				$arFields["OL_PRICE_DELIVERY"] = $fld["PRICE_DELIVERY"];
				$arFields["OL_PRICE_DELIVERY_FORMATED"] = self::priceFormat($fld["PRICE_DELIVERY"], $fld["CURRENCY"], true);
				
				if(UTools::getSetting("delivery_basket_".$lid) == 'Y'){
					if($arFields["OL_PRICE_DELIVERY"] > 0 || $arFields["OL_DELIVERY_EXTRA_SERVICES"]){
						$num++;
						$bsk[] = [
							"NUM" => $num,
							"BASKET_PROPERTIES" => (($arFields["OL_DELIVERY_EXTRA_SERVICES"]) ? '<br>'.$arFields["OL_DELIVERY_EXTRA_SERVICES"] : ''),
							"IMAGE" => "",
							"NAME" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_DELIVERY_IN_BASKET_NAME"),
							"QUANTITY" => 1,
							"PRICE" => $arFields["OL_PRICE_DELIVERY"],
							"PRICE_FORMATED" => $arFields["OL_PRICE_DELIVERY_FORMATED"],
							"SUM" => $arFields["OL_PRICE_DELIVERY"],
							"SUM_FORMATED" => $arFields["OL_PRICE_DELIVERY_FORMATED"],
						];
					}
				}
				
				/* change dates */
				$arFields["OL_DATE_CANCELED"] = (is_object($fld["DATE_CANCELED"])) ? $fld["DATE_CANCELED"]->toString() : $fld["DATE_CANCELED"];
				$arFields["OL_DATE_INSERT"] = (is_object($fld["DATE_INSERT"])) ? $fld["DATE_INSERT"]->toString() : $fld["DATE_INSERT"];
				$arFields["OL_DATE_UPDATE"] = (is_object($fld["DATE_UPDATE"])) ? $fld["DATE_UPDATE"]->toString() : $fld["DATE_UPDATE"];
				$arFields["OL_DATE_STATUS"] = (is_object($fld["DATE_STATUS"])) ? $fld["DATE_STATUS"]->toString() : $fld["DATE_STATUS"];
				$arFields["OL_DATE_PAYED"] = (is_object($fld["DATE_PAYED"])) ? $fld["DATE_PAYED"]->toString() : $fld["DATE_PAYED"];
				
				/* system ids */
				$arFields["OL_ID"] = $fld["ID"];
				$arFields["OL_ACCOUNT_NUMBER"] = $fld["ACCOUNT_NUMBER"];
				$arFields["OL_TRACKING_NUMBER"] = $fld["TRACKING_NUMBER"];
				$arFields["OL_USER_ID"] = $fld["USER_ID"];
				
				/* sub & prices */
				$arFields["OL_PRICE"] = $fld["PRICE"];
				$arFields["OL_PRICE_FORMATED"] = self::priceFormat($fld["PRICE"], $fld["CURRENCY"], true);
				
				$arFields["OL_PRODUCTS_PRICE"] = $fld["PRICE"]-$fld["PRICE_DELIVERY"];
				$arFields["OL_PRODUCTS_PRICE_FORMATED"] = self::priceFormat($arFields["OL_PRODUCTS_PRICE"], $fld["CURRENCY"], true);
				
				$arFields["OL_DISCOUNT_VALUE"] = $fld["DISCOUNT_VALUE"];
				$arFields["OL_DISCOUNT_VALUE_FORMATED"] = self::priceFormat($fld["DISCOUNT_VALUE"], $fld["CURRENCY"], true);
				
				$arFields["OL_TAX_VALUE"] = $fld["TAX_VALUE"];
				$arFields["OL_TAX_VALUE_FORMATED"] = self::priceFormat($fld["TAX_VALUE"], $fld["CURRENCY"], true);
				
				$arFields["OL_SUM_PAID"] = $fld["SUM_PAID"];
				$arFields["OL_SUM_PAID_FORMATED"] = self::priceFormat($fld["SUM_PAID"], $fld["CURRENCY"], true);
				
				/* descriptions */
				$arFields["OL_USER_DESCRIPTION"] = $fld["USER_DESCRIPTION"];
				$arFields["OL_COMMENTS"] = $fld["COMMENTS"];
				
				/* cancel */
				$arFields["OL_CANCELED"] = $fld["CANCELED"];
				$arFields["OL_CANCELED_TEXT"] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FIELD_CANCEL_".$fld["CANCELED"]);
				$arFields["OL_REASON_CANCELED"] = $fld["REASON_CANCELED"];
				
				/* persone */
				$arFields["OL_PERSON_TYPE_ID"] = $fld["PERSON_TYPE_ID"];
				if($arFields["OL_PERSON_TYPE_ID"]){
					$tmp = CSalePersonType::GetByID($arFields["OL_PERSON_TYPE_ID"]);
					$arFields["OL_PERSON_TYPE_NAME"] = $tmp["NAME"];
				}else{
					$arFields["OL_PERSON_TYPE_NAME"] = '';
				}
				
				/* status */
				$arFields["OL_STATUS_ID"] = $fld["STATUS_ID"];
				if($fld["STATUS_ID"]){
					$tmp = CSaleStatus::GetByID($fld["STATUS_ID"]);
					$arFields["OL_STATUS_NAME"] = $tmp["NAME"];
					$arFields["OL_STATUS_DESCR"] = $tmp["DESCRIPTION"];
				}else{
					$arFields["OL_STATUS_NAME"] = '';
					$arFields["OL_STATUS_DESCR"] = '';
				}
				
				/* delivery */
				$arFields["OL_DELIVERY_ID"] = $fld["DELIVERY_ID"];
				$arFields["OL_ALLOW_DELIVERY"] = $fld["ALLOW_DELIVERY"];
				$arFields["OL_ALLOW_DELIVERY_TEXT"] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FIELD_ALLOW_DELIVERY_".$fld["ALLOW_DELIVERY"]);
				
				if($fld["DELIVERY_ID"]){
					$tmp = CSaleDelivery::GetByID($fld["DELIVERY_ID"]);
					if(!$tmp){
						$tmp = \Bitrix\Sale\Delivery\Services\Manager::getById($fld["DELIVERY_ID"]);
						if($tmp["PARENT_ID"]){
							$tmpParent = \Bitrix\Sale\Delivery\Services\Manager::getById($tmp["PARENT_ID"]);
							$name = $tmpParent["NAME"].' ('.$tmp["NAME"].')';
						}else{
							$name = $tmp["NAME"];
						}
						
					}else{
						$name = $tmp["NAME"];
					}
					
					$arFields["OL_DELIVERY_NAME"] = $name;
				}else{
					$arFields["OL_DELIVERY_NAME"] = '';
				}
				
				/* paysysem */
				$arFields["OL_PAYED"] = $fld["PAYED"];
				$arFields["OL_PAY_SYSTEM_ID"] = $fld["PAY_SYSTEM_ID"];
				$arFields["OL_PAYED_TEXT"] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FIELD_PAYED_".$fld["PAYED"]);
				if($fld["PAY_SYSTEM_ID"]){
					$tmp = CSalePaySystem::GetByID($fld["PAY_SYSTEM_ID"]);
					$arFields["OL_PAY_SYSTEM_NAME"] = $tmp["NAME"];
				}else{
					$arFields["OL_PAY_SYSTEM_NAME"] = '';
				}			
				
				/* props */
				$arFields["OL_PROPS_USER"] = '';
				$arFields["OL_PROPS_FULL"] = '';
				
				$arPropsMap = [];
				$db_props = CSaleOrderProps::GetList(
					["PERSON_TYPE_ID" => "ASC", "SORT" => "ASC"], [], false, false, []
				);

				while($props = $db_props->Fetch())
				{
					if(!$props["CODE"]) continue;
					$arPropsMap[$props["ID"]] = $props;
					$arFields['OL_PROP_'.$props["CODE"]] = '';
					$arFields['OL_PROP_'.$props["CODE"].'_FORMAT'] = '';
				}
				
				$db_vals = CSaleOrderPropsValue::GetList(
					["SORT" => "ASC"],
					["ORDER_ID" => $fld["ID"]]
				);
				while ($arVals = $db_vals->Fetch())
				{
					if(!trim($arVals["VALUE"])) continue;
					
					if($arPropsMap[$arVals["ORDER_PROPS_ID"]]["TYPE"] == 'LOCATION'){
						$arSlokVal = CSaleLocation::GetByID($arVals["VALUE"], "ru");
						if($arSlokVal)
						{
							$arVals["VALUE"] = $arSlokVal['CITY_NAME'];
						}
					}
					
					$arFields['OL_PROP_'.$arVals["CODE"]] = htmlspecialcharsbx($arVals["VALUE"]);
					$arFields['OL_PROP_'.$arVals["CODE"].'_FORMAT'] = $arVals["NAME"].': '.htmlspecialcharsbx($arVals["VALUE"]);
					
					if(is_array($arPropsUserlist) && in_array($arVals["CODE"], $arPropsUserlist)){
						$arFields["OL_PROPS_USERLIST"] .= $arFields['OL_PROP_'.$arVals["CODE"].'_FORMAT'].'<br>';
					}
					
					$arFields["OL_PROPS_FULL"] .= $arFields['OL_PROP_'.$arVals["CODE"].'_FORMAT'].'<br>';
					
					if($arPropsMap[$arVals["ORDER_PROPS_ID"]]["UTIL"] != 'Y')
						$arFields["OL_PROPS_USER"] .= $arFields['OL_PROP_'.$arVals["CODE"].'_FORMAT'].'<br>';
				}
				
				/* basket table */
				$dopEventInfo = [];
				foreach(GetModuleEvents(self::MODULE_ID, "modifyOrderLettersBasket", true) as $arEvent)
					ExecuteModuleEventEx($arEvent, [$event, &$bsk, $dopEventInfo]);
				
				// add html to fields
				foreach($bsk as &$bsItem){
					if($bsItem["IMAGE"]){
						$bsItem["IMAGE"] = '<span style="display: inline-block; vertical-align: middle; width: 50px; max-height: 50px; margin-right: 10px;"><img src="'.$bsItem["IMAGE"].'" style="max-width: 50px; max-height: 50px; display: block; margin: 0 auto; '.$img_style.'"></span>';
					}
					
					if($bsItem["DETAIL_PAGE_URL"]){
						$bsItem["NAME"] = '<a target="_blank" href="'.$siteHref.$bsItem["DETAIL_PAGE_URL"].'" style="display: inline-block; vertical-align: middle;">'.$bsItem["NAME"].'</a>'.$bsItem["BASKET_PROPERTIES"];
						$bsItem["IMAGE"] = '<a target="_blank" href="'.$siteHref.$bsItem["DETAIL_PAGE_URL"].'" style="display: inline-block; vertical-align: middle;">'.$bsItem["IMAGE"].'</a>';
					}else{
						$bsItem["NAME"] = '<span style="display: inline-block; vertical-align: middle;">'.$bsItem["NAME"].$bsItem["BASKET_PROPERTIES"].'</span>';
					}

					$bsItem["IMAGE_NAME"] = '<table cellspacing="0" cellpadding="0" border="0"><tr>';
						if($bsItem["IMAGE"]){
							$bsItem["IMAGE_NAME"] .= '<td valign="middle">'.$bsItem["IMAGE"] .'</td>';
						}
						$bsItem["IMAGE_NAME"] .= '<td valign="middle">'. $bsItem["NAME"].'</td>';
					$bsItem["IMAGE_NAME"] .= '</tr></table>';
				}
				unset($bsItem);
				
				$arCreateTables = [];
				$arCreateTables[] = [
					'name_body' => 'OL_BASKET_TABLE_BASE',
					'name_full' => 'OL_BASKET_TABLE',
					'options_prefix' => '',
				];
				
				if(UTools::getSetting("use_basket_dop_table_".$lid) == 'Y'){
					$arCreateTables[] = [
						'name_body' => 'OL_BASKET_DOP_TABLE_BASE',
						'name_full' => 'OL_BASKET_DOP_TABLE',
						'options_prefix' => 'doptable_',
					];
				}
				
				foreach($arCreateTables as $tableInfo){
					$arFields[$tableInfo['name_body']] = '';
					
					$tableInfo['collumns'] = (IntVal(UTools::getSetting($tableInfo['options_prefix']."basket_column_count_".$lid, 7))+1);
					
					$columnsInfo = [];
					for($i = 1; $i<$tableInfo['collumns']; $i++){
						$style = '';
						$align = UTools::getSetting($tableInfo['options_prefix']."bscol_align_".$i."_".$lid);
						if($align){
							$style .= 'text-align: '.$align.';';
						}
						$style .= UTools::getSetting($tableInfo['options_prefix']."bscol_style_".$i."_".$lid);
						
						$columnsInfo[$i] = [
							'value' => UTools::getSetting($tableInfo['options_prefix']."bscol_field_".$i."_".$lid),
							'name' => UTools::getSetting($tableInfo['options_prefix']."bscol_name_".$i."_".$lid),
							'sort' => UTools::getSetting($tableInfo['options_prefix']."bscol_sort_".$i."_".$lid),
							'style' => $style,
						];
					}

					foreach($bsk as $bsItem){
						$arColumn = [];
						for($i = 1; $i<$tableInfo['collumns']; $i++){
							if(!$columnsInfo[$i]['value']) continue;
							
							$show = $bsItem[$columnsInfo[$i]['value']];
							
							if($columnsInfo[$i]['value'] == 'PROPERTY'){
								$prop_code = UTools::getSetting($tableInfo['options_prefix']."bscol_dop_".$i."_".$lid);
								
								if($prop_code){
									$codeExplode = explode(',', $prop_code);
									foreach($codeExplode as $k=>$v){
										$codeExplode[$k] = trim($v);
									}
									
									foreach($codeExplode as $prop_code){
										$valuefind = [];
										
										$db_props = CIBlockElement::GetProperty($bsItem["IBLOCK_ID"], $bsItem["PRODUCT_ID"], ["sort" => "asc"], ["CODE"=>$prop_code]);
										while($ar_props = $db_props->Fetch()){
											if($ar_props["VALUE"]){
												if($ar_props["USER_TYPE"] == 'directory'){
													$hlValue = Hl::getPropValueField($ar_props, $ar_props["VALUE"]);
													if($hlValue){
														$valuefind[] = $hlValue;
													}
												}elseif($ar_props["USER_TYPE"] == 'HTML'){
													if($ar_props["VALUE"]["TEXT"]){
														$valuefind[] = $ar_props["VALUE"]["TEXT"];
													}
												}elseif($ar_props["PROPERTY_TYPE"] == 'L' && $ar_props["VALUE_ENUM"]){
													$valuefind[] = $ar_props["VALUE_ENUM"];
												}elseif($ar_props["PROPERTY_TYPE"] == 'E'){
													$valuefind[] = self::getLinkedElementName($ar_props["VALUE"]);
												}else{
													$valuefind[] = $ar_props["VALUE"];
												}
											}
										}
										
										if(count($valuefind) == 0){
											// get property from parent elements
											$db_props = CIBlockElement::GetProperty($bsItem["MAIN_IBLOCK_ID"], $bsItem["MAIN_PRODUCT_ID"], ["sort" => "asc"], ["CODE"=>$prop_code]);
											while($ar_props = $db_props->Fetch()){
												if($ar_props["VALUE"]){
													if($ar_props["USER_TYPE"] == 'directory'){
														$hlValue = Hl::getPropValueField($ar_props, $ar_props["VALUE"]);
														if($hlValue){
															$valuefind[] = $hlValue;
														}
													}elseif($ar_props["USER_TYPE"] == 'HTML'){
														if($ar_props["VALUE"]["TEXT"]){
															$valuefind[] = $ar_props["VALUE"]["TEXT"];
														}
													}elseif($ar_props["PROPERTY_TYPE"] == 'L' && $ar_props["VALUE_ENUM"]){
														$valuefind[] = $ar_props["VALUE_ENUM"];
													}elseif($ar_props["PROPERTY_TYPE"] == 'E'){
														$valuefind[] = self::getLinkedElementName($ar_props["VALUE"]);
													}else{
														$valuefind[] = $ar_props["VALUE"];
													}
												}
											}
										}
										
										if(count($valuefind) > 0){
											$show = implode(', ', $valuefind);
											break;
										}
									}
								}
							}
							
							$arColumn[] = [
								'SORT' => $columnsInfo[$i]['sort'],
								'value' => '<td style="'.$td_base_style.$columnsInfo[$i]['style'].'">'.$show.'</td>',
							];
						}
						
						if(count($arColumn)){
							usort($arColumn, ["\Arturgolubev\Orderletters\Unitools", "sort_by_sort_asc"]);
						}	
						
						$arFields[$tableInfo['name_body']] .= '<tr>';
							foreach($arColumn as $column){
								$arFields[$tableInfo['name_body']] .= $column['value'];
							}
						$arFields[$tableInfo['name_body']] .= '</tr>';
					}
					
					
					if($arFields[$tableInfo['name_body']]){
						$showLine = 0;
						
						$arColumn = [];
						for($i = 1; $i<$tableInfo['collumns']; $i++){
							if(!$columnsInfo[$i]['value']) continue;
							
							if($columnsInfo[$i]['name']){
								$showLine = 1;
							}
							
							$arColumn[] = [
								'SORT' => $columnsInfo[$i]['sort'],
								'value' => '<td style="'.$td_base_style.$columnsInfo[$i]['style'].'">'.($columnsInfo[$i]['name'] ? $columnsInfo[$i]['name'] : '<br>').'</td>',
							];
						}
						
						if(count($arColumn)){
							usort($arColumn, ["\Arturgolubev\Orderletters\Unitools", "sort_by_sort_asc"]);
						}
											
						$tmp = '<tr>';
							foreach($arColumn as $column){
								$tmp .= $column['value'];
							}
						$tmp .= '</tr>';
						
						if(!$showLine)
							$tmp = '';
						
						$arFields[$tableInfo['name_full']] = '<table cellpadding="0" cellspacing="0" border="1" '.$table_style.'>'.$tmp.$arFields[$tableInfo['name_body']].'</table>';
					}
				}
			
				foreach(GetModuleEvents(self::MODULE_ID, "modifyOrderLettersFields", true) as $arEvent)
					ExecuteModuleEventEx($arEvent, [$event, &$arFields]);
			}
		}
		
		// echo '<pre>',print_r($arFields, 1),'</pre>';

		// echo '<pre>'; print_r($event); echo '</pre>';
		// echo '<pre>'; print_r($lid); echo '</pre>';
		// echo '<pre>'; print_r($bsk); echo '</pre>';
		// echo '<pre>'; print_r($fld); echo '</pre>';
			
		// die();
	}
	
	
	static function priceFormat($price, $currency){
		if (defined('ADMIN_SECTION') && ADMIN_SECTION === true){
			foreach (GetModuleEvents('currency', 'CurrencyFormat', true) as $arEvent){
				$result = ExecuteModuleEventEx($arEvent, [$price, $currency]);
				if ($result != '')
					return $result;
			}

			$currency = \Bitrix\Currency\CurrencyManager::checkCurrencyID($currency);
			
			if (!isset($price) || $price === '' || $currency === false)
				return '';
			
			$price = (float)$price;
			$arCurFormat = (isset(self::$arCurrencyFormat[$currency]) ? self::$arCurrencyFormat[$currency] : \CCurrencyLang::GetFormatDescription($currency));
			if($arCurFormat['HIDE_ZERO'] == 'Y'){
				if (round($price, $arCurFormat["DECIMALS"]) == round($price, 0))
					$arCurFormat['DECIMALS'] = 0;
			}
			$price = number_format($price, $arCurFormat['DECIMALS'], $arCurFormat['DEC_POINT'], $arCurFormat['THOUSANDS_SEP']);			

			return preg_replace('/(^|[^&])#/', '${1}'.$price, $arCurFormat['FORMAT_STRING']);
		}
		
		return \CCurrencyLang::CurrencyFormat($price, $currency, true);
	}
	
	static function getLinkedElementName($elementID){
		if(!$elementID || !Loader::includeModule("iblock")) return '';
		
		$res = CIBlockElement::GetList([], ["ID" => $elementID], false, ["nPageSize"=>1], ["ID", "NAME"]);
		if($arFields = $res->Fetch()){
			return $arFields['NAME'];
		}
	}
}
?>
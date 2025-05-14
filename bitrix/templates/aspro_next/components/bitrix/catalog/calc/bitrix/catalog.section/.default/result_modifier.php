<?php
use Bitrix\Main\Type\Collection;
use Bitrix\Currency\CurrencyTable;

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED!==true) die();
/** @var CBitrixComponentTemplate $this */
/** @var array $arParams */
/** @var array $arResult */

// \\\\\\\\\\\\\\\\\
$arResult['SEC1LVL'] = explode("/", $arResult['SECTION_PAGE_URL'])[1];
if ($arParams['_NO_CATALOG'] == 'Y') {

	$secIDs = [];
	$_PRODUCT_TYPE_s = [];
	$_MEASURE_LIST_s = [];
	foreach ($arResult['ITEMS'] as $arItem) {
		$secIDs[$arItem['IBLOCK_SECTION_ID']] = $arItem['IBLOCK_SECTION_ID'];
	}
	$resSec = CIBlockSection::GetList(
		['SORT' => 'ASC'], ['IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ID' => $secIDs],
		false, ['ID', 'UF_PRODUCT_TYPE']
	);
	while ($arFields = $resSec->Fetch()) {
		$_PRODUCT_TYPE_s[$arFields['ID']] = ['ID' => NULL, 'CODE' => '', 'VALUE' => ''];
		if ($arFields['UF_PRODUCT_TYPE'] > 0) {
			$_PRODUCT_TYPE_s[ $arFields['ID'] ]['ID'] = $arFields['UF_PRODUCT_TYPE'];
			$resEnum = CUserFieldEnum::GetList([], ['ID' => $_PRODUCT_TYPE_s[ $arFields['ID'] ]['ID']]);
			if ($ar = $resEnum->Fetch()) {
				$_PRODUCT_TYPE_s[ $arFields['ID'] ]['CODE'] = $ar['XML_ID'];
				$_PRODUCT_TYPE_s[ $arFields['ID'] ]['VALUE'] = $ar['VALUE'];
			}
		}
		$_MEASURE_LIST_s[ $arFields['ID'] ] = CPricePerUnit::getMeasureList($_PRODUCT_TYPE_s[ $arFields['ID'] ]['CODE']);
		if (count($_MEASURE_LIST_s[ $arFields['ID'] ]) > 0) {
			$_SECTION_MEASURE_s[ $arFields['ID'] ] = CPricePerUnit::getSectionMeasure($_PRODUCT_TYPE_s[ $arFields['ID'] ]['CODE']);
		}
	}
	foreach ($arResult['ITEMS'] as $key => $arItem) {
		$arResult['ITEMS'][$key]['_PRODUCT_TYPE'] = $_PRODUCT_TYPE_s[ $arItem['IBLOCK_SECTION_ID'] ];
		$arResult['ITEMS'][$key]['_MEASURE_LIST'] = $_MEASURE_LIST_s[ $arItem['IBLOCK_SECTION_ID'] ];
		$arResult['ITEMS'][$key]['_SECTION_MEASURE'] = $_SECTION_MEASURE_s[ $arItem['IBLOCK_SECTION_ID'] ];
	}
} else {
	// тип товара
	$arResult['_PRODUCT_TYPE'] = ['ID' => NULL, 'CODE' => '', 'VALUE' => ''];
	if ($arResult['UF_PRODUCT_TYPE'] > 0) {
		$arResult['_PRODUCT_TYPE']['ID'] = $arResult['UF_PRODUCT_TYPE'];
		$res = CUserFieldEnum::GetList([], ['ID' => $arResult['_PRODUCT_TYPE']['ID']]);
		if ($ar = $res->Fetch()) {
			$arResult['_PRODUCT_TYPE']['CODE'] = $ar['XML_ID'];
			$arResult['_PRODUCT_TYPE']['VALUE'] = $ar['VALUE'];
		}
	}
	$arResult['_MEASURE_LIST'] = CPricePerUnit::getMeasureList($arResult['_PRODUCT_TYPE']['CODE']);
	if (count($arResult['_MEASURE_LIST']) > 0) {
		$arResult['_SECTION_MEASURE'] = CPricePerUnit::getSectionMeasure($arResult['_PRODUCT_TYPE']['CODE']);
	}

	foreach ($arResult['ITEMS'] as $key => $arItem) {
		$arResult['ITEMS'][$key]['_PRODUCT_TYPE'] = $arResult['_PRODUCT_TYPE'];
		$arResult['ITEMS'][$key]['_MEASURE_LIST'] = $arResult['_MEASURE_LIST'];
		$arResult['ITEMS'][$key]['_SECTION_MEASURE'] = $arResult['_SECTION_MEASURE'];
	}

}
// /////////////////

$arDefaultParams = array(
	'TEMPLATE_THEME' => 'blue',
	'PRODUCT_DISPLAY_MODE' => 'N',
	'ADD_PICT_PROP' => '-',
	'LABEL_PROP' => '-',
	'OFFER_ADD_PICT_PROP' => '-',
	'OFFER_TREE_PROPS' => array('-'),
	'PRODUCT_SUBSCRIPTION' => 'N',
	'SHOW_DISCOUNT_PERCENT' => 'N',
	'SHOW_OLD_PRICE' => 'N',
	'ADD_TO_BASKET_ACTION' => 'ADD',
	'SHOW_CLOSE_POPUP' => 'N',
	'MESS_BTN_BUY' => '',
	'MESS_BTN_ADD_TO_BASKET' => '',
	'MESS_BTN_SUBSCRIBE' => '',
	'MESS_BTN_DETAIL' => '',
	'MESS_NOT_AVAILABLE' => '',
	'MESS_BTN_COMPARE' => ''
);
$arParams = array_merge($arDefaultParams, $arParams);

if (!isset($arParams['LINE_ELEMENT_COUNT']))
	$arParams['LINE_ELEMENT_COUNT'] = 3;
$arParams['LINE_ELEMENT_COUNT'] = intval($arParams['LINE_ELEMENT_COUNT']);
if (2 > $arParams['LINE_ELEMENT_COUNT'] || 5 < $arParams['LINE_ELEMENT_COUNT'])
	$arParams['LINE_ELEMENT_COUNT'] = 3;

$arParams['TEMPLATE_THEME'] = (string)($arParams['TEMPLATE_THEME']);
if ('' != $arParams['TEMPLATE_THEME']){
	$arParams['TEMPLATE_THEME'] = preg_replace('/[^a-zA-Z0-9_\-\(\)\!]/', '', $arParams['TEMPLATE_THEME']);
	if ('site' == $arParams['TEMPLATE_THEME']){
		$templateId = COption::GetOptionString("main", "wizard_template_id", "eshop_bootstrap", SITE_ID);
		$templateId = (preg_match("/^eshop_adapt/", $templateId)) ? "eshop_adapt" : $templateId;
		$arParams['TEMPLATE_THEME'] = COption::GetOptionString('main', 'wizard_'.$templateId.'_theme_id', 'blue', SITE_ID);
	}
	if ('' != $arParams['TEMPLATE_THEME']){
		if (!is_file($_SERVER['DOCUMENT_ROOT'].$this->GetFolder().'/themes/'.$arParams['TEMPLATE_THEME'].'/style.css'))
			$arParams['TEMPLATE_THEME'] = '';
	}
}
if ('' == $arParams['TEMPLATE_THEME'])
	$arParams['TEMPLATE_THEME'] = 'blue';
$arResult['NAV_PARAM']['TEMPLATE_THEME'] = $arParams['TEMPLATE_THEME'];

$arResult['NAV_STRING'] = $arResult['NAV_RESULT']->GetPageNavStringEx(
	$navComponentObject,
	$arParams['PAGER_TITLE'],
	$arParams['PAGER_TEMPLATE'],
	$arParams['PAGER_SHOW_ALWAYS'],
	$this->__component,
	$arResult['NAV_PARAM']
);

if ('Y' != $arParams['PRODUCT_DISPLAY_MODE'])
	$arParams['PRODUCT_DISPLAY_MODE'] = 'N';

$arParams['ADD_PICT_PROP'] = trim($arParams['ADD_PICT_PROP']);
if ('-' == $arParams['ADD_PICT_PROP'])
	$arParams['ADD_PICT_PROP'] = '';
$arParams['LABEL_PROP'] = trim($arParams['LABEL_PROP']);
if ('-' == $arParams['LABEL_PROP'])
	$arParams['LABEL_PROP'] = '';
$arParams['OFFER_ADD_PICT_PROP'] = trim($arParams['OFFER_ADD_PICT_PROP']);
if ('-' == $arParams['OFFER_ADD_PICT_PROP'])
	$arParams['OFFER_ADD_PICT_PROP'] = '';
if ('Y' == $arParams['PRODUCT_DISPLAY_MODE']){
	if (!is_array($arParams['OFFER_TREE_PROPS']))
		$arParams['OFFER_TREE_PROPS'] = array($arParams['OFFER_TREE_PROPS']);
	foreach ($arParams['OFFER_TREE_PROPS'] as $key => $value){
		$value = (string)$value;
		if ('' == $value || '-' == $value)
			unset($arParams['OFFER_TREE_PROPS'][$key]);
	}
	if (empty($arParams['OFFER_TREE_PROPS']) && isset($arParams['OFFERS_CART_PROPERTIES']) && is_array($arParams['OFFERS_CART_PROPERTIES'])){
		$arParams['OFFER_TREE_PROPS'] = $arParams['OFFERS_CART_PROPERTIES'];
		foreach ($arParams['OFFER_TREE_PROPS'] as $key => $value){
			$value = (string)$value;
			if ('' == $value || '-' == $value)
				unset($arParams['OFFER_TREE_PROPS'][$key]);
		}
	}
}else{
	$arParams['OFFER_TREE_PROPS'] = array();
}
if ('Y' != $arParams['PRODUCT_SUBSCRIPTION'])
	$arParams['PRODUCT_SUBSCRIPTION'] = 'N';
if ('Y' != $arParams['SHOW_DISCOUNT_PERCENT'])
	$arParams['SHOW_DISCOUNT_PERCENT'] = 'N';
if ('Y' != $arParams['SHOW_OLD_PRICE'])
	$arParams['SHOW_OLD_PRICE'] = 'N';
if ($arParams['ADD_TO_BASKET_ACTION'] != 'BUY')
	$arParams['ADD_TO_BASKET_ACTION'] = 'ADD';
if ($arParams['SHOW_CLOSE_POPUP'] != 'Y')
	$arParams['SHOW_CLOSE_POPUP'] = 'N';
$arParams['MESS_BTN_BUY'] = trim($arParams['MESS_BTN_BUY']);
$arParams['MESS_BTN_ADD_TO_BASKET'] = trim($arParams['MESS_BTN_ADD_TO_BASKET']);
$arParams['MESS_BTN_SUBSCRIBE'] = trim($arParams['MESS_BTN_SUBSCRIBE']);
$arParams['MESS_BTN_DETAIL'] = trim($arParams['MESS_BTN_DETAIL']);
$arParams['MESS_NOT_AVAILABLE'] = trim($arParams['MESS_NOT_AVAILABLE']);
$arParams['MESS_BTN_COMPARE'] = trim($arParams['MESS_BTN_COMPARE']);

if (!empty($arResult['ITEMS'])){
	$arEmptyPreview = false;
	$strEmptyPreview = $this->GetFolder().'/images/no_photo.png';
	if (file_exists($_SERVER['DOCUMENT_ROOT'].$strEmptyPreview)){
		$arSizes = getimagesize($_SERVER['DOCUMENT_ROOT'].$strEmptyPreview);
		if (!empty($arSizes)){
			$arEmptyPreview = array(
				'SRC' => $strEmptyPreview,
				'WIDTH' => intval($arSizes[0]),
				'HEIGHT' => intval($arSizes[1])
			);
		}
		unset($arSizes);
	}
	unset($strEmptyPreview);

	$arSKUPropList = array();
	$arSKUPropIDs = array();
	$arSKUPropKeys = array();
	$boolSKU = false;
	$strBaseCurrency = '';
	$boolConvert = isset($arResult['CONVERT_CURRENCY']['CURRENCY_ID']);

	global $__CHECKED_SHADE_FIELD;

	if ($arResult['MODULES']['catalog']){
		if (!$boolConvert)
			$strBaseCurrency = CCurrency::GetBaseCurrency();

		$arSKU = CCatalogSKU::GetInfoByProductIBlock($arParams['IBLOCK_ID']);
		$boolSKU = !empty($arSKU) && is_array($arSKU);
		if ($boolSKU && !empty($arParams['OFFER_TREE_PROPS']) && 'Y' == $arParams['PRODUCT_DISPLAY_MODE']){
			$arSKUPropList = CIBlockPriceTools::getTreeProperties(
				$arSKU,
				$arParams['OFFER_TREE_PROPS'],
				array(
					'PICT' => $arEmptyPreview,
					'NAME' => '-'
				)
			);

			$arNeedValues = array();
			CIBlockPriceTools::getTreePropertyValues($arSKUPropList, $arNeedValues);
			$arSKUPropIDs = array_keys($arSKUPropList);
			if (empty($arSKUPropIDs))
				$arParams['PRODUCT_DISPLAY_MODE'] = 'N';
			else
				$arSKUPropKeys = array_fill_keys($arSKUPropIDs, false);
		}
	}

	$arNewItemsList = array();
	foreach ($arResult['ITEMS'] as $key => $arItem)
	{
// \\\\\\\\\\
// тип карточки
		if ( !isset($arItem['OFFERS']) || empty($arItem['OFFERS']) ) {
			$arItem['_CARD_TYPE'] = 'item';
			$arItem['_productID'] = $arItem['ID'];
		} else {
			if (count($arItem['_MEASURE_LIST']) > 0) {
				$arItem['_CARD_TYPE'] = 'skuPerUnit';
			} else {
				$arItem['_CARD_TYPE'] = 'sku';
			}
		}
// //////////
		$arItem['CHECK_QUANTITY'] = false;
		if (!isset($arItem['CATALOG_MEASURE_RATIO']))
			$arItem['CATALOG_MEASURE_RATIO'] = 1;
		if (!isset($arItem['CATALOG_QUANTITY']))
			$arItem['CATALOG_QUANTITY'] = 0;
		$arItem['CATALOG_QUANTITY'] = (
			0 < $arItem['CATALOG_QUANTITY'] && is_float($arItem['CATALOG_MEASURE_RATIO'])
			? floatval($arItem['CATALOG_QUANTITY'])
			: intval($arItem['CATALOG_QUANTITY'])
		);
		$arItem['CATALOG'] = false;
		if (!isset($arItem['CATALOG_SUBSCRIPTION']) || 'Y' != $arItem['CATALOG_SUBSCRIPTION'])
			$arItem['CATALOG_SUBSCRIPTION'] = 'N';

		CIBlockPriceTools::getLabel($arItem, $arParams['LABEL_PROP']);

		$productPictures = CIBlockPriceTools::getDoublePicturesForItem($arItem, $arParams['ADD_PICT_PROP']);
		if (empty($productPictures['PICT']))
			$productPictures['PICT'] = $arEmptyPreview;
		if (empty($productPictures['SECOND_PICT']))
			$productPictures['SECOND_PICT'] = $productPictures['PICT'];

		$arItem['PREVIEW_PICTURE'] = $productPictures['PICT'];
		$arItem['PREVIEW_PICTURE_SECOND'] = $productPictures['SECOND_PICT'];
		$arItem['SECOND_PICT'] = true;
		$arItem['PRODUCT_PREVIEW'] = $productPictures['PICT'];
		$arItem['PRODUCT_PREVIEW_SECOND'] = $productPictures['SECOND_PICT'];

// \\\\\\\\\\
		// подмена миниатюр соответствующего оттенка при выборе его в фильтре
		if ($__CHECKED_SHADE_FIELD) {
			if (isset($arItem['OFFERS']) && !empty($arItem['OFFERS'])) {
				foreach ($arItem['OFFERS'] as $offer) {
					if (in_array($__CHECKED_SHADE_FIELD['URL_ID'], $offer['PROPERTIES']['SHADE']['VALUE_XML_ID'])) {
						if (isset($offer['PREVIEW_PICTURE']) && is_array($offer['PREVIEW_PICTURE'])) {
							$arItem['PREVIEW_PICTURE'] = $offer['PREVIEW_PICTURE'];
						} elseif ($offer['PROPERTIES']['MORE_PHOTOS']['VALUE'] > 0) {
							$arItem['PREVIEW_PICTURE'] = CFile::GetFileArray($offer['PROPERTIES']['MORE_PHOTOS']['VALUE']);
						}
						break;
					}
				}
			}
		}
// //////////

		if ($arResult['MODULES']['catalog']){
			$arItem['CATALOG'] = true;
			if (!isset($arItem['CATALOG_TYPE']))
				$arItem['CATALOG_TYPE'] = CCatalogProduct::TYPE_PRODUCT;
			if (
				(CCatalogProduct::TYPE_PRODUCT == $arItem['CATALOG_TYPE'] || CCatalogProduct::TYPE_SKU == $arItem['CATALOG_TYPE'])
				&& !empty($arItem['OFFERS'])
			){
				$arItem['CATALOG_TYPE'] = CCatalogProduct::TYPE_SKU;
			}
			switch ($arItem['CATALOG_TYPE']){
				case CCatalogProduct::TYPE_SET:
					$arItem['OFFERS'] = array();
					$arItem['CHECK_QUANTITY'] = ('Y' == $arItem['CATALOG_QUANTITY_TRACE'] && 'N' == $arItem['CATALOG_CAN_BUY_ZERO']);
					break;
				case CCatalogProduct::TYPE_SKU:
					break;
				case CCatalogProduct::TYPE_PRODUCT:
				default:
					$arItem['CHECK_QUANTITY'] = ('Y' == $arItem['CATALOG_QUANTITY_TRACE'] && 'N' == $arItem['CATALOG_CAN_BUY_ZERO']);
					break;
			}
		}else{
			$arItem['CATALOG_TYPE'] = 0;
			$arItem['OFFERS'] = array();
		}

		if ($arItem['CATALOG'] && isset($arItem['OFFERS']) && !empty($arItem['OFFERS'])){
			if ('Y' == $arParams['PRODUCT_DISPLAY_MODE']){
				$arMatrixFields = $arSKUPropKeys;
				$arMatrix = array();

				$arNewOffers = array();
				$boolSKUDisplayProperties = false;
				$arItem['OFFERS_PROP'] = false;
				$arItem['SKU_TREE_VALUES'] = array();

				$arDouble = array();
				foreach ($arItem['OFFERS'] as $keyOffer => $arOffer){
// \\\\\\\\\\
					$arOffer['CAN_BUY'] =
						$arOffer['CAN_BUY']
						&& ($arOffer['CATALOG_QUANTITY'] > 0)
						&& (isset($arOffer['RATIO_PRICE']) ? $arOffer['RATIO_PRICE'] : $arOffer['MIN_PRICE'])['VALUE'] > 0
					;
// //////////
					$arOffer['ID'] = (int)$arOffer['ID'];
					if (isset($arDouble[$arOffer['ID']]))
						continue;
					$arRow = array();
					foreach ($arSKUPropIDs as $propkey => $strOneCode){
						$arCell = array(
							'VALUE' => 0,
							'SORT' => PHP_INT_MAX,
							'NA' => true
						);
						if (isset($arOffer['DISPLAY_PROPERTIES'][$strOneCode])){
							$arMatrixFields[$strOneCode] = true;
							$arCell['NA'] = false;
							if ('directory' == $arSKUPropList[$strOneCode]['USER_TYPE']){
								$intValue = $arSKUPropList[$strOneCode]['XML_MAP'][$arOffer['DISPLAY_PROPERTIES'][$strOneCode]['VALUE']];
								$arCell['VALUE'] = $intValue;
							}
							elseif ('L' == $arSKUPropList[$strOneCode]['PROPERTY_TYPE']){
								$arCell['VALUE'] = intval($arOffer['DISPLAY_PROPERTIES'][$strOneCode]['VALUE_ENUM_ID']);
							}elseif ('E' == $arSKUPropList[$strOneCode]['PROPERTY_TYPE']){
								$arCell['VALUE'] = intval($arOffer['DISPLAY_PROPERTIES'][$strOneCode]['VALUE']);
							}
							$arCell['SORT'] = $arSKUPropList[$strOneCode]['VALUES'][$arCell['VALUE']]['SORT'];
						}
						$arRow[$strOneCode] = $arCell;
					}
					$arMatrix[$keyOffer] = $arRow;
					unset($arRow);

					CIBlockPriceTools::clearProperties($arOffer['DISPLAY_PROPERTIES'], $arParams['OFFER_TREE_PROPS']);

					CIBlockPriceTools::setRatioMinPrice($arOffer, false);

					$offerPictures = CIBlockPriceTools::getDoublePicturesForItem($arOffer, $arParams['OFFER_ADD_PICT_PROP']);
					$arOffer['OWNER_PICT'] = empty($offerPictures['PICT']);
					$arOffer['PREVIEW_PICTURE'] = false;
					$arOffer['PREVIEW_PICTURE_SECOND'] = false;
					$arOffer['SECOND_PICT'] = true;
					if (!$arOffer['OWNER_PICT']){
						if (empty($offerPictures['SECOND_PICT']))
							$offerPictures['SECOND_PICT'] = $offerPictures['PICT'];
						$arOffer['PREVIEW_PICTURE'] = $offerPictures['PICT'];
						$arOffer['PREVIEW_PICTURE_SECOND'] = $offerPictures['SECOND_PICT'];
					}
					if ('' != $arParams['OFFER_ADD_PICT_PROP'] && isset($arOffer['DISPLAY_PROPERTIES'][$arParams['OFFER_ADD_PICT_PROP']]))
						unset($arOffer['DISPLAY_PROPERTIES'][$arParams['OFFER_ADD_PICT_PROP']]);

					$arDouble[$arOffer['ID']] = true;
					$arNewOffers[$keyOffer] = $arOffer;
				}
				unset($keyOffer, $arOffer);
				$arItem['OFFERS'] = $arNewOffers;

				$arUsedFields = array();
				$arSortFields = array();

				$matrixKeys = array_keys($arMatrix);
				foreach ($arSKUPropIDs as $propkey => $propCode){
					$boolExist = $arMatrixFields[$propCode];
					foreach ($matrixKeys as $keyOffer){
						if ($boolExist){
							if (!isset($arItem['OFFERS'][$keyOffer]['TREE']))
								$arItem['OFFERS'][$keyOffer]['TREE'] = array();
							$propId = $arSKUPropList[$propCode]['ID'];
							$value = $arMatrix[$keyOffer][$propCode]['VALUE'];
							if (!isset($arItem['SKU_TREE_VALUES'][$propId]))
								$arItem['SKU_TREE_VALUES'][$propId] = array();
							$arItem['SKU_TREE_VALUES'][$propId][$value] = true;
							$arItem['OFFERS'][$keyOffer]['TREE']['PROP_'.$propId] = $value;
							$arItem['OFFERS'][$keyOffer]['SKU_SORT_'.$propCode] = $arMatrix[$keyOffer][$propCode]['SORT'];
							$arUsedFields[$propCode] = true;
							$arSortFields['SKU_SORT_'.$propCode] = SORT_NUMERIC;
							unset($value, $propId);
						}else{
							unset($arMatrix[$keyOffer][$propCode]);
						}
					}
					unset($keyOffer);
				}
				unset($propkey, $propCode);
				unset($matrixKeys);
				$arItem['OFFERS_PROP'] = $arUsedFields;
				$arItem['OFFERS_PROP_CODES'] = (!empty($arUsedFields) ? base64_encode(serialize(array_keys($arUsedFields))) : '');

				Collection::sortByColumn($arItem['OFFERS'], $arSortFields);

				$arMatrix = array();
				$intSelected = -1;
				$arItem['MIN_PRICE'] = false;
				$arItem['MIN_BASIS_PRICE'] = false;
				$arItem['_MIN_PRICE'] = false;
				$arItem['_MAX_PRICE'] = false;
				$arItem['_MIN_BASIS_PRICE'] = false;
				$arItem['_MIN_STATUS_NFO'] = ['NUMBER' => 0, 'NAME' => 'Нет в наличии'];
				$arItem['_CAN_BUY'] = false;
// //////////
				foreach ($arItem['OFFERS'] as $keyOffer => $arOffer){
					if ($arOffer['CAN_BUY']) {
						$statusNfo = getStatusNfo($arOffer["PROPERTIES"]["PRODUCT_STATUS"]);
						if ($arItem['_MIN_STATUS_NFO']['NUMBER'] == 0) {
							$arItem['_MIN_STATUS_NFO'] = $statusNfo;
						}else {
							if ($statusNfo['NUMBER'] < $arItem['_MIN_STATUS_NFO']['NUMBER']) {
								$arItem['_MIN_STATUS_NFO'] = $statusNfo;
							}
						}
					}

					$minPrice = (isset($arOffer['RATIO_PRICE']) ? $arOffer['RATIO_PRICE'] : $arOffer['MIN_PRICE']);


					if ($arItem['_CARD_TYPE'] == 'sku') {
						if ($minPrice['VALUE'] > 0) {
							if ($arItem['_MIN_PRICE'] === false) {
								$arItem['_MIN_PRICE'] = $minPrice;
//								$arItem['_MIN_CATALOG_MEASURE_NAME'] = $arItem['CATALOG_MEASURE_NAME'];
								$arItem['_MIN_CATALOG_MEASURE_NAME'] = $arOffer['CATALOG_MEASURE_NAME'];
								$arItem['_productID'] = $arOffer['ID'];
							}else {
								if ($minPrice['VALUE'] < $arItem['_MIN_PRICE']['VALUE']) {
									$arItem['_MIN_PRICE'] = $minPrice;
//									$arItem['_MIN_CATALOG_MEASURE_NAME'] = $arItem['CATALOG_MEASURE_NAME'];
									$arItem['_MIN_CATALOG_MEASURE_NAME'] = $arOffer['CATALOG_MEASURE_NAME'];
								}
								$arItem['_productID'] = $arOffer['ID'];
							}
							if ($arItem['_MAX_PRICE'] === false) {
								$arItem['_MAX_PRICE'] = $minPrice;
							}else {
								if ($minPrice['VALUE'] > $arItem['_MAX_PRICE']['VALUE']) {
									$arItem['_MAX_PRICE'] = $minPrice;
									$arItem['_MAX_CATALOG_MEASURE_NAME'] = $arOffer['CATALOG_MEASURE_NAME'];
								}
							}
						}
					}elseif ($arItem['_CARD_TYPE'] == 'skuPerUnit') {
						if ($arItem['_SECTION_MEASURE'] == $arOffer['CATALOG_MEASURE_NAME']) {
							$arItem['_MIN_PRICE'] = $minPrice;
							$arItem['_MIN_CATALOG_MEASURE_NAME'] = $arOffer['CATALOG_MEASURE_NAME'];
							$arItem['_productID'] = $arOffer['ID'];

							$intSelected = $keyOffer;
						}
					}

					$arItem['_CAN_BUY'] = $arItem['_CAN_BUY'] || $arOffer['CAN_BUY'];


//					if (empty($arItem['MIN_PRICE']))
//					{
//						if ($arItem['OFFER_ID_SELECTED'] > 0)
//							$foundOffer = ($arItem['OFFER_ID_SELECTED'] == $arOffer['ID']);
//						else
//							$foundOffer = $arOffer['CAN_BUY'];
//						if ($foundOffer)
//						{
//							$intSelected = $keyOffer;
//							$arItem['MIN_PRICE'] = (isset($arOffer['RATIO_PRICE']) ? $arOffer['RATIO_PRICE'] : $arOffer['MIN_PRICE']);
//							$arItem['MIN_BASIS_PRICE'] = $arOffer['MIN_PRICE'];
//						}
//						unset($foundOffer);
//					}
// //////////
					$arSKUProps = false;
					if (!empty($arOffer['DISPLAY_PROPERTIES'])){
						$boolSKUDisplayProperties = true;
						$arSKUProps = array();
						foreach ($arOffer['DISPLAY_PROPERTIES'] as &$arOneProp){
							if ('F' == $arOneProp['PROPERTY_TYPE'])
								continue;
							$arSKUProps[] = array(
								'NAME' => $arOneProp['NAME'],
								'VALUE' => $arOneProp['DISPLAY_VALUE']
							);
						}
						unset($arOneProp);
					}

					$arOneRow = array(
						'ID' => $arOffer['ID'],
						'NAME' => $arOffer['~NAME'],
						'TREE' => $arOffer['TREE'],
						'DISPLAY_PROPERTIES' => $arSKUProps,
						'PRICE' => (isset($arOffer['RATIO_PRICE']) ? $arOffer['RATIO_PRICE'] : $arOffer['MIN_PRICE']),
						'BASIS_PRICE' => $arOffer['MIN_PRICE'],
						'SECOND_PICT' => $arOffer['SECOND_PICT'],
						'OWNER_PICT' => $arOffer['OWNER_PICT'],
						'PREVIEW_PICTURE' => $arOffer['PREVIEW_PICTURE'],
						'PREVIEW_PICTURE_SECOND' => $arOffer['PREVIEW_PICTURE_SECOND'],
						'CHECK_QUANTITY' => $arOffer['CHECK_QUANTITY'],
						'MAX_QUANTITY' => $arOffer['CATALOG_QUANTITY'],
						'STEP_QUANTITY' => $arOffer['CATALOG_MEASURE_RATIO'],
						'QUANTITY_FLOAT' => is_double($arOffer['CATALOG_MEASURE_RATIO']),
						'MEASURE' => $arOffer['~CATALOG_MEASURE_NAME'],
						'CAN_BUY' => $arOffer['CAN_BUY'],
					);
// \\\\\\\\\\
					if (!empty($arItem['PREVIEW_PICTURE'])) {
						$arOneRow['PREVIEW_PICTURE'] = $arItem['PREVIEW_PICTURE'];
					}
					if (!empty($arItem['PREVIEW_PICTURE_SECOND'])) {
						$arOneRow['PREVIEW_PICTURE_SECOND'] = $arItem['PREVIEW_PICTURE_SECOND'];
					}
// //////////
					$arMatrix[$keyOffer] = $arOneRow;
				}
				if (-1 == $intSelected){
					$intSelected = 0;
					$arItem['MIN_PRICE'] = (isset($arItem['OFFERS'][0]['RATIO_PRICE']) ? $arItem['OFFERS'][0]['RATIO_PRICE'] : $arItem['OFFERS'][0]['MIN_PRICE']);
					$arItem['MIN_BASIS_PRICE'] = $arItem['OFFERS'][0]['MIN_PRICE'];
				}
				if (!$arMatrix[$intSelected]['OWNER_PICT']){
					$arItem['PREVIEW_PICTURE'] = $arMatrix[$intSelected]['PREVIEW_PICTURE'];
					$arItem['PREVIEW_PICTURE_SECOND'] = $arMatrix[$intSelected]['PREVIEW_PICTURE_SECOND'];
				}
				$arItem['JS_OFFERS'] = $arMatrix;
				$arItem['OFFERS_SELECTED'] = $intSelected;
				$arItem['OFFERS_PROPS_DISPLAY'] = $boolSKUDisplayProperties;
			} else {
				$arItem['MIN_PRICE'] = CIBlockPriceTools::getMinPriceFromOffers(
					$arItem['OFFERS'],
					$boolConvert ? $arResult['CONVERT_CURRENCY']['CURRENCY_ID'] : $strBaseCurrency
				);
			}
		} else {
// \\\\\\\\\\
				$arItem['_CAN_BUY'] = $arItem['CAN_BUY'];
				$arItem['_MIN_STATUS_NFO'] = getStatusNfo($arItem["PROPERTIES"]["PRODUCT_STATUS"]);
// //////////
		}


		if (
			$arResult['MODULES']['catalog']
			&& $arItem['CATALOG']
			&&
				($arItem['CATALOG_TYPE'] == CCatalogProduct::TYPE_PRODUCT
				|| $arItem['CATALOG_TYPE'] == CCatalogProduct::TYPE_SET)
		){
			CIBlockPriceTools::setRatioMinPrice($arItem, false);
			$arItem['MIN_BASIS_PRICE'] = $arItem['MIN_PRICE'];
		}

		if (!empty($arItem['DISPLAY_PROPERTIES'])){
			foreach ($arItem['DISPLAY_PROPERTIES'] as $propKey => $arDispProp){
				if ('F' == $arDispProp['PROPERTY_TYPE'])
					unset($arItem['DISPLAY_PROPERTIES'][$propKey]);
			}
		}
		$arItem['LAST_ELEMENT'] = 'N';
// \\\\\\\\\\\\\\\\\\\\\\\

		if (isset($arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'])) {
			$arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'] = 
				str_replace(",0 ", " ", 
					str_replace("0 ", " ", 
						number_format($arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'], 2, ',', '') . " мм"
					)
				)
			;
		}

		// Название товара
		if ($arItem['_PRODUCT_TYPE']['CODE'] == "laminat") {
			$arItem['_FIRST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '');
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
		}elseif ($arItem['_PRODUCT_TYPE']['CODE'] == "osb") {
			$arItem['_FIRST_NAME'] = str_replace("  ", " ", str_replace("  ", " ",
				(isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '')
			));
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
		}elseif (
			($arItem['_PRODUCT_TYPE']['CODE'] == "plity")
			|| ($arItem['_PRODUCT_TYPE']['CODE'] == "izolyatsiya")
			|| ($arItem['_PRODUCT_TYPE']['CODE'] == "krepezh")
		) {
			$arItem['_FIRST_NAME'] = str_replace("  ", " ", str_replace("  ", " ",
				(isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '')
			));
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
		}elseif ($arItem['_PRODUCT_TYPE']['CODE'] == "uteplitel") {
			$arItem['_FIRST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['LAST_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['LAST_NAME']['VALUE'] : '');
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
			$arItem['_FIRST_NAME'] = str_replace($arItem['_LAST_NAME'], '', $arItem['_FIRST_NAME']);
		}elseif ( $arResult['_PRODUCT_TYPE']['CODE'] == "toplivo" ) {
			$arItem['_FIRST_NAME'] = $arItem['~NAME'];
		}elseif (
			($arItem['_PRODUCT_TYPE']['CODE'] == "plintus")
			|| ($arItem['_PRODUCT_TYPE']['CODE'] == "fanera")
		) {
			$arItem['_FIRST_NAME'] = str_replace("  ", " ", str_replace("  ", " ",
				(isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['COLLECTION']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['COLLECTION']['VALUE'] : '')
			));
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
		}elseif ($arItem['_PRODUCT_TYPE']['CODE'] == "pilomaterialy") {
			if (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) && ($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] != '') ) {
				$arItem['_FIRST_NAME'] = str_replace("  ", " ", str_replace("  ", " ",
					(isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '') .
					" " .
					(isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '')
				));
				$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
			}else {
				$arItem['_FIRST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '');
				$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '');
			}
		}else {
			$arItem['_FIRST_NAME'] = str_replace("  ", " ", str_replace("  ", " ", str_replace("  ", " ",
				(isset($arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SHORT_NAME']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_BRAND']['DISPLAY_VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE'] : '') . " " .
				(isset($arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL']['VALUE'] : '')
			)));
			$arItem['_LAST_NAME'] = (isset($arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE']) ? $arItem['DISPLAY_PROPERTIES']['MODEL2']['VALUE'] : '');
		}

		// Краткие характеристики
		if ($arItem['_PRODUCT_TYPE']['CODE'] == "laminat") {
			$arItem['_PROP_INFO'] =
				($arItem['DISPLAY_PROPERTIES']['SEL_CLASS']['VALUE'] != '' ? "Класс: " . $arItem['DISPLAY_PROPERTIES']['SEL_CLASS']['VALUE'] . "<br>" : "") .
				($arItem['DISPLAY_PROPERTIES']['SEL_THICKNESS']['VALUE'] != '' ? "Толщина: " . $arItem['DISPLAY_PROPERTIES']['SEL_THICKNESS']['VALUE'] . "<br>" : "") .
				($arItem['DISPLAY_PROPERTIES']['SEL_FACET']['VALUE'] != '' ? "Фаска: " . ($arItem['DISPLAY_PROPERTIES']['SEL_FACET']['VALUE'] == "Нет" ? $arItem['DISPLAY_PROPERTIES']['SEL_FACET']['VALUE'] : $arItem['DISPLAY_PROPERTIES']['SEL_FACET_TYPE']['VALUE']) . "<br>" : "") . ($arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE'] != '' ? "Коллекция: " . $arItem['DISPLAY_PROPERTIES']['SEL_COLLECTION']['VALUE'] . "<br>" : "");
		}elseif (
			$arItem['_PRODUCT_TYPE']['CODE'] == "plity" || 
			$arItem['_PRODUCT_TYPE']['CODE'] == "uteplitel" || 
			$arItem['_PRODUCT_TYPE']['CODE'] == "izolyatsiya" || 
			$arItem['_PRODUCT_TYPE']['CODE'] == "krepezh") {
				$arItem['_PROP_INFO'] = ($arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'] != '' ? "Толщина: " . $arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'] . "<br>" : "") . ($arItem['DISPLAY_PROPERTIES']['COUNTRY']['VALUE'] != '' ? "Страна производства: " . $arItem['DISPLAY_PROPERTIES']['COUNTRY']['VALUE'] . "<br>" : "");
		}elseif (
			$arItem['_PRODUCT_TYPE']['CODE'] == "osb" || 
			$arItem['_PRODUCT_TYPE']['CODE'] == "fanera") {
				$arItem['_PROP_INFO'] = ($arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'] != '' ? "Толщина: " . $arItem['DISPLAY_PROPERTIES']['SIZE_THICKNESS']['VALUE'] . "<br>" : "");
		}

		if ($arItem['_PRODUCT_TYPE']['CODE'] == "laminat") {
			$arItem['_ITEM_CLASS'] = "s4 t1";
		}elseif (
			$arItem['_PRODUCT_TYPE']['CODE'] == "osb" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "fanera" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "stroitelnie-plity" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "uteplitel" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "izolyatsiya" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "krepezh" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "plintus" ||
			$arItem['_PRODUCT_TYPE']['CODE'] == "pilomaterialy"
		) {
			$arItem['_ITEM_CLASS'] = "s2 t2";
		}else {
			$arItem['_ITEM_CLASS'] = "t2";
		}

		$arItem['_CLASS_NARROW'] = "";
		$slen = mb_strlen(str_replace('&times;', 'x', str_replace('&sup3;', '3', str_replace('<b>', '', str_replace('</b>', '',
			$arItem['_FIRST_NAME']
		)))), SITE_CHARSET);
		if (
//			($arItem['_PRODUCT_TYPE']['CODE'] == "izolyatsiya")
//			|| ($arItem['_PRODUCT_TYPE']['CODE'] == "krepezh")
//			|| ($arItem['_PRODUCT_TYPE']['CODE'] == "plintus")
			(strpos($arItem['_ITEM_CLASS'], 't2') !== false)
//			&& ($slen >= 31)
		) {
			if ( ($slen >= 52) ) { $arItem['_CLASS_NARROW'] = "s75"; }
			elseif ( ($slen < 52) && ($slen >= 48) ) { $arItem['_CLASS_NARROW'] = "s80"; }
			elseif ( ($slen < 48) && ($slen >= 44) ) { $arItem['_CLASS_NARROW'] = "s85"; }
			elseif ( ($slen < 44) && ($slen >= 38) ) { $arItem['_CLASS_NARROW'] = "s90"; }
			elseif ( ($slen < 38) && ($slen >= 36) ) { $arItem['_CLASS_NARROW'] = "s95"; }
		}else {
			if ( ($slen >= 28) ) { $arItem['_CLASS_NARROW'] = "s75"; }
			elseif ( ($slen < 28) && ($slen >= 26) ) { $arItem['_CLASS_NARROW'] = "s80"; }
			elseif ( ($slen < 26) && ($slen >= 24) ) { $arItem['_CLASS_NARROW'] = "s85"; }
			elseif ( ($slen < 24) && ($slen >= 23) ) { $arItem['_CLASS_NARROW'] = "s90"; }
			elseif ( ($slen < 23) && ($slen >= 22) ) { $arItem['_CLASS_NARROW'] = "s95"; }
		}
		if ($arItem['_CLASS_NARROW'] != '') {
			$arItem['_CLASS_NARROW'] = " class=\"narr " . $arItem['_CLASS_NARROW'] . "\"";
		}

		// цена ламината за квадратный метр
		if ($arItem['_PRODUCT_TYPE']['CODE'] == "laminat") {
			$minPrice = false;
			if (isset($arItem['MIN_PRICE']) || isset($arItem['RATIO_PRICE']))
				$minPrice = (isset($arItem['RATIO_PRICE']) ? $arItem['RATIO_PRICE'] : $arItem['MIN_PRICE']);

			if (false !== $minPrice) {
				$arItem['_DISCOUNT_PRICE_PER_SQUARE_METER'] = round($minPrice['DISCOUNT_VALUE'] / $arItem['PROPERTIES']['VAL_AREA_MATERIAL_IN_PACKAGE']['VALUE']);
				$arItem['_PRINT_DISCOUNT_PRICE_PER_SQUARE_METER'] = CCurrencyLang::CurrencyFormat($arItem['_DISCOUNT_PRICE_PER_SQUARE_METER'], "RUB");
				if (0 < $minPrice['DISCOUNT_DIFF']) {
					$arItem['_PRICE_PER_SQUARE_METER'] = round($minPrice['VALUE'] / $arItem['PROPERTIES']['VAL_AREA_MATERIAL_IN_PACKAGE']['VALUE']);
					$arItem['_PRINT_PRICE_PER_SQUARE_METER'] = CCurrencyLang::CurrencyFormat($arItem['_PRICE_PER_SQUARE_METER'], "RUB");
				}
			}
		}

		// подмена коротких URL'ов
		if ($arItem['PROPERTIES']['SHORT_URL']['VALUE'] != '') {
			$arItem['DETAIL_PAGE_URL'] = '/catalog/' . $arItem['PROPERTIES']['SHORT_URL']['VALUE'] . '/';
		}

// ///////////////////////
		$arNewItemsList[$key] = $arItem;
	}
	$arNewItemsList[$key]['LAST_ELEMENT'] = 'Y';
	$arResult['ITEMS'] = $arNewItemsList;
	$arResult['SKU_PROPS'] = $arSKUPropList;
	$arResult['DEFAULT_PICTURE'] = $arEmptyPreview;


	$arResult['CURRENCIES'] = array();
	if ($arResult['MODULES']['currency']){
		if ($boolConvert){
			$currencyFormat = CCurrencyLang::GetFormatDescription($arResult['CONVERT_CURRENCY']['CURRENCY_ID']);
			$arResult['CURRENCIES'] = array(
				array(
					'CURRENCY' => $arResult['CONVERT_CURRENCY']['CURRENCY_ID'],
					'FORMAT' => array(
						'FORMAT_STRING' => $currencyFormat['FORMAT_STRING'],
						'DEC_POINT' => $currencyFormat['DEC_POINT'],
						'THOUSANDS_SEP' => $currencyFormat['THOUSANDS_SEP'],
						'DECIMALS' => $currencyFormat['DECIMALS'],
						'THOUSANDS_VARIANT' => $currencyFormat['THOUSANDS_VARIANT'],
						'HIDE_ZERO' => $currencyFormat['HIDE_ZERO']
					)
				)
			);
			unset($currencyFormat);
		}else{
			$currencyIterator = CurrencyTable::getList(array(
				'select' => array('CURRENCY')
			));
			while ($currency = $currencyIterator->fetch()){
				$currencyFormat = CCurrencyLang::GetFormatDescription($currency['CURRENCY']);
				$arResult['CURRENCIES'][] = array(
					'CURRENCY' => $currency['CURRENCY'],
					'FORMAT' => array(
						'FORMAT_STRING' => $currencyFormat['FORMAT_STRING'],
						'DEC_POINT' => $currencyFormat['DEC_POINT'],
						'THOUSANDS_SEP' => $currencyFormat['THOUSANDS_SEP'],
						'DECIMALS' => $currencyFormat['DECIMALS'],
						'THOUSANDS_VARIANT' => $currencyFormat['THOUSANDS_VARIANT'],
						'HIDE_ZERO' => $currencyFormat['HIDE_ZERO']
					)
				);
			}
			unset($currencyFormat, $currency, $currencyIterator);
		}
	}
}

// \\\\\\\\\\
$request_url = isset($_SERVER['ORIGINAL_REQUEST_URI']) ? $_SERVER['ORIGINAL_REQUEST_URI'] : $_SERVER['REQUEST_URI'];
if ( ($_pos = strpos($request_url, "?")) === false) {
	$_pos = strlen($request_url);
}
$_url = substr($request_url, 0, $_pos);

if (isset($arResult['UF_FILTER_TAGS']) && is_array($arResult['UF_FILTER_TAGS'])) {
	foreach ($arResult['UF_FILTER_TAGS'] as $strFilterTag) {
		if ( ($strFilterTag != "") && preg_match("~^([^\|]+)\|([^\|]+)\|([^\|]*)$~", $strFilterTag, $matches) ) {
			$arResult['_UF_FILTER_TAGS'][] = array(
				'href' => $matches[2],
				'title' => $matches[1],
				'active' => $_url == $matches[2]
			);
		}
	}
}

function getStatusNfo($propStatus) {
	if ($propStatus['VALUE_XML_ID'] == '2_DAY') {
		$nfo['NUMBER'] = 2;
	}elseif ($propStatus['VALUE_XML_ID'] == '7_DAY') {
		$nfo['NUMBER'] = 3;
	}elseif ($propStatus['VALUE_XML_ID'] == 'MONTH') {
		$nfo['NUMBER'] = 4;
	}else {
		$nfo['NUMBER'] = 1;
	}
	$nfo['NAME'] = $propStatus['VALUE'];

	return $nfo;
}
//function getStatusName
// //////////
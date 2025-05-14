<?php

$strMainID = $this->GetEditAreaId($arItem['ID']);
$arItemIDs = array(
	'ID' => $strMainID,
	'PICT' => $strMainID.'_pict',
	'SECOND_PICT' => $strMainID.'_secondpict',
	'STICKER_ID' => $strMainID.'_sticker',
	'SECOND_STICKER_ID' => $strMainID.'_secondsticker',
	'QUANTITY' => $strMainID.'_quantity',
	'QUANTITY_DOWN' => $strMainID.'_quant_down',
	'QUANTITY_UP' => $strMainID.'_quant_up',
	'QUANTITY_MEASURE' => $strMainID.'_quant_measure',
	'BUY_LINK' => $strMainID.'_buy_link',
	'BASKET_ACTIONS' => $strMainID.'_basket_actions',
	'NOT_AVAILABLE_MESS' => $strMainID.'_not_avail',
	'SUBSCRIBE_LINK' => $strMainID.'_subscribe',
	'COMPARE_LINK' => $strMainID.'_compare_link',
	'PRICE' => $strMainID.'_price',
	'DSC_PERC' => $strMainID.'_dsc_perc',
	'SECOND_DSC_PERC' => $strMainID.'_second_dsc_perc',
	'PROP_DIV' => $strMainID.'_sku_tree',
	'PROP' => $strMainID.'_prop_',
	'DISPLAY_PROP_DIV' => $strMainID.'_sku_prop',
	'BASKET_PROP_DIV' => $strMainID.'_basket_prop',
);

$strObName = 'ob'.preg_replace("/[^a-zA-Z0-9_]/", "x", $strMainID);

$productTitle = (isset($arItem['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE'])&& $arItem['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE'] != '' ? $arItem['IPROPERTY_VALUES']['ELEMENT_PAGE_TITLE'] : $arItem['NAME']);
$imgTitle = (isset($arItem['IPROPERTY_VALUES']['ELEMENT_PREVIEW_PICTURE_FILE_TITLE']) && $arItem['IPROPERTY_VALUES']['ELEMENT_PREVIEW_PICTURE_FILE_TITLE'] != '' ? $arItem['IPROPERTY_VALUES']['ELEMENT_PREVIEW_PICTURE_FILE_TITLE'] : $arItem['NAME']);

$minPrice = false;
$prefix = '';
$print_discount_diff = '';

if ($arItem['_CARD_TYPE'] == 'item'){
	if (isset($arItem['MIN_PRICE']) || isset($arItem['RATIO_PRICE'])){
		$minPrice = (isset($arItem['RATIO_PRICE']) ? $arItem['RATIO_PRICE'] : $arItem['MIN_PRICE']);
	}
	$catalogMeasureName = $arItem['CATALOG_MEASURE_NAME'];
} elseif ($arItem['_CARD_TYPE'] == 'skuPerUnit'){
	$minPrice = $arItem['_MIN_PRICE'];
	$catalogMeasureName = $arItem['_MIN_CATALOG_MEASURE_NAME'];
	//$arItem['_productID']
} elseif ($arItem['_CARD_TYPE'] == 'sku'){
	$minPrice = $arItem['_MIN_PRICE'];
	if ( $arItem['_MIN_PRICE']['VALUE'] != $arItem['_MAX_PRICE']['VALUE'] ){
		$prefix = 'от ';
	}
	$catalogMeasureName = $arItem['_MIN_CATALOG_MEASURE_NAME'];
}
$boolDiscountShow = (0 < $minPrice['DISCOUNT_DIFF']);
//__($minPrice);

if ($arItem['_PRODUCT_TYPE']['CODE'] == "laminat") {
	$price_value = $arItem['_DISCOUNT_PRICE_PER_SQUARE_METER'];
	$print_price_value ="<span class='b'>" . str_replace("руб.", "<span class=\"rouble\">₽</span>", $arItem['_PRINT_DISCOUNT_PRICE_PER_SQUARE_METER']) . "</span><br>за м²";
	if ($boolDiscountShow) {
		$print_old_price_value = str_replace("руб.", "<span class=\"rouble\">₽</span>", $arItem['_PRINT_PRICE_PER_SQUARE_METER']);
	}
} else {
	$price_value = $minPrice['DISCOUNT_VALUE'];
	$print_price_value = "<span class='b'>" . str_replace("руб.", "<span class=\"rouble\">₽</span>", $minPrice['PRINT_DISCOUNT_VALUE']) . "</span><br>за " . $catalogMeasureName;
	if ($boolDiscountShow) {
		$print_old_price_value = str_replace("руб.", "<span class=\"rouble\">₽</span>", $minPrice['PRINT_VALUE']);
		$print_discount_diff = str_replace("руб.", "<span class=\"rouble\">₽</span>", $minPrice['PRINT_DISCOUNT_DIFF']);
	}
}

//__($arItem);
if (!$stickerhldata && $arItem['PROPERTIES']['STICKER']['USER_TYPE_SETTINGS']['TABLE_NAME'] != '') {
	$stickerhldata = Bitrix\Highloadblock\HighloadBlockTable::getRow([
		'filter' => ['TABLE_NAME' => $arItem['PROPERTIES']['STICKER']['USER_TYPE_SETTINGS']['TABLE_NAME']],
		'order'  => ['ID']
	]);
	$stickerhlentity = Bitrix\Highloadblock\HighloadBlockTable::compileEntity($stickerhldata);
	$stickerDataClass = $stickerhldata['NAME'] . 'Table';
}

if (!$discHexRGB) {
	$discHexRGB = $stickerDataClass::getRow(['select' => ['UF_DESCRIPTION'], 'filter' => ['ID' => 1]])['UF_DESCRIPTION'];
}
if ($arItem['_CAN_BUY']) {
	if ($arItem['_MIN_STATUS_NFO']['NUMBER'] == 1) {
		$status = "В наличии";
		$cannotbuy = false;
	}else {
		$status = $arItem['_MIN_STATUS_NFO']['NAME'];
		$cannotbuy = false;
	}
	$slen = mb_strlen($status, SITE_CHARSET);
	$status_class = $slen > 15 ? " s85" : "";
}else {
	$status = "Нет в наличии";
	$status_class = " not_available";
	$cannotbuy = true;
}
?>
	<div class="item<? if ($arItem['_ITEM_CLASS'] != '') { echo " " . $arItem['_ITEM_CLASS']; } ?><? if ($cannotbuy) { echo " cannotbuy"; } ?> bx_catalog_item<? if ( $arItem['_CARD_TYPE'] == 'sku' ) { ?> sku<? } ?> js-ax-buyoneclick-product-id-<? if ( $arItem['_CARD_TYPE'] == 'item' ) { ?><?=$arItem['ID']?><? } else { ?><?=$arItem['_productID']?><? } ?>" itemprop="itemListElement" itemscope itemtype="http://schema.org/Product">

		<div class="bx_catalog_item_container" id="<?=$strMainID?>"><div class="shadow">
			<div class="name">
				<a itemprop="url" href="<?=$arItem['DETAIL_PAGE_URL']?><?php if ($displayPropValueCode != '') { ?>#<?=$displayPropValueCode?><?php } ?>">
					<span <?=$arItem['_CLASS_NARROW']?> itemprop="name"><?=$arItem['_FIRST_NAME']?></span>
					<? if ($arItem['_LAST_NAME']) { ?><br><?=$arItem['_LAST_NAME']?><? } ?>
					<?php if ($displayPropValue != '') { ?><br>(<?=$displayPropValue?>)<?php } ?>
				</a>
			</div>
			<?/*if($arItem['SHOW_COUNTER'] != ''){?><p class="view_counter">Просмотров: <?=//$arItem['SHOW_COUNTER']?></p><?}*/?>
			<div class="img">
				<a id="<?=$arItemIDs['PICT']?>" href="<?=$arItem['DETAIL_PAGE_URL']?><?php if ($displayPropValueCode != '') { ?>#<?=$displayPropValueCode?><?php } ?>" class="bx_catalog_item_images">
					<img itemprop="image" src="<?php if (isset($displayPropPreviewPicture)) { create_webp_copy_file($displayPropPreviewPicture['SRC']); ?><?=$displayPropPreviewPicture['SRC']?><?php } else { create_webp_copy_file($arItem['PREVIEW_PICTURE']['SRC']); ?><?=$arItem['PREVIEW_PICTURE']['SRC']?><?php } ?>" title="<?=$imgTitle?>">
<?php
if ('Y' == $arParams['SHOW_DISCOUNT_PERCENT']) {
	if (0 < $arItem['MIN_PRICE']['DISCOUNT_DIFF_PERCENT']) {
?>
							<span class="stick" style="background-color: <?=$discHexRGB?>;">скидка</span>
<?php
	}
	/*?><span id="<?=$arItemIDs['SECOND_DSC_PERC']?>" class="bx_stick_disc right bottom" style="display:<?=(0 < $arItem['MIN_PRICE']['DISCOUNT_DIFF_PERCENT'] ? '' : 'none')?>;"> -<?=$arItem['MIN_PRICE']['DISCOUNT_DIFF_PERCENT']?>%</span><?php*/
}
if (is_array($arItem['DISPLAY_PROPERTIES']['STICKER']['VALUE']) && count($arItem['DISPLAY_PROPERTIES']['STICKER']['VALUE']) > 0) {
	$stickerResult = $stickerDataClass::getList([
		'select' => ['UF_NAME', 'UF_DESCRIPTION'],
		'filter' => ['LOGIC' => 'AND', array('!=ID' => 1), array('UF_XML_ID' => $arItem['DISPLAY_PROPERTIES']['STICKER']['VALUE'])],
		'order'  => ['UF_SORT' => 'ASC']
	]);
	while ($sticker = $stickerResult->fetch()) {
?>
							<span class="stick" style="background-color: <?=$sticker['UF_DESCRIPTION']?>;"><?=$sticker['UF_NAME']?></span>
<?php
	}
}
?>
				</a>
			</div>
			<div class="desc" itemprop="description">
				<?=$arItem['_PROP_INFO']?>
<?php
if(!empty($arParams["LIST_PROPERTY_DISPLAY"])) {
?>
					<div class="view-list-img__propinfo">
<?php
	foreach ($arItem["DISPLAY_PROPERTIES"] as $propKey => $propVal) {
		if (
			in_array($propKey, $arParams["LIST_PROPERTY_DISPLAY"])
			&& ($propVal['DISPLAY_VALUE'] != '0')
		) {
			$measure = "";
			if ( ($pos = strpos($propVal['NAME'], "&#044; ")) !== false ) {
				$measure = " " . substr($propVal['NAME'], $pos + 7);
				$propVal['NAME'] = html_entity_decode (substr($propVal['NAME'], 0, $pos));
				if ( ($measure == " мм") && ($propVal['VALUE'] >= 1000) ) {
					$propVal['VALUE'] = round($propVal['VALUE'] / 1000, 3);
					$propVal['DISPLAY_VALUE'] =
						str_replace("_", "",
						str_replace("0_", "",
						str_replace("00_", "",
						str_replace(",000_", "", number_format($propVal['VALUE'], 3, ',', ' ') . "_"
					))));

					$measure = " м";
				} elseif ( ($measure == " грамм") && ($propVal['VALUE'] >= 1000) ) {
					$propVal['VALUE'] = round($propVal['VALUE'] / 1000, 3);
					$propVal['DISPLAY_VALUE'] =
						str_replace("_", "",
						str_replace("0_", "",
						str_replace("00_", "",
						str_replace(",0_", "", number_format($propVal['VALUE'], 1, ',', ' ') . "_"
					))));

					$measure = " кг";
				}
			}
?>
								<span><?=$propVal['NAME']?>: <?=$propVal['DISPLAY_VALUE']?><?=$measure?></span><br>
<?php
		}
	}
?>
					</div>
<?php
}
?>
			</div>
<?php
//	if ($arItem['CATALOG_QUANTITY'] > 0) {

?>
			<div class="price" itemprop="offers" itemscope itemtype="http://schema.org/Offer">
<?php
if ($price_value > 0) {
	if ($arParams['SHOW_OLD_PRICE'] == 'Y') {
?>
				<span class="old_value" id="<?=$arItemIDs['OLD_PRICE']?>" <?=($boolDiscountShow ? '' : ' style="display: none"')?>><?=($boolDiscountShow ? $print_old_price_value : '')?></span>
<?php
	}
?>
				<span class="value"><?=$prefix?><?=$print_price_value?></span>
				<?$meta_price = preg_replace("/[^0-9]/", '', $print_price_value);?>
				<meta itemprop="price" content="<?=$meta_price?>">
				<meta itemprop="priceCurrency" content="RUB">
				<link itemprop="availability" href="http://schema.org/InStock" />
<?php
}
?>
				<span class="status<?=$status_class?>"><?=$status?></span>
			</div>
<?php

?>
			<div class="bx_catalog_item_price"><div id="<?=$arItemIDs['PRICE']?>" class="bx_price"></div></div>
<?php
// ================ начало цены

if ($price_value > 0) {

// ---------------- ценовой блок обычной карточки
	if ($arItem['_CARD_TYPE'] == 'item') {
?>
			<div class="bx_catalog_item_controls">
<?php
		if ($print_discount_diff != '') {
?>
				<div class="discount_diff">Экономия <span style="background-color: <?=$discHexRGB?>;"><?=$print_discount_diff?></span></div>
<?php
		}
		if ($arItem['_CAN_BUY']) {
			if ('Y' == $arParams['USE_PRODUCT_QUANTITY']) {
?>
				<div class="bx_catalog_item_controls_blockone"><div style="display: inline-block; position: relative;">
					<a id="<?=$arItemIDs['QUANTITY_DOWN']?>" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">-</a>
					<input type="text" class="bx_col_input js-ax-buyoneclick-product-quantity" id="<?=$arItemIDs['QUANTITY']?>" name="<?=$arParams["PRODUCT_QUANTITY_VARIABLE"]?>" value="<?=$arItem['CATALOG_MEASURE_RATIO']?>">
					<a id="<?=$arItemIDs['QUANTITY_UP']?>" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">+</a>
					<span id="<?=$arItemIDs['QUANTITY_MEASURE']?>"><?=$arItem['CATALOG_MEASURE_NAME']?></span>
				</div></div>
<?php
			}
?>
				<div id="<?=$arItemIDs['BASKET_ACTIONS']?>" class="bx_catalog_item_controls_blocktwo">
					<a id="<?=$arItemIDs['BUY_LINK']?>" class="bx_bt_button bx_medium" href="javascript:void(0)" rel="nofollow">
<?php
			if ($arParams['ADD_TO_BASKET_ACTION'] == 'BUY') {
				echo ('' != $arParams['MESS_BTN_BUY'] ? $arParams['MESS_BTN_BUY'] : GetMessage('CT_BCS_TPL_MESS_BTN_BUY'));
			}
			else {
				echo ('' != $arParams['MESS_BTN_ADD_TO_BASKET'] ? $arParams['MESS_BTN_ADD_TO_BASKET'] : GetMessage('CT_BCS_TPL_MESS_BTN_ADD_TO_BASKET'));
			}
?>
					</a>
					<a class="bx_bt_button bx_medium btn js-ax-buyoneclick-button" href="javascript:void(0)" rel="nofollow" data-product-id="<?php echo $arItem['ID'] ?>" >Купить в 1 клик</a>
				</div>
<?php
			if ($arParams['DISPLAY_COMPARE']) {
?>
						<div class="bx_catalog_item_controls_blocktwo">
							<a id="<?=$arItemIDs['COMPARE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><? echo $compareBtnMessage; ?></a>
						</div>
<?php
			}
		}
		else {
?>
				<div id="<?=$arItemIDs['NOT_AVAILABLE_MESS']?>" class="bx_catalog_item_controls_blockone"><span class="bx_notavailable"><?php
					echo ('' != $arParams['MESS_NOT_AVAILABLE'] ? $arParams['MESS_NOT_AVAILABLE'] : GetMessage('CT_BCS_TPL_MESS_PRODUCT_NOT_AVAILABLE'));?>
				</span></div>
<?php
			if ($arParams['DISPLAY_COMPARE'] || $showSubscribeBtn) {
?>
				<div class="bx_catalog_item_controls_blocktwo">
<?php
				if ($arParams['DISPLAY_COMPARE']) {
?>
					<a id="<?=$arItemIDs['COMPARE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><?=$compareBtnMessage?></a>
<?php
				}
				if ($showSubscribeBtn) {
?>
					<a id="<?=$arItemIDs['SUBSCRIBE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><?php
						echo ('' != $arParams['MESS_BTN_SUBSCRIBE'] ? $arParams['MESS_BTN_SUBSCRIBE'] : GetMessage('CT_BCS_TPL_MESS_BTN_SUBSCRIBE'));?>
					</a>
<?php
				}
?>
				</div>
<?php
			}
		}
?>
				<div style="clear: both;"></div>
			</div>
<?php
		$arJSParams = array(
			'PRODUCT_TYPE' => $arItem['CATALOG_TYPE'],
//			'PRODUCT_TYPE' => 1,
			'SHOW_QUANTITY' => ($arParams['USE_PRODUCT_QUANTITY'] == 'Y'),
			'SHOW_ADD_BASKET_BTN' => false,
			'SHOW_BUY_BTN' => true,
			'SHOW_ABSENT' => true,
			'SHOW_OLD_PRICE' => ('Y' == $arParams['SHOW_OLD_PRICE']),
			'ADD_TO_BASKET_ACTION' => $arParams['ADD_TO_BASKET_ACTION'],
			'SHOW_CLOSE_POPUP' => ($arParams['SHOW_CLOSE_POPUP'] == 'Y'),
			'SHOW_DISCOUNT_PERCENT' => ('Y' == $arParams['SHOW_DISCOUNT_PERCENT']),
			'DISPLAY_COMPARE' => $arParams['DISPLAY_COMPARE'],
			'PRODUCT' => array(
				'ID' => $arItem['ID'],
//				'ID' => $arItem['_productID'],
				'NAME' => $productTitle,
				'PICT' => ('Y' == $arItem['SECOND_PICT'] ? $arItem['PREVIEW_PICTURE_SECOND'] : $arItem['PREVIEW_PICTURE']),
				'CAN_BUY' => $arItem["CAN_BUY"],
				'SUBSCRIPTION' => ('Y' == $arItem['CATALOG_SUBSCRIPTION']),
				'CHECK_QUANTITY' => $arItem['CHECK_QUANTITY'],
				'MAX_QUANTITY' => $arItem['CATALOG_QUANTITY'],
				'STEP_QUANTITY' => $arItem['CATALOG_MEASURE_RATIO'],
				'QUANTITY_FLOAT' => is_double($arItem['CATALOG_MEASURE_RATIO']),
				'SUBSCRIBE_URL' => $arItem['~SUBSCRIBE_URL'],
				'BASIS_PRICE' => $arItem['MIN_BASIS_PRICE']
			),
			'BASKET' => array(
				'ADD_PROPS' => ('Y' == $arParams['ADD_PROPERTIES_TO_BASKET']),
				'QUANTITY' => $arParams['PRODUCT_QUANTITY_VARIABLE'],
				'PROPS' => $arParams['PRODUCT_PROPS_VARIABLE'],
				'EMPTY_PROPS' => $emptyProductProperties,
				'ADD_URL_TEMPLATE' => $arResult['~ADD_URL_TEMPLATE'],
				'BUY_URL_TEMPLATE' => $arResult['~BUY_URL_TEMPLATE']
			),
			'VISUAL' => array(
				'ID' => $arItemIDs['ID'],
				'PICT_ID' => ('Y' == $arItem['SECOND_PICT'] ? $arItemIDs['SECOND_PICT'] : $arItemIDs['PICT']),
				'QUANTITY_ID' => $arItemIDs['QUANTITY'],
				'QUANTITY_UP_ID' => $arItemIDs['QUANTITY_UP'],
				'QUANTITY_DOWN_ID' => $arItemIDs['QUANTITY_DOWN'],
				'PRICE_ID' => $arItemIDs['PRICE'],
				'BUY_ID' => $arItemIDs['BUY_LINK'],
				'BASKET_PROP_DIV' => $arItemIDs['BASKET_PROP_DIV'],
				'BASKET_ACTIONS_ID' => $arItemIDs['BASKET_ACTIONS'],
				'NOT_AVAILABLE_MESS' => $arItemIDs['NOT_AVAILABLE_MESS'],
				'COMPARE_LINK_ID' => $arItemIDs['COMPARE_LINK']
			),
			'LAST_ELEMENT' => $arItem['LAST_ELEMENT']
		);
		unset($emptyProductProperties);
?>
			<script type="text/javascript">
				var <? echo $strObName; ?> = new JCCatalogSection(<? echo CUtil::PhpToJSObject($arJSParams, false, true); ?>);
			</script>
<?php
	}
	// ---------------- ценовой блок карточки SKU с ценами за единицу измерения
	elseif ($arItem['_CARD_TYPE'] == 'skuPerUnit') {
?>
			<div class="bx_catalog_item_controls">
<?php
		if ($print_discount_diff != '') {
?>
				<div class="discount_diff">Экономия <span style="background-color: <?=$discHexRGB?>;"><?=$print_discount_diff?></span></div>
<?php
		}
		if ($arItem['_CAN_BUY']) {
			if ('Y' == $arParams['USE_PRODUCT_QUANTITY']) {
?>
				<div class="bx_catalog_item_controls_blockone"><div style="display: inline-block; position: relative;">
					<a id="<?=$arItemIDs['QUANTITY_DOWN']?>" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">-</a>
					<input type="text" class="bx_col_input js-ax-buyoneclick-product-quantity" id="<?=$arItemIDs['QUANTITY']?>" name="<?=$arParams["PRODUCT_QUANTITY_VARIABLE"]?>" value="<?=$arItem['CATALOG_MEASURE_RATIO']?>">
					<a id="<?=$arItemIDs['QUANTITY_UP']?>" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">+</a>
					<span id="<?=$arItemIDs['QUANTITY_MEASURE']?>"><?=$arItem['CATALOG_MEASURE_NAME']?></span>
				</div></div>
<?php
			}
?>
				<div id="<?=$arItemIDs['BASKET_ACTIONS']?>" class="bx_catalog_item_controls_blocktwo">
					<a id="<?=$arItemIDs['BUY_LINK']?>" class="bx_bt_button bx_medium" href="javascript:void(0)" rel="nofollow">
<?php
			if ($arParams['ADD_TO_BASKET_ACTION'] == 'BUY') {
				echo ('' != $arParams['MESS_BTN_BUY'] ? $arParams['MESS_BTN_BUY'] : GetMessage('CT_BCS_TPL_MESS_BTN_BUY'));
			}
			else {
				echo ('' != $arParams['MESS_BTN_ADD_TO_BASKET'] ? $arParams['MESS_BTN_ADD_TO_BASKET'] : GetMessage('CT_BCS_TPL_MESS_BTN_ADD_TO_BASKET'));
			}
?>
					</a>
					<a class="bx_bt_button bx_medium btn js-ax-buyoneclick-button" data-product-id="<?php echo $arItem['_productID'] ?>" href="javascript:void(0)" rel="nofollow">Купить в 1 клик</a>
				</div>
<?php
			if ($arParams['DISPLAY_COMPARE']) {
?>
						<div class="bx_catalog_item_controls_blocktwo">
							<a id="<?=$arItemIDs['COMPARE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><? echo $compareBtnMessage; ?></a>
						</div>
<?php
			}
		}
		else {
?>
				<div id="<?=$arItemIDs['NOT_AVAILABLE_MESS']?>" class="bx_catalog_item_controls_blockone"><span class="bx_notavailable"><?php
					echo ('' != $arParams['MESS_NOT_AVAILABLE'] ? $arParams['MESS_NOT_AVAILABLE'] : GetMessage('CT_BCS_TPL_MESS_PRODUCT_NOT_AVAILABLE'));?>
				</span></div>
<?php
			if ($arParams['DISPLAY_COMPARE'] || $showSubscribeBtn) {
?>
				<div class="bx_catalog_item_controls_blocktwo">
<?php
				if ($arParams['DISPLAY_COMPARE']) {
?>
					<a id="<?=$arItemIDs['COMPARE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><?=$compareBtnMessage?></a>
<?php
				}
				if ($showSubscribeBtn) {
?>
					<a id="<?=$arItemIDs['SUBSCRIBE_LINK']?>" class="bx_bt_button_type_2 bx_medium" href="javascript:void(0)"><?php
						echo ('' != $arParams['MESS_BTN_SUBSCRIBE'] ? $arParams['MESS_BTN_SUBSCRIBE'] : GetMessage('CT_BCS_TPL_MESS_BTN_SUBSCRIBE'));?>
					</a>
<?php
				}
?>
				</div>
<?php
			}
		}
?>
				<div style="clear: both;"></div>
			</div>
<?php
		$arJSParams = array(
			'PRODUCT_TYPE' => $arItem['CATALOG_TYPE'],
			'SHOW_QUANTITY' => true,
			'SHOW_ADD_BASKET_BTN' => false,
			'SHOW_BUY_BTN' => true,
			'SHOW_ABSENT' => true,
			'SHOW_SKU_PROPS' => $arItem['OFFERS_PROPS_DISPLAY'],
			'SECOND_PICT' => $arItem['SECOND_PICT'],
			'SHOW_OLD_PRICE' => ('Y' == $arParams['SHOW_OLD_PRICE']),
			'SHOW_DISCOUNT_PERCENT' => ('Y' == $arParams['SHOW_DISCOUNT_PERCENT']),
			'ADD_TO_BASKET_ACTION' => $arParams['ADD_TO_BASKET_ACTION'],
			'SHOW_CLOSE_POPUP' => ($arParams['SHOW_CLOSE_POPUP'] == 'Y'),
			'DISPLAY_COMPARE' => $arParams['DISPLAY_COMPARE'],
			'DEFAULT_PICTURE' => array(
				'PICTURE' => $arItem['PRODUCT_PREVIEW'],
				'PICTURE_SECOND' => $arItem['PRODUCT_PREVIEW_SECOND']
			),
			'VISUAL' => array(
				'ID' => $arItemIDs['ID'],
//				'PICT_ID' => ('Y' == $arItem['SECOND_PICT'] ? $arItemIDs['SECOND_PICT'] : $arItemIDs['PICT']),
				'PICT_ID' => $arItemIDs['PICT'],
				'SECOND_PICT_ID' => $arItemIDs['SECOND_PICT'],
				'QUANTITY_ID' => $arItemIDs['QUANTITY'],
				'QUANTITY_UP_ID' => $arItemIDs['QUANTITY_UP'],
				'QUANTITY_DOWN_ID' => $arItemIDs['QUANTITY_DOWN'],
				'QUANTITY_MEASURE' => $arItemIDs['QUANTITY_MEASURE'],
				'PRICE_ID' => $arItemIDs['PRICE'],
				'TREE_ID' => $arItemIDs['PROP_DIV'],
				'TREE_ITEM_ID' => $arItemIDs['PROP'],
				'BUY_ID' => $arItemIDs['BUY_LINK'],
				'ADD_BASKET_ID' => $arItemIDs['ADD_BASKET_ID'],
				'DSC_PERC' => $arItemIDs['DSC_PERC'],
				'SECOND_DSC_PERC' => $arItemIDs['SECOND_DSC_PERC'],
				'DISPLAY_PROP_DIV' => $arItemIDs['DISPLAY_PROP_DIV'],
//				'BASKET_PROP_DIV' => $arItemIDs['BASKET_PROP_DIV'],
				'BASKET_ACTIONS_ID' => $arItemIDs['BASKET_ACTIONS'],
				'NOT_AVAILABLE_MESS' => $arItemIDs['NOT_AVAILABLE_MESS'],
				'COMPARE_LINK_ID' => $arItemIDs['COMPARE_LINK']
			),
			'BASKET' => array(
//				'ADD_PROPS' => ('Y' == $arParams['ADD_PROPERTIES_TO_BASKET']),
				'QUANTITY' => $arParams['PRODUCT_QUANTITY_VARIABLE'],
				'PROPS' => $arParams['PRODUCT_PROPS_VARIABLE'],
				'SKU_PROPS' => $arItem['OFFERS_PROP_CODES'],
//				'EMPTY_PROPS' => $emptyProductProperties,
				'ADD_URL_TEMPLATE' => $arResult['~ADD_URL_TEMPLATE'],
				'BUY_URL_TEMPLATE' => $arResult['~BUY_URL_TEMPLATE']
			),
			'PRODUCT' => array(
				'ID' => $arItem['ID'],
//				'ID' => $arItem['_productID'],
				'NAME' => $productTitle,
//				'PICT' => ('Y' == $arItem['SECOND_PICT'] ? $arItem['PREVIEW_PICTURE_SECOND'] : $arItem['PREVIEW_PICTURE']),
//				'CAN_BUY' => $arItem["CAN_BUY"],
//				'SUBSCRIPTION' => ('Y' == $arItem['CATALOG_SUBSCRIPTION']),
//				'CHECK_QUANTITY' => $arItem['CHECK_QUANTITY'],
//				'MAX_QUANTITY' => $arItem['CATALOG_QUANTITY'],
//				'STEP_QUANTITY' => $arItem['CATALOG_MEASURE_RATIO'],
//				'QUANTITY_FLOAT' => is_double($arItem['CATALOG_MEASURE_RATIO']),
//				'SUBSCRIBE_URL' => $arItem['~SUBSCRIBE_URL'],
//				'BASIS_PRICE' => $arItem['MIN_BASIS_PRICE']
			),
			'OFFERS' => $arItem['JS_OFFERS'],
			'OFFER_SELECTED' => $arItem['OFFERS_SELECTED'],
			'TREE_PROPS' => $arSkuProps,
			'LAST_ELEMENT' => $arItem['LAST_ELEMENT']
		);
//		unset($emptyProductProperties);
?>
			<script type="text/javascript">
				var <? echo $strObName; ?> = new JCCatalogSection(<? echo CUtil::PhpToJSObject($arJSParams, false, true); ?>);
			</script>
<?php

	}
	// ценовой блок остальных sku
	else {
?>
			<div class="bx_catalog_item_controls"></div>
<?php
	}
}
else {
?>
			<div class="bx_catalog_item_controls">
			</div>
<?php
}
// ================= окончание цены

unset($minPrice);
	
if (true) {
} else {
	/*if (isset($arItem["DISPLAY_PROPERTIES"]["PRODUCT_NEW_MODEL"])) {? >
		<div class="available none">В продаже новая модель этого товара</div>< ?php
	} elseif (isset($arItem["DISPLAY_PROPERTIES"]["PRODUCT_ANALOGUES"])) {? >
		<div class="available none">Товар больше не производится</div>< ?php
	} else {?>
		<div class="available none">Нет в наличии</div><?php
	}*/
	?><div class="available none">Нет в наличии</div><?php
}
?>
		</div><!--shadow-->
<?
if(!empty($arParams["LIST_PROPERTY_DISPLAY"])){
?>
		<div class="hoverdesc">
<?php
	foreach ($arItem["DISPLAY_PROPERTIES"] as $propKey => $propVal) {
		if (
			in_array($propKey, $arParams["LIST_PROPERTY_DISPLAY"])
			&& ($propVal['DISPLAY_VALUE'] != '0')
		) {
			$measure = "";
			if ( ($pos = strpos($propVal['NAME'], "&#044; ")) !== false ) {
				$measure = " " . substr($propVal['NAME'], $pos + 7);
				$propVal['NAME'] = html_entity_decode (substr($propVal['NAME'], 0, $pos));
				if ( ($measure == " мм") && ($propVal['VALUE'] >= 1000) ) {
					$propVal['VALUE'] = round($propVal['VALUE'] / 1000, 3);
					$propVal['DISPLAY_VALUE'] =
						str_replace("_", "",
						str_replace("0_", "",
						str_replace("00_", "",
						str_replace(",000_", "", number_format($propVal['VALUE'], 3, ',', ' ') . "_"
					))));

					$measure = " м";
				} elseif ( ($measure == " грамм") && ($propVal['VALUE'] >= 1000) ) {
					$propVal['VALUE'] = round($propVal['VALUE'] / 1000, 3);
					$propVal['DISPLAY_VALUE'] =
						str_replace("_", "",
						str_replace("0_", "",
						str_replace("00_", "",
						str_replace(",0_", "", number_format($propVal['VALUE'], 1, ',', ' ') . "_"
					))));

					$measure = " кг";
				}
			}
?>
			<p><?=$propVal['NAME']?>: <?=$propVal['DISPLAY_VALUE']?><?=$measure?></p><?
		}
	}
?>
		</div>
<?
}
?>
		</div>
	</div>

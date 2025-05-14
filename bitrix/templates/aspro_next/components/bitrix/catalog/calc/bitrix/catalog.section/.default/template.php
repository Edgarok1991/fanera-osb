<?php if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $arParams */
/** @var array $arResult */
/** @global CMain $APPLICATION */
/** @global CUser $USER */
/** @global CDatabase $DB */
/** @var CBitrixComponentTemplate $this */
/** @var string $templateName */
/** @var string $templateFile */
/** @var string $templateFolder */
/** @var string $componentPath */
/** @var CBitrixComponent $component */
$this->setFrameMode(true);

global ${$arParams['FILTER_NAME']};
//__($arResult['_PRODUCT_TYPE']['CODE']);
//__($arResult['SEC1LVL']);
//__($arResult);
?>
<div class="bx-section-desc"><?php
$pageHasTopSeoText = $APPLICATION->IncludeComponent("trinet.seo_text:seo_text", "", Array("CACHE_TIME" => "3600", "CACHE_TYPE" => "A", "COMPONENT_TEMPLATE" => ".default", "SET_META" => "N", "TYPE" => "TOP_TEXT"), $component);

if ($arResult['DESCRIPTION'] != '' && !$pageHasTopSeoText && ($arResult['NAV_RESULT']->PAGEN == 1) && !$arResult['NAV_RESULT']->NavShowAll && (count(${$arParams['FILTER_NAME']}) == 0)) {
	if ($arResult['DESCRIPTION_TYPE'] == "text") {
		?><p class="bx-section-desc-post"><?=str_replace('#MAIN_PHONE#', MAIN_PHONE_HTML, $arResult["DESCRIPTION"])?></p><?php
	} else {
		?><?=str_replace('#MAIN_PHONE#', MAIN_PHONE_HTML, $arResult["DESCRIPTION"])?><?php
	}
}?>
</div><?php
if (!empty($arResult['ITEMS']) && ($arResult["ID"] != CATALOG_IBLOCK_SAWED_SECTION_ID) ) {
	$templateLibrary = array('popup');
	$currencyList = '';
	if (!empty($arResult['CURRENCIES'])) {
		$templateLibrary[] = 'currency';
		$currencyList = CUtil::PhpToJSObject($arResult['CURRENCIES'], false, true, true);
	}
	$templateData = array(
		'TEMPLATE_THEME'   => $this->GetFolder().'/themes/'.$arParams['TEMPLATE_THEME'].'/style.css',
		'TEMPLATE_CLASS'   => 'bx_'.$arParams['TEMPLATE_THEME'],
		'TEMPLATE_LIBRARY' => $templateLibrary,
		'CURRENCIES' => $currencyList
	);
	unset($currencyList, $templateLibrary);

	$skuTemplate = array();
	if (!empty($arResult['SKU_PROPS'])) {
		foreach ($arResult['SKU_PROPS'] as $arProp) {
			$propId = $arProp['ID'];
			$skuTemplate[$propId] = array(
				'SCROLL' => array('START' => '', 'FINISH' => '',),
				'FULL'   => array('START' => '', 'FINISH' => '',),
				'ITEMS'  => array()
			);
			$templateRow = '';
			if ('TEXT' == $arProp['SHOW_MODE']) {
				$skuTemplate[$propId]['SCROLL']['START'] = '<div class="bx_item_detail_size full" id="#ITEM#_prop_'.$propId.'_cont">'.
					'<span class="bx_item_section_name_gray">'.htmlspecialcharsbx($arProp['NAME']).'</span>'.
					'<div class="bx_size_scroller_container"><div class="bx_size"><ul id="#ITEM#_prop_'.$propId.'_list" style="width: #WIDTH#;">';;
				$skuTemplate[$propId]['SCROLL']['FINISH'] = '</ul></div>'.
					'<div class="bx_slide_left" id="#ITEM#_prop_'.$propId.'_left" data-treevalue="'.$propId.'" style=""></div>'.
					'<div class="bx_slide_right" id="#ITEM#_prop_'.$propId.'_right" data-treevalue="'.$propId.'" style=""></div>'.
					'</div></div>';

				$skuTemplate[$propId]['FULL']['START'] = '<div class="bx_item_detail_size" id="#ITEM#_prop_'.$propId.'_cont">'.
					'<span class="bx_item_section_name_gray">'.htmlspecialcharsbx($arProp['NAME']).'</span>'.
					'<div class="bx_size_scroller_container"><div class="bx_size"><ul id="#ITEM#_prop_'.$propId.'_list" style="width: #WIDTH#;">';;
				$skuTemplate[$propId]['FULL']['FINISH'] = '</ul></div>'.
					'<div class="bx_slide_left" id="#ITEM#_prop_'.$propId.'_left" data-treevalue="'.$propId.'" style="display: none;"></div>'.
					'<div class="bx_slide_right" id="#ITEM#_prop_'.$propId.'_right" data-treevalue="'.$propId.'" style="display: none;"></div>'.
					'</div></div>';
				foreach ($arProp['VALUES'] as $value) {
					$value['NAME'] = htmlspecialcharsbx($value['NAME']);
					$skuTemplate[$propId]['ITEMS'][$value['ID']] = '<li data-treevalue="'.$propId.'_'.$value['ID'].'" data-onevalue="'.$value['ID'].'" style="width: #WIDTH#;" title="'.$value['NAME'].'"><i></i><span class="cnt">'.$value['NAME'].'</span></li>';
				}
				unset($value);
			}
			elseif ('PICT' == $arProp['SHOW_MODE']) {
				$skuTemplate[$propId]['SCROLL']['START'] = '<div class="bx_item_detail_scu full" id="#ITEM#_prop_'.$propId.'_cont">'.
					'<span class="bx_item_section_name_gray">'.htmlspecialcharsbx($arProp['NAME']).'</span>'.
					'<div class="bx_scu_scroller_container"><div class="bx_scu"><ul id="#ITEM#_prop_'.$propId.'_list" style="width: #WIDTH#;">';
				$skuTemplate[$propId]['SCROLL']['FINISH'] = '</ul></div>'.
					'<div class="bx_slide_left" id="#ITEM#_prop_'.$propId.'_left" data-treevalue="'.$propId.'" style=""></div>'.
					'<div class="bx_slide_right" id="#ITEM#_prop_'.$propId.'_right" data-treevalue="'.$propId.'" style=""></div>'.
					'</div></div>';

				$skuTemplate[$propId]['FULL']['START'] = '<div class="bx_item_detail_scu" id="#ITEM#_prop_'.$propId.'_cont">'.
					'<span class="bx_item_section_name_gray">'.htmlspecialcharsbx($arProp['NAME']).'</span>'.
					'<div class="bx_scu_scroller_container"><div class="bx_scu"><ul id="#ITEM#_prop_'.$propId.'_list" style="width: #WIDTH#;">';
				$skuTemplate[$propId]['FULL']['FINISH'] = '</ul></div>'.
					'<div class="bx_slide_left" id="#ITEM#_prop_'.$propId.'_left" data-treevalue="'.$propId.'" style="display: none;"></div>'.
					'<div class="bx_slide_right" id="#ITEM#_prop_'.$propId.'_right" data-treevalue="'.$propId.'" style="display: none;"></div>'.
					'</div></div>';
				foreach ($arProp['VALUES'] as $value) {
					$value['NAME'] = htmlspecialcharsbx($value['NAME']);
					$skuTemplate[$propId]['ITEMS'][$value['ID']] = '<li data-treevalue="'.$propId.'_'.$value['ID'].'" data-onevalue="'.$value['ID'].'" style="width: #WIDTH#; padding-top: #WIDTH#;"><i title="'.$value['NAME'].'"></i>'.'<span class="cnt"><span class="cnt_item" style="background-image:url(\''.$value['PICT']['SRC'].'\');" title="'.$value['NAME'].'"></span></span></li>';
				}
				unset($value);
			}
		}
		unset($templateRow, $arProp);
	}

	if ($arParams["DISPLAY_TOP_PAGER"]) {
		?><? echo $arResult["NAV_STRING"]; ?><?php
	}

	$strElementEdit = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "ELEMENT_EDIT");
	$strElementDelete = CIBlock::GetArrayByID($arParams["IBLOCK_ID"], "ELEMENT_DELETE");
	$arElementDeleteParams = array("CONFIRM" => GetMessage('CT_BCS_TPL_ELEMENT_DELETE_CONFIRM'));

	if (
		(
			($GLOBAL['migration'] && $arResult['_PRODUCT_TYPE']['CODE'] != 'uteplitel')	||
			($arResult['_PRODUCT_TYPE']['CODE'] == 'uteplitel')
		) &&
		isset($arResult['_UF_FILTER_TAGS']) && is_array($arResult['_UF_FILTER_TAGS'])
	) { ?>
		<div class="filter-tags">Часто ищут:
<?php
			foreach ($arResult['_UF_FILTER_TAGS'] as $arFilterTag) {
?>
				<a href="<?=$arFilterTag['href']?>"<?php if ($arFilterTag['active']) { ?> class="active"<?php } ?>><i class="fa fa-tag" aria-hidden="true"></i> <?=$arFilterTag['title']?></a>
<?
			}
?>
		</div>
<?php
	}
?>
<div class="goods-list <? echo $templateData['TEMPLATE_CLASS']; ?> bx_catalog_list_home" itemscope itemtype="http://schema.org/ItemList">
<div class="shift">
<div class="in"><?php

	$stickerhldata = false;
	$discHexRGB = false;


	if ( $arResult['_PRODUCT_TYPE']['CODE'] == 'cherepitsa' ) {

		foreach ($arResult['ITEMS'] as $key => $arItem) {
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], $strElementEdit);
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], $strElementDelete, $arElementDeleteParams);

			$displayPropValue = '';
			$displayPropValueCode = '';
			$displayPropPreviewPicture = null;

			if ( is_array($arItem['OFFERS']) && (count($arItem['OFFERS']) > 0) ) {

				$displayPropId = key($arItem['OFFERS_PROP']);

				foreach ($arItem['OFFERS'] as $keyOffer => $arOffer) {
					$displayProp = $arOffer['PROPERTIES'][$displayPropId];
					$displayPropValue = $displayProp['VALUE'];
					$displayPropValueCode = $displayProp['VALUE_XML_ID'];

					if (isset($arOffer['PREVIEW_PICTURE']) && is_array($arOffer['PREVIEW_PICTURE'])) {
						$displayPropPreviewPicture = $arOffer['PREVIEW_PICTURE'];
					} elseif ($arOffer['PROPERTIES']['MORE_PHOTOS']['VALUE'] > 0) {
						$displayPropPreviewPicture = CFile::GetFileArray($arOffer['PROPERTIES']['MORE_PHOTOS']['VALUE']);
					}

					include('card.php');
				}

			} else {
				include('card.php');
			}

		} // foreach ($arResult['ITEMS'] as $key => $arItem)

	} else {

		$displayPropValue = '';
		$displayPropValueCode = '';
		$displayPropPreviewPicture = null;

		foreach ($arResult['ITEMS'] as $key => $arItem) {
			$this->AddEditAction($arItem['ID'], $arItem['EDIT_LINK'], $strElementEdit);
			$this->AddDeleteAction($arItem['ID'], $arItem['DELETE_LINK'], $strElementDelete, $arElementDeleteParams);

			include('card.php');

		} // foreach ($arResult['ITEMS'] as $key => $arItem)

	}


?>
</div></div></div>
<script type="text/javascript">
BX.message({
	BTN_MESSAGE_BASKET_REDIRECT: '<? echo GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_BASKET_REDIRECT'); ?>',
	BASKET_URL: '<? echo $arParams["BASKET_URL"]; ?>',
	ADD_TO_BASKET_OK: '<? echo GetMessageJS('ADD_TO_BASKET_OK'); ?>',
	TITLE_ERROR: '<? echo GetMessageJS('CT_BCS_CATALOG_TITLE_ERROR') ?>',
	TITLE_BASKET_PROPS: '<? echo GetMessageJS('CT_BCS_CATALOG_TITLE_BASKET_PROPS') ?>',
	TITLE_SUCCESSFUL: '<? echo GetMessageJS('ADD_TO_BASKET_OK'); ?>',
	BASKET_UNKNOWN_ERROR: '<? echo GetMessageJS('CT_BCS_CATALOG_BASKET_UNKNOWN_ERROR') ?>',
	BTN_MESSAGE_SEND_PROPS: '<? echo GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_SEND_PROPS'); ?>',
	BTN_MESSAGE_CLOSE: '<? echo GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_CLOSE') ?>',
	BTN_MESSAGE_CLOSE_POPUP: '<? echo GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_CLOSE_POPUP'); ?>',
	COMPARE_MESSAGE_OK: '<? echo GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_OK') ?>',
	COMPARE_UNKNOWN_ERROR: '<? echo GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_UNKNOWN_ERROR') ?>',
	COMPARE_TITLE: '<? echo GetMessageJS('CT_BCS_CATALOG_MESS_COMPARE_TITLE') ?>',
	BTN_MESSAGE_COMPARE_REDIRECT: '<? echo GetMessageJS('CT_BCS_CATALOG_BTN_MESSAGE_COMPARE_REDIRECT') ?>',
	SITE_ID: '<? echo SITE_ID; ?>'
});
</script>

<?php

	if ($arParams["DISPLAY_BOTTOM_PAGER"]){
		?><?php echo $arResult["NAV_STRING"]; ?><?php
	}
} // if (!empty($arResult['ITEMS']))

if(!array_key_exists('PAGEN_1', $_GET)) {
	$pageHasBotSeoText = $APPLICATION->IncludeComponent("trinet.seo_text:seo_text", "", Array(
			"CACHE_TIME" => "3600",
			"CACHE_TYPE" => "A",
			"COMPONENT_TEMPLATE" => ".default",
			"SET_META" => "Y",
			"TYPE" => "BOT_TEXT"
	), $component);
}

//__(${$arParams['FILTER_NAME']});
if (($arResult["~UF_DESC_BOTTOM"] != '') && !$pageHasBotSeoText && ($arResult['NAV_RESULT']->PAGEN == 1) && !$arResult['NAV_RESULT']->NavShowAll && (count(${$arParams['FILTER_NAME']}) == 0)) {?>
	<div class="bx-section-desc">
		<?=str_replace('#MAIN_PHONE#', MAIN_PHONE_HTML, $arResult["~UF_DESC_BOTTOM"])?>
	</div>
<?php
}
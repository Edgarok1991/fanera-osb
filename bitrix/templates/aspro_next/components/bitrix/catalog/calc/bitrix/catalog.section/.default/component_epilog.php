<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true)die();
/** @var array $templateData */
/** @var @global CMain $APPLICATION */
use Bitrix\Main\Loader;
global $APPLICATION;

// \\\\\\\\\\\\\\\\\\
if ($arParams['_NO_CATALOG'] == 'Y') {
	$SECTION_ID = $arParams['_NO_CATALOG_SECTION_ID'];
	$ipropValues = new Bitrix\Iblock\InheritedProperty\SectionValues($arParams["IBLOCK_ID"], $SECTION_ID);
	$arResult["IPROPERTY_VALUES"] = $ipropValues->getValues();
} else {
	$SECTION_ID = $arResult["ID"];
}

$arPaths = array();
$rsPath = CIBlockSection::GetNavChain($arParams["IBLOCK_ID"], $SECTION_ID);
$rsPath->SetUrlTemplates("", $arParams["SECTION_URL"]);
while($arPath = $rsPath->GetNext())
{
	$arPaths[$arPath['ID']] = $arPath;
	$secIds[] = $arPath['ID'];
}

$resSections = CIBlockSection::GetList(
	array('DEPTH_LEVEL' => 'ASC'),
	array('IBLOCK_ID' => $arParams['IBLOCK_ID'], 'ID' => $secIds),
	false,
	array('UF_HEADER', 'UF_WORK_URL', 'UF_HEADER_TITLE')
);
while ($arSection = $resSections->Fetch()) {
	$header = $arSection['UF_HEADER'];
	$work_url = $arSection['UF_WORK_URL'];
	$header_title = $arSection['UF_HEADER_TITLE'];
	$APPLICATION->AddChainItem(
		$arPaths[$arSection['ID']]["NAME"],
		($arSection['UF_WORK_URL'] != '' ? $arSection['UF_WORK_URL'] : $arPaths[$arSection['ID']]["~SECTION_PAGE_URL"] )
	);
}
$arSection['UF_HEADER'] = $header; // сохранено для установки заголовка страницы ниже
$arSection['UF_HEADER_TITLE'] = $header_title; // сохранено для установки атрибута title заголовка страницы ниже
$arSection['UF_WORK_URL'] = $work_url; // сохранено для установки атрибута cannonical

if (!empty($arParams["FILTER_NAME"]) && preg_match("/^[A-Za-z_][A-Za-z01-9_]*$/", $arParams["FILTER_NAME"])){
	global ${$arParams["FILTER_NAME"]};
}

if (is_array(${$arParams['FILTER_NAME']}) && count(${$arParams['FILTER_NAME']}) > 0 && ($arParams['_NO_CATALOG'] != 'Y') ) {
	CTrinetSeoFilter::prepareMetaTagsBySeoFilter($arResult["NAME"]);
	CTrinetSeoFilter::setMetaTagsBySeoFilter();
	if (isset($_SERVER['ORIGINAL_REQUEST_URL'])) {
		$APPLICATION->SetPageProperty('canonical', "https://" . SITE_SERVER_NAME . $_SERVER['ORIGINAL_REQUEST_URL']);
	}
	global $lagan_desc;
	$lagan_desc = $APPLICATION->GetPageProperty('description');

} else {

	// Header
	$pageTitle = \Bitrix\Main\Type\Collection::firstNotEmpty(
		$arSection, 'UF_HEADER'
		,$arResult["IPROPERTY_VALUES"], "SECTION_PAGE_TITLE"
	);
	if ($pageTitle != "")
		$APPLICATION->SetTitle($pageTitle, $arTitleOptions);
	elseif(isset($arResult["NAME"]))
		$APPLICATION->SetTitle($arResult["NAME"], $arTitleOptions);

	// атрибут title тэга h1
	if ($arSection['UF_HEADER_TITLE'] != '') {
		$APPLICATION->SetPageProperty("header_title", ' title="' . $arSection['UF_HEADER_TITLE'] . '"');
	}

	// Title
	$browserTitle = \Bitrix\Main\Type\Collection::firstNotEmpty($arResult, $arParams["BROWSER_TITLE"],$arResult["IPROPERTY_VALUES"], "SECTION_META_TITLE");
	if (is_array($browserTitle)){$APPLICATION->SetPageProperty("title", implode(" ", $browserTitle), $arTitleOptions);}
	elseif ($browserTitle != ""){$APPLICATION->SetPageProperty("title", $browserTitle . (( (integer)$_GET['PAGEN_1'] > 1) ? " | Часть " . $_GET['PAGEN_1'] : ""), $arTitleOptions);}

//	// Meta-keywords
//	$metaKeywords = \Bitrix\Main\Type\Collection::firstNotEmpty(
//		$arResult, $arParams["META_KEYWORDS"]
//		,$arResult["IPROPERTY_VALUES"], "SECTION_META_KEYWORDS"
//	);
//	if (is_array($metaKeywords))
//		$APPLICATION->SetPageProperty("keywords", implode(" ", $metaKeywords), $arTitleOptions);
//	elseif ($metaKeywords != "")
//		$APPLICATION->SetPageProperty("keywords", $metaKeywords, $arTitleOptions);

	// Meta-description
	$metaDescription = \Bitrix\Main\Type\Collection::firstNotEmpty($arResult, $arParams["META_DESCRIPTION"],$arResult["IPROPERTY_VALUES"], "SECTION_META_DESCRIPTION");
	if (is_array($metaDescription)) {
		$APPLICATION->SetPageProperty("description", str_replace('#MAIN_PHONE#', MAIN_PHONE, implode(" ", $metaDescription)), $arTitleOptions);
	} elseif ($metaDescription != "") {
		$APPLICATION->SetPageProperty("description", str_replace('#MAIN_PHONE#', MAIN_PHONE, $metaDescription), $arTitleOptions);
	}

	if ($arSection['UF_WORK_URL'] != "") {
		$APPLICATION->SetPageProperty('canonical', "https://" . SITE_SERVER_NAME . $arSection['UF_WORK_URL']);
	}

}
// //////////////////

if (isset($templateData['TEMPLATE_THEME']))
{
	$APPLICATION->SetAdditionalCSS($templateData['TEMPLATE_THEME']);
}
if (isset($templateData['TEMPLATE_LIBRARY']) && !empty($templateData['TEMPLATE_LIBRARY']))
{
	$loadCurrency = false;
	if (!empty($templateData['CURRENCIES']))
		$loadCurrency = Loader::includeModule('currency');
	CJSCore::Init($templateData['TEMPLATE_LIBRARY']);
	if ($loadCurrency)
	{
?>
	<script type="text/javascript">
		BX.Currency.setCurrencies(<? echo $templateData['CURRENCIES']; ?>);
	</script>
<?php
	}
}


// быстрый заказ
$APPLICATION->IncludeComponent(
	"artmix:catalog.buyoneclick",
	"",
	Array(
		"BUYER_TYPE_ID" => "1",
		"CACHE_TIME" => "36000000",
		"CACHE_TYPE" => "A",
		"COMMENTS" => "Быстрый заказ. Имя: #NAME#, телефон: #PHONE#",
		"CURRENCY_ID" => "",
		"FIELDS" => array("NAME","PHONE","USER_DESCRIPTION"),
		"IBLOCK_ID" => "1",
		"IBLOCK_TYPE" => "catalog",
		"INCLUDE_PRIMARY_JS" => "Y",
		"LOCATION_ID" => "",
		"LOGOUT_CREATED_USER" => "Y",
		"OFFERS_CART_PROPERTIES" => array(),
		"ORDER_SITE_ID" => "s1",
		"PAY_SYSTEM_ID" => "1",
		"PRICE_ID" => "1",
		"PRODUCT_ID" => "",
		"PRODUCT_PROPERTIES" => array(),
		"REQUIRED_FIELDS" => array("NAME","PHONE"),
		"SEND_MAIL_ARTMIX_BUY_ONE_CLICK_SALE_NEW_ORDER" => "Y",
		"SEND_MAIL_SALE_NEW_ORDER" => "N",
		"SHOW_USER_AGREE_BLOCK" => "Y",
		"SUCCESS_MESSAGE" => "<div class=\"ax-buyoneclick-form-msg-success-row\">Заказ №#ORDER_ID# успешно создан.</div>",
		"USER_AGREE_ERROR_MESSAGE" => "<div class=\"ax-buyoneclick-form-msg-error-row js-ax-buyoneclick-form-user-agree-msg-error-row\">Мы не можем принять заказ без вашего согласия на обработку персональных данных.</div>",
		"USER_AGREE_LABEL_TEXT" => "Даю согласие на обработку моих персональных данных",
		"USER_AGREE_LINK" => "/privacy_policy/",
		"USER_AGREE_TEXT" => "Ставя отметку, я соглашаюсь на обработку персональных данных в соответствии с законом № 152-ФЗ «О персональных данных» от 27.07.2006 и принимаю условия <a href=\"#USER_AGREE_LINK#\" title=\"\" target=\"_blank\">Пользовательского соглашения</a>",
		"USE_MODERN_ORDER_CREATE" => "Y",
		"WINDOW_TYPE" => "P"
	)
);


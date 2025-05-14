<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

use Bitrix\Highloadblock\HighloadBlockTable as HLBT;

CModule::IncludeModule("iblock");
CModule::IncludeModule("catalog");
CModule::IncludeModule("highloadblock");

//Функцию получения экземпляра класса для работы с xайлоад блоком:
function GetEntityDataClassByTable($HlBlockTableName)
{
    $hlblock = HLBT::getList(["filter" => ["TABLE_NAME" => $HlBlockTableName]])->fetch();
    $entity = HLBT::compileEntity($hlblock);
    $entity_data_class = $entity->getDataClass();

    return $entity_data_class;
}

//if (empty($_POST["big_form"])) {
if (!$USER->isAdmin() && false) { // старый расчёт

	$id = 0;
	if (intval($_POST["depth"]) >= 3 && intval($_POST["depth"]) <= 11) {
		$id = 1607;
	} elseif (intval($_POST["depth"]) >= 12 && intval($_POST["depth"]) <= 24) {
		$id = 1608;
	} elseif (intval($_POST["depth"]) >= 25 && intval($_POST["depth"]) <= 40) {
		$id = 1609;
	}
	
	$arItem = CIBlockElement::GetList(
		[],
		[
			//'IBLOCK_ID' => $_POST["iblock_id"],
			'IBLOCK_ID' => 29,
			'ID' => $id,
		],
		false,
		false,
		["ID", "NAME", "CATALOG_GROUP_1"])->Fetch();
	
	$curValue = (intval($_POST["width"]) + intval($_POST["length"])) * intval($_POST["detail_quantity"]) / 1000;
	$curValue = ceil($curValue);
	
	$curPrice = 0;
	if (isset($arItem["CATALOG_PRICE_1"])) {
		//$curPrice = intval($arItem["CATALOG_PRICE_1"]) * $curValue;
		$curPrice = intval($arItem["CATALOG_PRICE_1"] * $curValue);
	}
	
	$output = array_merge(['iblock_id' => 29, "curValue" => $curValue, "curPrice" => $curPrice, 'calculated'=> 'Итого: '.$curPrice.' руб.'], $arItem);
	
	echo json_encode($output);
	
	/*
	На вход подаются такие параметры
	length	
	width	
	depth	
	detail_quantity	
	
	$out = array(
		'item'=>'820',//id товара, который надо будет добавить в корзину по кнопке
		'calculated'=>'9 руб.',// то что выводить в качестве результата расчета
	);
	
	echo json_encode($out);
	*/

//} elseif ($_POST["big_form"] == 1) {
} else {

	$id = 0;
	$items_in_width = 0;
	$items_in_length = 0;
	$width = 0;
	$length = 0;
	$curPrice = 0;
	$price = 0;
	$quantity = empty($_POST["big_form"]) ? $_POST["detail_quantity"] : $_POST["quantity"];
	
	// выцепляем цену элемента распила - товар - услуга
	// RASPILTOLSHCHINA 703
	/*
	if (intval($_POST["depth"]) == 9) {
		$id = 2575;
	} elseif (intval($_POST["depth"]) == 10) {
		$id = 2576;
	}
	*/
	
	$arItem = CIBlockElement::GetList(
		[],
		[
			//'IBLOCK_ID' => $_POST["iblock_id"],
			'IBLOCK_ID' => 29,
			//'ID' => $id,
			"PROPERTY_RASPILTOLSHCHINA" => $_POST["depth"],
		],
		false,
		false,
		["ID", "NAME", "CATALOG_GROUP_1", "PROPERTY_RASPILTOLSHCHINA"])
	->Fetch();
	$id = $arItem["ID"];
	$ar_res = CPrice::GetBasePrice($id);
	$price = $ar_res["PRICE"];
	
	// достаём параметры варианта распила и формата листа
	if (empty($_POST["big_form"])) {
		$items_in_width = 1;
		$items_in_length = 1;
		$width = $_POST["width"];
		$length = $_POST["length"];
	} else {
		$entity_data_class = GetEntityDataClassByTable("b_hlbd_variantraspila");
		$arData = $entity_data_class::getList(
			array(
				'select' => array('ID', 'UF_NAME', 'UF_LENGTH', 'UF_WIDTH', 'UF_FILE', 'UF_SAWED_DIMENSIONS', 'UF_XML_ID'),
				'order' => array('UF_SORT' => 'ASC'),
				'filter' => ["=UF_XML_ID" => $_POST["sawed-variant"]]
			)
		)->fetchAll();
		if (count($arData) > 1) echo json_encode(["error" => 10]);
		foreach ($arData as $key => $arHlEl) {
			$items_in_width = $arHlEl["UF_WIDTH"];
			$items_in_length = $arHlEl["UF_LENGTH"];
			break;
		}
		
		$entity_data_class = GetEntityDataClassByTable("b_hlbd_dimensions");
		$arData = $entity_data_class::getList(
			array(
				'select' => array('ID', 'UF_NAME', 'UF_LENGTH', 'UF_WIDTH', 'UF_XML_ID'),
				'order' => array('UF_SORT' => 'ASC'),
				'filter' => ["=UF_XML_ID" => $_POST["dimensions"]]
			)
		)->fetchAll();
		if (count($arData) > 1) echo json_encode(["error" => 20]);
		foreach ($arData as $key => $arHlEl) {
			$width = $arHlEl["UF_WIDTH"];
			$length = $arHlEl["UF_LENGTH"];
			break;
		}
	}
	
	// посчитаем стоимость = цена за пог.м. * округлённую длину полупериметра всех отрезков на всех листах
	$width /= $items_in_width;
	$length /= $items_in_length;
	$curValue = ($width + $length) * $items_in_width * $items_in_length * intval($quantity) / 1000;
	$curValue = ceil($curValue);

	if (isset($price)) {
		$curPrice = intval($price * $curValue);
	}
	
	// готовим и отправляем результат
	if (!empty($arItem) && is_array($arItem)) {
		$output = array_merge(['iblock_id' => 29, "curValue" => $curValue, "curPrice" => $curPrice, 'calculated'=> 'Итого: '.$curPrice.' руб.', 'base_price' => $price], $arItem);
	} else {
		$output = ["not_in_list" => 1];
	}
	echo json_encode($output);
}
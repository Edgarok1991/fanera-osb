<?
require($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

CModule::IncludeModule("iblock");
CModule::IncludeModule("catalog");

$arItem = CIBlockElement::GetList(
    [],
    [
        //'IBLOCK_ID' => $_POST["iblock_id"],
        'IBLOCK_ID' => 28,
        "PROPERTY_SAWED_DIMENSIONS" => $_POST["dimensions"],
        "PROPERTY_SAWED_DEPTH" => $_POST["depth-range"],
        "PROPERTY_SAWED_VARIANT" => $_POST["sawed-variant"]
    ],
    false,
    false,
    ["ID", "NAME", "CATALOG_GROUP_1"])->Fetch();

echo json_encode($arItem);

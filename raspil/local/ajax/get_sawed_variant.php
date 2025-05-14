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

$entity_data_class = GetEntityDataClassByTable($_POST["hlb_variant_input"]);
$arData = $entity_data_class::getList(
    array(
        'select' => array('ID', 'UF_NAME', 'UF_FILE', 'UF_SAWED_DIMENSIONS', 'UF_XML_ID'),
        'order' => array('UF_SORT' => 'ASC'),
        'filter' => ["=UF_SAWED_DIMENSIONS" => $_POST["dimensions_id"]]
    )
)->fetchAll();

$iSelected = 1;
foreach ($arData as $key => $arHlEl) {
    $arVariants["SAWED_VARIANT"][$arHlEl["UF_XML_ID"]] = ["NAME" => $arHlEl["UF_NAME"], "PICTURE_SRC" => CFile::GetPath($arHlEl["UF_FILE"])];
    if ($arHlEl["UF_XML_ID"] == $_POST["selected_variant"])
        $iSelected = $key + 1;
}
?>
<div id="sawed-variant">
    <div>
    <?
        $i = 0;
        foreach ($arVariants["SAWED_VARIANT"] as $propKey => $arPropValue) {
            $i++;?>
            <div class="sawed-variant-container<?=($i == $iSelected)?" selected":""?>" data-value="<?=$propKey?>">
                <div class="sawed-variant-picture"><img src="<?=$arPropValue["PICTURE_SRC"]?>"></div>
                <div class="sawed-variant-name"><?=$arPropValue["NAME"]?></div>
            </div>
            <?if ($i % 4 === 0 && $i < count($arVariants["SAWED_VARIANT"])) echo "</div><div>";
        }?>
    </div>
</div>
<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;
use Corsik\YaDelivery\Table\ZonesTable;

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

global $APPLICATION;

Loader::includeModule('corsik.yadelivery');
$ID = $APPLICATION->UnJSEscape($_GET['ID']);
$queryObject = ZonesTable::getById($ID)->fetch();
print_r(Json::encode($queryObject['COORDINATES']));

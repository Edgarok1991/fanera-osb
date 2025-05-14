<?php

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;
use Bitrix\Main\Application;
use Bitrix\Main\Text\Encoding;
use Corsik\YaDelivery\Location;

require_once($_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_before.php");

Loader::includeModule('corsik.yadelivery');

$request = Application::getInstance()->getContext()->getRequest();
$post = $request->getPostList()->toArray();

if (LANG_CHARSET == 'windows-1251')
    $post = Encoding::convertEncoding($post, 'utf-8', LANG_CHARSET);

$location = new Location();
$arResult = $location->getLocation($post);

print Json::encode($arResult);
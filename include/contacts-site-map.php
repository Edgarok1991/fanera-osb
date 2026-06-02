<?
if(!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) die();

// Новые координаты (меняйте здесь)
$lat = 55.7537;  // широта
$lon = 37.6213;  // долгота
$zoom = 15;      // масштаб
$placemarkText = "Наша фирма";

// Собираем MAP_DATA вручную (без сериализации)
$mapData = array(
    "yandex_lat" => $lat,
    "yandex_lon" => $lon,
    "yandex_scale" => $zoom,
    "PLACEMARKS" => array(
        array(
            "LON" => $lon,
            "LAT" => $lat,
            "TEXT" => $placemarkText,
        )
    )
);

// Сериализуем
$serializedMapData = serialize($mapData);
?>

<?$APPLICATION->IncludeComponent(
	"bitrix:map.yandex.view",
	".default",
	array(
		"INIT_MAP_TYPE" => "MAP",
		"MAP_DATA" => $serializedMapData,
		"MAP_WIDTH" => "100%",
		"MAP_HEIGHT" => "500",
		"CONTROLS" => array("ZOOM", "TYPECONTROL", "SCALELINE"),
		"OPTIONS" => array("ENABLE_DBLCLICK_ZOOM", "ENABLE_DRAGGING"),
		"MAP_ID" => "",
		"COMPONENT_TEMPLATE" => ".default",
		"USE_REGION_DATA" => "Y"
	),
	false
);
?>
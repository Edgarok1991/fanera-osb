<?php

IncludeModuleLangFile(__FILE__);
$res = $DB->Query("SHOW TABLES LIKE 'vampirus_yandexkassa_new'");
if ($res->SelectedRowsCount() && $APPLICATION->GetGroupRight("vampirus.yandexkassa") != "D") {
	$dataNew = $DB->Query("SELECT count(*) as total FROM vampirus_yandexkassa_new WHERE status!='pending'")->Fetch();
	if ( $dataNew['total']) {
		$aMenu = array(
			"parent_menu" => "global_menu_store",
			"section"     => "vampirus_yandexkassa",
			"sort"        => 100,
			"text"        => GetMessage("VAMPIRUS.YANDEXKASSA_MENU_TITLE"),
			"title"       => GetMessage("VAMPIRUS.YANDEXKASSA_MENU_TITLE"),
			"icon"        => "vampirus_yookassa_menu_icon",
			"page_icon"   => "vampirus_yookassa_menu_icon",
			"url"         => "vampirus_yandexkassa_new.php?lang=" . LANGUAGE_ID,
			"items_id"    => "menu_vampirus_yandexkassa",
			'items'       => array(),
			"more_url"    => ["vampirus_yandexkassa_transaction.php",]
		);
		return $aMenu;
	}
}

return false;

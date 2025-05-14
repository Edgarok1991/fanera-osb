<?
namespace Arturgolubev\Orderletters\Admin;

use \Bitrix\Main\Loader;

class SettingsHelper {
	// const MODULE_ID = 'arturgolubev.ozon';
	
	/* tests */
	static function agentsLetterStart(){
		// $testOrderID = 220;
		
		if($testOrderID > 0)
		{
			echo '<pre>send order '; print_r($testOrderID); echo '</pre>';
			
			Loader::includeModule('iblock');
			Loader::includeModule('sale');
			Loader::includeModule('catalog');

			$saleMail = \COption::GetOptionString("sale", "order_email");
			$serverName = \COption::GetOptionString("main", "server_name");
			
			$order = \Bitrix\Sale\Order::load($testOrderID);
			
			$propertyCollection = $order->getPropertyCollection();
			$ar = $propertyCollection->getArray();
			
			foreach($ar["properties"] as $arProp)
			{
				if($arProp["IS_PAYER"] == "Y")
					$fio = $arProp["VALUE"];
				
				if($arProp["IS_EMAIL"] == "Y")
					$email = $arProp["VALUE"];
			}
			
			$arEventFields = array(
				"ORDER_USER" => $fio,
				"SALE_EMAIL" => $saleMail,
				"EMAIL" => $email,
				"ORDER_ID" => $testOrderID,
				"SERVER_NAME" => $serverName,
				"PRICE" => \CCurrencyLang::CurrencyFormat($order->getPrice(), "RUB", true),
				"ORDER_DATE" => $order->getDateInsert(),
				"NO_FIRST_SEND" => "Y",
			);
			
			\CEvent::Send("SALE_NEW_ORDER", $order->getField("LID"), $arEventFields);
		}
	}
}
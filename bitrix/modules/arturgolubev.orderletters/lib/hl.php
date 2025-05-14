<?
namespace Arturgolubev\Orderletters; //1.0.0

class Hl {
	static function getPropValueField($arProperty, $value, $field = 'UF_NAME'){
		$result = '';
		
		// echo '<pre>'; print_r($arProperty); echo '</pre>';
		// echo '<pre>'; print_r($value); echo '</pre>';
		
		if($value && $arProperty["USER_TYPE_SETTINGS"]["TABLE_NAME"] && \CModule::IncludeModule('highloadblock')){
			$hlblockDB = \Bitrix\Highloadblock\HighloadBlockTable::getList(
				array("filter" => array(
					'TABLE_NAME' => $arProperty["USER_TYPE_SETTINGS"]["TABLE_NAME"]
				))
			);
			if($hlblock = $hlblockDB->fetch()){	
				$entity = \Bitrix\Highloadblock\HighloadBlockTable::compileEntity($hlblock);
				$entity_data_class = $entity->getDataClass();
				
				$res = $entity_data_class::getList(array('filter'=>array('UF_XML_ID' => $value)));
				if($item = $res->fetch()){
					$result = $item[$field];
				}
			}
		}
		
		return $result;
	}
}
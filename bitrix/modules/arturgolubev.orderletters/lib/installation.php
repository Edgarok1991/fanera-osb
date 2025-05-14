<?
if (!class_exists('agInstaHelperOrderletters')){
	class agInstaHelperOrderletters {
		const MODULE_ID = 'arturgolubev.orderletters';
		
		static function IncludeAdminFile($m, $p){
			global $APPLICATION, $DOCUMENT_ROOT;
			$APPLICATION->IncludeAdminFile($m, $DOCUMENT_ROOT.$p);
		}
		
		static function addGadgetToDesctop($gadget_id){
			if(!defined("NO_INSTALL_MWATCHER") && class_exists('CUserOptions')){
				$desctops = \CUserOptions::GetOption('intranet', '~gadgets_admin_index', false, false);
				if(is_array($desctops) && !empty($desctops[0])){
					$skip = 0;
					foreach($desctops[0]['GADGETS'] as $gid => $gsett){
						if(strstr($gid, $gadget_id)) $skip = 1;
					}
					
					if(!$skip){
						foreach($desctops[0]['GADGETS'] as $gid => $gsett){
							if($gsett['COLUMN'] == 0){
								$desctops[0]['GADGETS'][$gid]['ROW']++;
							}
						}
						
						$gid_new = $gadget_id."@".rand();
						$desctops[0]['GADGETS'][$gid_new] = array('COLUMN' => 0, 'ROW' => 0);
						
						\CUserOptions::SetOption('intranet', '~gadgets_admin_index', $desctops, false, false);
					}
				}
			}
		}
		
		static function checkEmailEvents(){
			IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/".self::MODULE_ID."/installation.php");
			
			$EVENT_NAME = "SALE_AGCHANGE_ORDER";
			$EVENT_ID = 0;
			$MESSAGE_ID = 0;

			$arFilter = array(
				"TYPE_ID" => $EVENT_NAME,
			);
			$rsET = CEventType::GetList($arFilter);
			while ($arET = $rsET->Fetch())
			{
				$EVENT_ID = $arET["ID"];
			}

			if(!$EVENT_ID){
				$et = new CEventType;
				$EVENT_ID = $et->Add(array(
					"LID" => "ru",
					"EVENT_NAME" => $EVENT_NAME,
					"NAME" => GetMessage("ARTURGOLUBEV_ORDERLETTERS_ORDER_CHANGE_EVENT_NAME"),
					"DESCRIPTION" => GetMessage("ARTURGOLUBEV_ORDERLETTERS_ORDER_CHANGE_EVENT_DESCRIPTION")
				));
			}

			if($EVENT_ID)
			{
				$rsMess = CEventMessage::GetList($by="site_id", $order="desc", $arFilter);

				while($arMess = $rsMess->GetNext())
				{
					$MESSAGE_ID = $arMess["ID"];
				}
				
				if(!$MESSAGE_ID){
					$em = new CEventMEssage;

					$lids = array();
					$rsSites = CSite::GetList($by="sort", $order="asc", Array());
					while($arRes = $rsSites->Fetch())
					{
						$lids[] = $arRes["LID"];
					}

					$arFields = array(
						'ACTIVE' =>  'Y',
						'EVENT_NAME' => $EVENT_NAME,
						'LID' => $lids,
						'EMAIL_FROM' => '#SALE_EMAIL#',
						'EMAIL_TO' => '#EMAIL#',
						'SUBJECT' => GetMessage("ARTURGOLUBEV_ORDERLETTERS_ORDER_CHANGE_EVENT_SUBJ"),
						'MESSAGE' => GetMessage("ARTURGOLUBEV_ORDERLETTERS_ORDER_CHANGE_EVENT_MESSAGE"),
						'BODY_TYPE' => "html",
					);

					$MESSAGE_ID = $em->Add($arFields);
				}
			}
		}
	}
}
?>
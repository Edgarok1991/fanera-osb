<?
use \Bitrix\Main\Loader;
use \Bitrix\Main\Localization\Loc;

use \Arturgolubev\Orderletters\Settings;
use \Arturgolubev\Orderletters\Unitools as UTools;
use \Arturgolubev\Orderletters\Admin\SettingsHelper as SHelper;

$module_id = 'arturgolubev.orderletters';
$module_name = str_replace('.', '_', $module_id);

if(!Loader::includeModule($module_id)){
	include 'autoload.php';
}

include_once $_SERVER['DOCUMENT_ROOT'].'/bitrix/modules/arturgolubev.orderletters/lib/installation.php';

IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/main/options.php");
IncludeModuleLangFile($_SERVER["DOCUMENT_ROOT"]."/bitrix/modules/".$module_id."/options.php");

CJSCore::Init(["jquery"]);

global $USER, $APPLICATION;
if (!$USER->IsAdmin()) return;

if($_GET['dev']){
	$aMenu = [];
	$aMenu[] = [
		"TEXT"=>Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_DEBUG_VIEW_DB"),
		"LINK"=>"/bitrix/admin/perfmon_table.php?PAGEN_1=1&SIZEN_1=20&lang=".LANGUAGE_ID."&table_name=b_event&by=ID&order=desc",
		"TITLE"=>Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_DEBUG_VIEW_DB"),
		"LINK_PARAM"=>" target='_blank'",
	];
	$context = new CAdminContextMenu($aMenu);
	$context->Show();
}

if(!Loader::includeModule("iblock")) return;

agInstaHelperOrderletters::checkEmailEvents();

$siteList = Settings::getSites();

$arTabs = [];
$arOptions = [
	"help" => []
];

if(!function_exists('getPersonTypeList')){
	function getPersonTypeList($siteId){
		$person = [];
		if(Loader::includeModule("sale")){
			$db_ptype = \CSalePersonType::GetList(["SORT" => "ASC"], ["LID"=>$siteId]);
			while ($ptype = $db_ptype->Fetch()){
				$person[] = $ptype["ID"];
			}
		}
		
		$items = [];
		if(count($person)){
			$filter = ["ACTIVE"=>"Y", "PERSON_TYPE_ID" => $person];
			$db_props = \CSaleOrderProps::GetList(["SORT" => "ASC", "NAME" => "ASC"], $filter, false, false, []);
			while ($props = $db_props->Fetch()){
				if(!$props["CODE"]) continue;
				
				$items[$props["CODE"]] = $props["NAME"].' ['.$props["CODE"].']';
			}
		}
		
		return $items;
	}
}

$arBasketColVariants = [
	"" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_NO"),
	"NUM" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_NUM"),
	"ID" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_ID"),
	"NAME" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_NAME"),
	"IMAGE" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_IMAGE"),
	"IMAGE_NAME" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_IMAGE_NAME"),
	"QUANTITY" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_QUANTITY"),
	"PRICE" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_PRICE"),
	"PRICE_FORMATED" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_PRICE_FORMAT"),
	"SUM" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_SUM"),
	"SUM_FORMATED" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_SUM_FORMAT"),
	"PROPERTY" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_VARIANT_PROPERTY"),
];

foreach($siteList as $arSite){
	$optionKey = "setting_".$arSite["ID"];
	
	$arTabs[] = ["DIV" => "site_setting_".$arSite["ID"], "TAB" => $arSite["NAME"].' ['.$arSite["ID"].']', "TITLE" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_SITE_SETTING").' "'.$arSite["NAME"].'" ['.$arSite["ID"].']', "OPTIONS"=>$optionKey, "SID" => $arSite["ID"]];
	
	$arOptions[$optionKey] = [];
	$arOptions[$optionKey][] = ["https_mode_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_HTTPS_MODE"), "", ["checkbox"]];
	
	$arOptions[$optionKey][] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_ORDER_CHANGE_PARAMS");	
	$arOptions[$optionKey][] = ["send_change_basket_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_SEND_CHANGE_BASKET"), "", ["checkbox"]];
	$arOptions[$optionKey][] = ["send_change_delivery_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_SEND_CHANGE_DELIVERY"), "", ["checkbox"]];
	
	/* $arOptions[$optionKey][] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATE_LISTS");	
	
	$arOptions[$optionKey][] = ["text", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_NEW_ORDER_TEMPLATES_LIST"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_NEW_ORDER&find_lid=".$arSite["ID"]]), ["statictext"]];
	$arOptions[$optionKey][] = ["text", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_CANCEL_ORDER_TEMPLATES_LIST"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_ORDER_CANCEL&find_lid=".$arSite["ID"]]), ["statictext"]];
	$arOptions[$optionKey][] = ["text", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PAID_ORDER_TEMPLATES_LIST"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_ORDER_PAID&find_lid=".$arSite["ID"]]), ["statictext"]];
	$arOptions[$optionKey][] = ["text", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STATUS_ORDER_TEMPLATES_LIST"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_event_type=SALE_STATUS_CHANGED&find_lid=".$arSite["ID"]]), ["statictext"]];
	
	$rsMess = CEventMessage::GetList($by="site_id", $order="desc", ["TYPE_ID" => "NEW_ONE_CLICK_BUY", "LID" => $arSite["ID"]]);
	if($arMess = $rsMess->GetNext()){
		$arOptions[$optionKey][] = ["text", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_ASPRO_ONECLICK_TEMPLATES_LIST"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_event_type=NEW_ONE_CLICK_BUY&find_lid=".$arSite["ID"]]), ["statictext"]];
	} */
	
	if(Loader::includeModule("sale")){
		$arSalePropertyList = getPersonTypeList($arSite["ID"]);
		$arOptions[$optionKey][] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_ORDERPROP");
		$arOptions[$optionKey][] = ["prop_userlist_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PROP_USERLIST"), "", ["multiselectbox", $arSalePropertyList]];
	}
	
	$arOptions[$optionKey][] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_TABLE_PARAMS");
	$arOptions[$optionKey][] = ["basket_column_count_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_COUNT"), "7", ["text"]];
	$arOptions[$optionKey][] = ["show_basketprop_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_PROP_SHOW"), "", ["checkbox"]];
	$arOptions[$optionKey][] = ["delivery_basket_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_DELIVERY"), "", ["checkbox"]];
	$arOptions[$optionKey][] = ["table_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_TABLE_STYLE"), "", ["text"]];
	$arOptions[$optionKey][] = ["cell_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_CELL_STYLE"), "", ["text"]];
	$arOptions[$optionKey][] = ["image_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_IMAGE_STYLE"), "", ["text"]];
	
	$arOptions[$optionKey][] = Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_DOP_TABLE_PARAMS");
	$arOptions[$optionKey][] = ["use_basket_dop_table_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_DOPBASKET_USE"), "", ["checkbox"], false, Loc::getMessage('ARTURGOLUBEV_ORDERLETTERS_SAVE_TO_CONTINUE')];
	if(UTools::getSettingDB("use_basket_dop_table_".$arSite["ID"]) == 'Y'){
		$arOptions[$optionKey][] = ["doptable_basket_column_count_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_COUNT"), "4", ["text"]];
		$arOptions[$optionKey][] = ["doptable_show_basketprop_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_PROP_SHOW"), "", ["checkbox"]];
		$arOptions[$optionKey][] = ["doptable_delivery_basket_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_DELIVERY"), "", ["checkbox"]];
		$arOptions[$optionKey][] = ["doptable_table_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_TABLE_STYLE"), "", ["text"]];
		$arOptions[$optionKey][] = ["doptable_cell_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_CELL_STYLE"), "", ["text"]];
		$arOptions[$optionKey][] = ["doptable_image_style_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_IMAGE_STYLE"), "", ["text"]];
	}
		
	/* system for table */
	$column_count = IntVal(UTools::getSettingDB("basket_column_count_".$arSite["ID"], 7)) + 1;
	for($i = 1; $i<$column_count; $i++){
		$arOptions[$optionKey][] = ["bscol_name_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_NAME", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["bscol_sort_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_SORT", ["#NUM#" => $i]), "", ["text"]];
		
		$arOptions[$optionKey][] = ["bscol_field_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_FIELD", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["bscol_dop_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_DOP", ["#NUM#" => $i]), "", ["text"]];
		
		$arOptions[$optionKey][] = ["bscol_style_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_STYLE", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["bscol_align_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN", ["#NUM#" => $i]), "", ["text"]];
	}
	
	$column_count = IntVal(UTools::getSettingDB("doptable_basket_column_count_".$arSite["ID"], 4)) + 1;
	for($i = 1; $i<$column_count; $i++){
		$arOptions[$optionKey][] = ["doptable_bscol_name_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_NAME", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["doptable_bscol_sort_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_SORT", ["#NUM#" => $i]), "", ["text"]];
		
		$arOptions[$optionKey][] = ["doptable_bscol_field_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_FIELD", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["doptable_bscol_dop_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_DOP", ["#NUM#" => $i]), "", ["text"]];
		
		$arOptions[$optionKey][] = ["doptable_bscol_style_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_STYLE", ["#NUM#" => $i]), "", ["text"]];
		$arOptions[$optionKey][] = ["doptable_bscol_align_".$i."_".$arSite["ID"], Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN", ["#NUM#" => $i]), "", ["text"]];
	}
}

$arOptions["help"][] = ["help_card", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_CARD_TEXT"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_CARD_TEXT_VALUE"), ["statictext"]];
$arOptions["help"][] = ["help_install", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_INSTALL_TEXT"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_INSTALL_TEXT_VALUE"), ["statictext"]];
// $arOptions["help"][] = ["help_install_video", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_INSTALL_VIDEO_TEXT"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_INSTALL_VIDEO_TEXT_VALUE"), ["statictext"]];
// $arOptions["help"][] = ["help_faq", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FAQ_TEXT"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FAQ_TEXT_VALUE"), ["statictext"]];
$arOptions["help"][] = ["help_faq_main", Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FAQ_MAIN_TEXT"), Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_FAQ_MAIN_TEXT_VALUE"), ["statictext"]];

$arTabs[] = ["DIV" => "edit_system_help", "TAB" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_HELP_TAB_NAME"), "TITLE" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_HELP_TAB_TITLE"), "OPTIONS"=>"help"];


$tabControl = new CAdminTabControl("tabControl", $arTabs);

// ****** SaveBlock
if($REQUEST_METHOD=="POST" && strlen($Update.$Apply)>0 && check_bitrix_sessid())
{	
	foreach ($arOptions as $aOptGroup) {
		foreach ($aOptGroup as $option) {
			__AdmSettingsSaveOption($module_id, $option);
		}
	}
	
    if (strlen($Update) > 0 && strlen($_REQUEST["back_url_settings"]) > 0)
        LocalRedirect($_REQUEST["back_url_settings"]);
    else
        LocalRedirect($APPLICATION->GetCurPage() . "?mid=" . urlencode($mid) . "&lang=" . urlencode(LANGUAGE_ID) . "&back_url_settings=" . urlencode($_REQUEST["back_url_settings"]) . "&" . $tabControl->ActiveTabParam());
}

SHelper::agentsLetterStart($orderID);
?>

<?if(!Loader::includeModule($module_id)){?>
	<div class="adm-info-message-wrap adm-info-message-red">
		<div class="adm-info-message">
			<div class="adm-info-message-title"><?//=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_ALLOW_URL_FOPEN_NOT_FOUND")?></div>
			<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_DEMO_IS_EXPIRED")?>
			<div class="adm-info-message-icon"></div>
		</div>
	</div>
<?}?>

<form method="post" action="<?echo $APPLICATION->GetCurPage()?>?mid=<?=urlencode($mid)?>&amp;lang=<?=LANGUAGE_ID?>">
	<?$tabControl->Begin();?>
	
	<?foreach($arTabs as $key=>$tab):
		$tabControl->BeginNextTab();
			$settingList = $arOptions[$tab["OPTIONS"]];
			foreach ($settingList as $Option) {
				if($Option["3"]["0"] == 'statictext'){
					?>
					<tr>
						<td class="adm-detail-valign-top adm-detail-content-cell-l" width="50%">
							<?=$Option["1"]?>
						</td>
						<td class="adm-detail-content-cell-r" width="50%">
							<?=htmlspecialchars_decode($Option["2"])?>
						</td>
					</tr>
					<?
				}else{
					if(strstr($Option[0], 'bscol_')) continue;
					
					Settings::drawRow($module_id, $Option);
				}
			}
			
		if($tab["OPTIONS"] != 'help'):
			$arDefault = [
				1 => [
					"bscol_name" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BSCOL_DEFAULT_1_NAME"),
					"bscol_field" => "IMAGE_NAME",
				],
				2 => [
					"bscol_name" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BSCOL_DEFAULT_2_NAME"),
					"bscol_field" => "PRICE_FORMATED",
				],
				3 => [
					"bscol_name" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BSCOL_DEFAULT_3_NAME"),
					"bscol_field" => "QUANTITY",
				],
				4 => [
					"bscol_name" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BSCOL_DEFAULT_4_NAME"),
					"bscol_field" => "SUM_FORMATED",
				],
			];
			
			$arControllerOption = \CControllerClient::GetInstalledOptions($module_id);
			
			$arTables = [];
			$arTables[] = [
				"title" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_TABLE"),
				"columns" => IntVal(UTools::getSettingDB("basket_column_count_".$tab['SID'], 7)) + 1,
				"settings" => '',
			];
			
			if(UTools::getSettingDB("use_basket_dop_table_".$tab["SID"]) == 'Y'){
				$arTables[] = [
					"title" => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_DOP_TABLE"),
					"columns" => IntVal(UTools::getSettingDB("doptable_basket_column_count_".$tab['SID'], 4)) + 1,
					"settings" => 'doptable_',
				];
			}
		?>
			<?foreach($arTables as $tableInfo):?>
				<tr class="heading">
					<td colspan="2"><?=$tableInfo['title']?></td>
				</tr>
				<tr>
					<td colspan="2">
						<table class="columns_table" cellspacing="0" border="0" cellpadding="0">
							<tr>
								<?for($i = 1; $i<$tableInfo['columns']; $i++){?>
									<th class="bordered">
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_HEAD", ["#NUM#" => $i])?>
									</th>
								<?}?>
							</tr>
							<tr>
								<?for($i = 1; $i<$tableInfo['columns']; $i++){?>
									<td class="bordered">
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_NAME")?><br/>
										<table>
											<tr>
												<?
												$Option = [
													$tableInfo['settings']."bscol_name_".$i."_".$tab["SID"],
													"",
													$arDefault[$i]["bscol_name"],
													["text"]
												];

												Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
												?>
											</tr>
										</table><br/>
										
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_SORT")?><br/>
										<table>
											<tr>
												<?
												$Option = [
													$tableInfo['settings']."bscol_sort_".$i."_".$tab["SID"],
													"",
													$i,
													["text"]
												];								
												
												Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
												?>
											</tr>
										</table>
									</td>
								<?}?>
							</tr>
							<tr>
								<?for($i = 1; $i<$tableInfo['columns']; $i++){?>
									<td class="bordered">
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_FIELD")?><br/>
										<table>
											<tr>
												<?
												$Option = [
													$tableInfo['settings']."bscol_field_".$i."_".$tab["SID"],
													"",
													$arDefault[$i]["bscol_field"],
													["selectbox", $arBasketColVariants]
												];
												
												Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
												?>
											</tr>
										</table>
										
										<div class="dop_wrap" style="display: none;">
											<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_DOP", ["#NUM#" => $i])?><br/>
											<table>
												<tr>
													<?
													$Option = [
														$tableInfo['settings']."bscol_dop_".$i."_".$tab["SID"],
														"",
														"",
														["text"]
													];
													
													Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
													?>
												</tr>
											</table>
										</div>
									</td>
								<?}?>
							</tr>
							<tr>
								<?for($i = 1; $i<$tableInfo['columns']; $i++){?>
									<td class="bordered">
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN")?><br/>
										<table>
											<tr>
												<?
												$Option = [
													$tableInfo['settings']."bscol_align_".$i."_".$tab["SID"],
													"",
													"",
													["selectbox", [
														'left' => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN_LEFT"),
														'center' => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN_CENTER"),
														'right' => Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_ALIGN_RIGHT"),
													]]
												];
												
												Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
												?>
											</tr>
										</table>
										<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_BASKET_COLUMN_STYLE")?><br/>
										<table>
											<tr>
												<?
												$Option = [
													$tableInfo['settings']."bscol_style_".$i."_".$tab["SID"],
													"",
													"",
													["text"]
												];
												
												Settings::drawInput($Option, $arControllerOption, $Option[0], UTools::getSettingDB($Option[0], $Option[2]));
												?>
											</tr>
										</table>
									</td>
								<?}?>
							</tr>
						</table>
					</td>
				</tr>
			<?endforeach;?>
		<?
		endif;
		
	endforeach;?>
	
	<?$tabControl->Buttons();?>
		<input type="submit" name="Update" value="<?=Loc::getMessage("MAIN_SAVE")?>" title="<?=Loc::getMessage("MAIN_OPT_SAVE_TITLE")?>">
		
		<?if(strlen($_REQUEST["back_url_settings"])>0):?>
			<input type="hidden" name="back_url_settings" value="<?=htmlspecialchars($_REQUEST["back_url_settings"])?>">
		<?endif?>
		
		<?=bitrix_sessid_post();?>
	<?$tabControl->End();?>
</form>

<?
$proul = '';
if(Loader::includeModule("sale")){
	$arProps = [];
	$db_props = CSaleOrderProps::GetList(["PERSON_TYPE_ID" => "ASC", "SORT" => "ASC"], [], false, false, []);
	while($props = $db_props->Fetch()){
		if(!$props["CODE"]) continue;
		$arProps[$props["CODE"]] = $props;
	}
	
	foreach($arProps as $props){
		if($props["UTIL"] == 'Y'){
			$propS .= '<li><a href="#" onClick="copyclick(this); return false;">#OL_PROP_'.$props["CODE"].'#</a> - '.$props["NAME"].' '.Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PROP_ONLY_VALUE").'</li>';
			$propS .= '<li><a href="#" onClick="copyclick(this); return false;">#OL_PROP_'.$props["CODE"].'_FORMAT#</a> - '.$props["NAME"].' '.Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PROP_NAME_VALUE").'</li>';
		}else{
			$proul .= '<li><a href="#" onClick="copyclick(this); return false;">#OL_PROP_'.$props["CODE"].'#</a> - '.$props["NAME"].' '.Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PROP_ONLY_VALUE").'</li>';
			$proul .= '<li><a href="#" onClick="copyclick(this); return false;">#OL_PROP_'.$props["CODE"].'_FORMAT#</a> - '.$props["NAME"].' '.Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PROP_NAME_VALUE").'</li>';
		}
	}
}

?>

<div class="macros_list_table">
	<h3><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATE_LISTS")?></h3>
	<ul>
		<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_NEW_ORDER_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_NEW_ORDER"])?></li>
		<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_CANCEL_ORDER_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_ORDER_CANCEL"])?></li>
		<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_PAID_ORDER_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_ORDER_PAID"])?></li>
		<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_STATUS_ORDER_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_event_type=SALE_STATUS_CHANGED&find_lid=NOT_REF"])?></li>
		<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_CHANGE_ORDER_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=SALE_AGCHANGE_ORDER"])?></li>
		
		<?
		$rsMess = CEventMessage::GetList($by="site_id", $order="desc", ["TYPE_ID" => "NEW_ONE_CLICK_BUY", "LID" => $arSite["ID"]]);
		if($arMess = $rsMess->GetNext()){
			?>
				<li><?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_ASPRO_ONECLICK_TEMPLATES_LIST").Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_TEMPLATES_LIST_HREF", ["#HREF#"=>"/bitrix/admin/message_admin.php?lang=ru&set_filter=Y&adm_filter_applied=0&find_type=subject&find_type_id=NEW_ONE_CLICK_BUY"])?></li>
			<?
		}
		?>
	</ul>

	<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_MAIN_NOTE", ["#PROPS#" => $proul, '#PROPS_SYSTEM#' => $propS])?>
</div>

<style>
.macros_list_table {
	margin-top: 20px;
	background-color: #f5f9f9;
	padding: 15px 20px;
}
.macros_list_table li {
	margin-bottom: 2px;
}
.macros_list_table a {
	text-decoration: none;
	position: relative;
}
.macros_list_table a:after {
	content: "<?=Loc::getMessage("ARTURGOLUBEV_ORDERLETTERS_COPY_INFO");?>";
	position: absolute;
	top: -24px;
	right: -40px;
	background: #000;
	z-index: 5;
	padding: 4px 8px;
	display: none;
	color: #fff;
}
.macros_list_table a.active:after {
	display: block;
}
.columns_table {
	border-collapse: collapse;
}
.columns_table td.bordered, .columns_table th.bordered {
	border: 1px solid #a4b9cc;
	padding: 10px;
}
</style>

<script>
	$(document).ready(function(){
		$('.columns_table select').change(function(){
			var $t = $(this), $pr = $t.closest('.bordered'), $dop = $pr.find('.dop_wrap');
			if($t.val() == 'PROPERTY'){
				$dop.show();
			}else{
				$dop.hide();
			}
		});
		
		$('.columns_table select').trigger('change');
		
	});
	
	function copyclick(copyText){
		var str = copyText.innerText;
	  
		var area = document.createElement('textarea');
		document.body.appendChild(area);  
			area.value = str;
			area.select();
			document.execCommand("copy");
		document.body.removeChild(area);  
		
		var $t = $(copyText);
		$t.addClass('active');
		
		setTimeout(function(){
			$('.macros_list_table a').removeClass('active');
		}, 2000);
	}
</script>

<?Settings::showInitUI();?>
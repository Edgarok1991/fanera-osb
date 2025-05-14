<?
IncludeModuleLangFile(__FILE__);

include_once $_SERVER["DOCUMENT_ROOT"].'/bitrix/modules/arturgolubev.orderletters/lib/installation.php';

Class arturgolubev_orderletters extends CModule
{
	const MODULE_ID = 'arturgolubev.orderletters';
	var $MODULE_ID = 'arturgolubev.orderletters'; 
	var $MODULE_VERSION;
	var $MODULE_VERSION_DATE;
	var $MODULE_NAME;
	var $MODULE_DESCRIPTION;
	var $MODULE_CSS;
	var $strError = '';

	function __construct()
	{
		$arModuleVersion = array();
		include(dirname(__FILE__)."/version.php");
		$this->MODULE_VERSION = $arModuleVersion["VERSION"];
		$this->MODULE_VERSION_DATE = $arModuleVersion["VERSION_DATE"];
		$this->MODULE_NAME = GetMessage("arturgolubev.orderletters_MODULE_NAME");
		$this->MODULE_DESCRIPTION = GetMessage("arturgolubev.orderletters_MODULE_DESC");

		$this->PARTNER_NAME = GetMessage("arturgolubev.orderletters_PARTNER_NAME");
		$this->PARTNER_URI = GetMessage("arturgolubev.orderletters_PARTNER_URI");
	}

	function InstallDB($arParams = array())
	{
		RegisterModuleDependences('main', 'OnBeforeEventAdd', self::MODULE_ID, 'CArturgolubevOrderletters', 'onBEventAdd');
		
		$eventManager = \Bitrix\Main\EventManager::getInstance();
		$eventManager->registerEventHandler('sale', 'OnSaleOrderSaved', self::MODULE_ID, 'CArturgolubevOrderletters', 'onOrderSaved', 500);
		 
		return true;
	}

	function UnInstallDB($arParams = array())
	{
		UnRegisterModuleDependences('main', 'OnBeforeEventAdd', self::MODULE_ID, 'CArturgolubevOrderletters', 'onBEventAdd');
		
		$eventManager = \Bitrix\Main\EventManager::getInstance();
		$eventManager->unRegisterEventHandler('sale', 'OnSaleOrderSaved', self::MODULE_ID, 'CArturgolubevOrderletters', 'onOrderSaved');
		
		return true;
	}

	function InstallEvents()
	{
		return true;
	}

	function UnInstallEvents()
	{
		return true;
	}

	function InstallFiles($arParams = array())
	{
		return true;
	}

	function UnInstallFiles()
	{
		return true;
	}

	function DoInstall()
	{
		$this->InstallFiles();
		$this->InstallDB();
		RegisterModule(self::MODULE_ID);
		
		if (class_exists('agInstaHelperOrderletters'))
		{
			agInstaHelperOrderletters::IncludeAdminFile(GetMessage("MOD_INST_OK"), "/bitrix/modules/".self::MODULE_ID."/install/success_install.php");
		}
	}

	function DoUninstall()
	{
		UnRegisterModule(self::MODULE_ID);
		$this->UnInstallDB();
		$this->UnInstallFiles();
	}
}
?>

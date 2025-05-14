<?php

namespace Corsik\YaDelivery\Admin;

use Bitrix\Main\Localization\Loc;
use Corsik\YaDelivery\Handler;

class TabControl
{
    public $mainTabName = "tabControl";
    public $subTabName = "subTabControl";
    public $activePrefix = "active_tab";
    public $tabPrefix = "subTab";
    protected $moduleID;

    public function __construct($mainTab, $subTab)
    {
        $this->mainTabName = $mainTab;
        $this->subTabName = $subTab;
        $this->moduleID = Loc::getMessage("CORSIK_DELIVERY_SERVICE_MENU_ID");
    }

    public function getControlParams($request, $transport)
    {
        global $APPLICATION;
        $isPost = $transport === 'getPost';
        $activeTabControl = "{$this->mainTabName}_{$this->activePrefix}";
        $currentSiteTab = $request->$transport($activeTabControl);
        $activeTabSubControl = "{$this->subTabName}_{$currentSiteTab}_{$this->activePrefix}";
        $requestTabSubControl = $isPost ? $this->subTabName : $activeTabSubControl;
        $currentPayersTab = $request->$transport($requestTabSubControl);
        $subParams = !!$currentPayersTab ? "&{$activeTabSubControl}={$currentPayersTab}" : "";
        $url = "{$activeTabControl}={$currentSiteTab}{$subParams}";

        if ($isPost) {
            LocalRedirect($APPLICATION->GetCurPageParam($url, [$activeTabControl, $activeTabSubControl]));
        }

        return $currentPayersTab;
    }

    public function getSitesTabs($prefix, $excludedSites = []): array
    {
        $tabs = [];
        $this->tabPrefix = $prefix;
        foreach (Handler::getSites() as $siteID => $siteName) {
            if (!in_array($siteID, $excludedSites)) {
                $tabs[] = [
                    'DIV' => "{$prefix}_{$siteID}",
                    'TAB' => "[$siteID] $siteName",
                    'TITLE' => "[$siteID] $siteName"
                ];
            }
        }
        return $tabs;
    }

    public function getSubTabsName($siteID): string
    {
        return "{$this->subTabName}_{$this->tabPrefix}_{$siteID}";
    }

    public function getHiddenInput($selectedTab): string
    {
        return "<input id='{$this->subTabName}' type='hidden' name='{$this->subTabName}' value='$selectedTab' />";
    }

    public function getTabsScripts()
    {
        ?>
      <script>
        BX.ready(() => {
          BX.UI.Hint.init(BX('adm-workarea'));
          $(document).on('click', '.adm-detail-tab', function () {
            const tabID = this.id.substring(9);
            const activeSubControl = $(`#${tabID}`).find('.adm-detail-subtab-active');
            if (activeSubControl.length) {
              const subControlID = activeSubControl[0].id.substring(9);
              $('#<?=$this->subTabName?>').val(subControlID);
            }
          });
          $(document).on('click', '.adm-detail-subtabs', function () {
            $('#<?=$this->subTabName?>').val(this.id.substring(9));
          });
        })
      </script><?
    }
}
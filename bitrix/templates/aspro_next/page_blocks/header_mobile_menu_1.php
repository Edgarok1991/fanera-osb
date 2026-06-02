<div class="mobilemenu-v1 scroller">
	<div class="wrap">
		<?
		// show regions
		CNext::ShowMobileRegions();

		// show cabinet item
		CNext::ShowMobileMenuCabinet();
		?>
		<?if(CNext::nlo('menu-mobile', 'class="loadings" style="height:47px;"')):?>
		<!-- noindex -->
		<?$APPLICATION->IncludeComponent(
			"bitrix:menu",
			"top_mobile",
			Array(
				"COMPONENT_TEMPLATE" => "top_mobile",
				"MENU_CACHE_TIME" => "3600000",
				"MENU_CACHE_TYPE" => "A",
				"MENU_CACHE_USE_GROUPS" => "N",
				"MENU_CACHE_GET_VARS" => array(
				),
				"DELAY" => "N",
				"MAX_LEVEL" => \Bitrix\Main\Config\Option::get("aspro.next", "MAX_DEPTH_MENU", 2),
				"ALLOW_MULTI_SELECT" => "Y",
				"ROOT_MENU_TYPE" => "top_content_multilevel",
				"CHILD_MENU_TYPE" => "left",
				"CACHE_SELECTED_ITEMS" => "N",
				"ALLOW_MULTI_SELECT" => "Y",
				"USE_EXT" => "Y"
			)
		);?>
		<!-- /noindex -->
		<?endif;?>
		<?CNext::nlo('menu-mobile');?>
		<?
		// show basket item
		CNext::ShowMobileMenuBasket();

		// use module options for change contacts
		CNext::ShowMobileMenuContacts();
		?>
		<!-- Соцсети закомментированы -->

		<?/**$APPLICATION->IncludeComponent(
			"aspro:social.info.next",
			"mobile",
			array(
				"CACHE_TYPE" => "A",
				"CACHE_TIME" => "3600000",
				"CACHE_GROUPS" => "N",
				"COMPONENT_TEMPLATE" => ".default"
			),
			false
			);**/?>

		<!-- Три ссылки с картинками -->
		<div class="mobile-social-links">
			<a href="http://t.me/aleksandrafaneraosb" target="_blank" rel="nofollow" class="mobile-social-link">
				<div class="social-icon-wrapper">
					<img src="https://fanera-osb.ru/bitrix/images/telegram.png"  class="social-image">
				</div>
				<span class="social-text">Telegram</span>
			</a>
			<!--<a href="https://wa.me/+79257760408?text=%D0%94%D0%BE%D0%B1%D1%80%D1%8B%D0%B9%20%D0%B4%D0%B5%D0%BD%D1%8C.%20%D0%98%D0%BD%D1%82%D0%B5%D1%80%D0%B5%D1%81%D1%83%D0%B5%D1%82%20%D1%81%D0%BB%D0%B5%D0%B4%D1%83%D1%8E%D1%89%D0%B8%D0%B9%20%D0%B2%D0%BE%D0%BF%D1%80%D0%BE%D1%81%3A" target="_blank" rel="nofollow" class="mobile-social-link">
				<div class="social-icon-wrapper">
					<img src="https://fanera-osb.ru/bitrix/images/whatsapp.png" class="social-image">
				</div>
				<span class="social-text">WhatsApp</span>
			</a> -->
			<a href="https://max.ru/u/f9LHodD0cOIsW5a_KbQH57pxw2NC658tkzxDht7ZVb8aezv2jZtPvaoDDkA" target="_blank" rel="nofollow" class="mobile-social-link">
				<div class="social-icon-wrapper">
					<img src="https://fanera-osb.ru/bitrix/images/max.png" class="social-image">
				</div>
				<span class="social-text">Max</span>
			</a>
		</div>
	</div>
</div>
<?if(!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();?><div class="footer_inner <?=($arTheme["SHOW_BG_BLOCK"]["VALUE"] == "Y" ? "fill" : "no_fill");?> footer-light ext_view">
	<div class="bottom_wrapper">
		<div class="wrapper_inner">
			<div class="row bottom-middle">
				<div class="col-md-7">
					<div class="row">
						<div class="col-md-4 col-sm-4">
							<?$APPLICATION->IncludeComponent("bitrix:menu", "bottom", array(
								"ROOT_MENU_TYPE" => "bottom_company",
								"MENU_CACHE_TYPE" => "A",
								"MENU_CACHE_TIME" => "3600000",
								"MENU_CACHE_USE_GROUPS" => "N",
								"CACHE_SELECTED_ITEMS" => "N",
								"MENU_CACHE_GET_VARS" => array(
								),
								"MAX_LEVEL" => "1",
								"USE_EXT" => "N",
								"DELAY" => "N",
								"ALLOW_MULTI_SELECT" => "Y"
								),
								false
							);?>
						</div>
						<div class="col-md-4 col-sm-4">
							<?$APPLICATION->IncludeComponent("bitrix:menu", "bottom", array(
								"ROOT_MENU_TYPE" => "bottom_info",
								"MENU_CACHE_TYPE" => "A",
								"MENU_CACHE_TIME" => "3600000",
								"MENU_CACHE_USE_GROUPS" => "N",
								"CACHE_SELECTED_ITEMS" => "N",
								"MENU_CACHE_GET_VARS" => array(
								),
								"MAX_LEVEL" => "1",
								"CHILD_MENU_TYPE" => "left",
								"USE_EXT" => "N",
								"DELAY" => "N",
								"ALLOW_MULTI_SELECT" => "Y"
								),
								false
							);?>
						</div>
						<div class="col-md-4 col-sm-4">
							<?$APPLICATION->IncludeComponent("bitrix:menu", "bottom", array(
								"ROOT_MENU_TYPE" => "bottom_help",
								"MENU_CACHE_TYPE" => "A",
								"MENU_CACHE_TIME" => "3600000",
								"MENU_CACHE_USE_GROUPS" => "N",
								"CACHE_SELECTED_ITEMS" => "N",
								"MENU_CACHE_GET_VARS" => array(
								),
								"MAX_LEVEL" => "1",
								"CHILD_MENU_TYPE" => "left",
								"USE_EXT" => "N",
								"DELAY" => "N",
								"ALLOW_MULTI_SELECT" => "Y"
								),
								false
							);?>
						</div>
					</div>
				</div>
				<div class="col-md-5">
 				  <div class="row">
   					 <div class="col-lg-6 col-md-12 col-sm-6">
							 <? $APPLICATION->IncludeComponent(
							"bitrix:main.include", 
							".default",
							array(
							  "COMPONENT_TEMPLATE" => ".default",
							  "PATH" => SITE_DIR."include/left_block/comp_subscribe.php",
							  "AREA_FILE_SHOW" => "file",
							  "AREA_FILE_SUFFIX" => "",
							  "AREA_FILE_RECURSIVE" => "Y",
							  "EDIT_TEMPLATE" => "standard.php"
							),
							false
						  ); ?>
						  
						  <div class="social-block rounded_block">
							  <?/* $APPLICATION->IncludeComponent(
								"aspro:social.info.next",
							  	".default",
						  		array(
								"CACHE_TYPE" => "A",
								"CACHE_TIME" => "3600000",
								"CACHE_GROUPS" => "N",
								"COMPONENT_TEMPLATE" => ".default",
								"SOCIAL_TITLE" => GetMessage("SOCIAL_TITLE")
							  ),
							  false
							   );*/?>
						 </div>

<div class="contacts-block">
    <h3 class="contacts-title">Оставайтесь на связи</h3>
    <div class="social-links">
        <a href="http://t.me/aleksandrafaneraosb" class="social-link" target="_blank" rel="noopener">
            <img src="https://fanera-osb.ru/bitrix/images/telegram.png" alt="Telegram" class="social-icon">
        </a>
       <!-- <a href="https://wa.me/+79257760408?text=%D0%94%D0%BE%D0%B1%D1%80%D1%8B%D0%B9%20%D0%B4%D0%B5%D0%BD%D1%8C.%20%D0%98%D0%BD%D1%82%D0%B5%D1%80%D0%B5%D1%81%D1%83%D0%B5%D1%82%20%D1%81%D0%BB%D0%B5%D0%B4%D1%83%D1%8E%D1%89%D0%B8%D0%B9%20%D0%B2%D0%BE%D0%BF%D1%80%D0%BE%D1%81%3A" class="social-link" target="_blank" rel="noopener">
            <img src="https://fanera-osb.ru/bitrix/images/whatsapp.png" alt="WhatsApp" class="social-icon">
        </a> -->
        <a href="https://max.ru/u/f9LHodD0cOIsW5a_KbQH57pxw2NC658tkzxDht7ZVb8aezv2jZtPvaoDDkA" class="social-link" target="_blank" rel="noopener">
            <img src="https://fanera-osb.ru/bitrix/images/max.png" alt="MAX" class="social-icon">
        </a>
    </div>
</div>


						</div>

							<div class="col-lg-6 col-md-12 col-sm-6 offset-sm-2">
							  <div class="info contacts_block_footer">
									<? $APPLICATION->IncludeFile(
									  SITE_DIR."include/footer/contacts-title.php", 
									  array(), 
									  array(
										"MODE" => "html",
										"NAME" => "Title",
										"TEMPLATE" => "include_area.php",
									  )
									); ?>
									
									<? if (method_exists('CNext', 'ShowHeaderPhones')) {
									  CNext::ShowHeaderPhones('', true);
									} ?>
									
									<? if (method_exists('CNext', 'showEmail')) {
									  CNext::showEmail('email blocks');
									} ?>
									
									<? if (method_exists('CNext', 'showAddress')) {
									  CNext::showAddress('address blocks');
									} ?>
								
								<iframe src="https://yandex.ru/sprav/widget/rating-badge/130889877445?type=rating" 
										width="150" 
										height="50" 
										frameborder="0"
										title="Рейтинг компании">
								</iframe>
      						</div>
    					</div>
					</div>
				</div>
			</div>
			<div style="padding: 20px 0px; text-align:center;">
				Время приёма заказов по телефону: Пн-Пт: 8:00 - 19:00 Сб: 9:00 - 15:00 Вс: выходной
			</div>
			<div class="bottom-under">
				<br>
				<div class="row p_con">
					<p>Все права защищены и охраняются законом. Перепечатка материалов и использование фотографий допускается только с письменного разрешения владельцев сайта и при наличии активной ссылки на fanera-osb.ru. Информация на сайте, носит ознакомительный характер и ни при каких условиях не является публичной офертой, определяемой положениями Статьи 437 Гражданского кодекса РФ.</p>
					Рег. номер оператора ПДн в реестре РКН 77-22-092204 <a href="https://fanera-osb.ru/contacts/#rekv">Реквизиты</a> <a href="https://fanera-osb.ru/include/licenses_detail.php">Политика конфиденциальности</a>
					<br><dr>
				<div class="copy-block">
					<div class="copy">
						<?$APPLICATION->IncludeFile(SITE_DIR."include/footer/copy/copyright.php", Array(), Array(
								"MODE" => "php",
								"NAME" => "Copyright",
								"TEMPLATE" => "include_area.php",
							)
						);?>
					</div>
				</div>
				<?/*<div class="ya-rating-badge"><iframe src="https://yandex.ru/sprav/widget/rating-badge/163221220260" width="150" height="50" frameborder="0"></iframe></div>*/?>
				<div class="print-block"><?=CNext::ShowPrintLink();?></div>
					<br><br>
				</div>
				<?/*
				<div class="row">
					<div class="col-md-12 outer-wrapper">
						<div class="inner-wrapper row">
							<div class="copy-block">
								<div class="copy">
									<?$APPLICATION->IncludeFile(SITE_DIR."include/footer/copy/copyright.php", Array(), Array(
											"MODE" => "php",
											"NAME" => "Copyright",
											"TEMPLATE" => "include_area.php",
										)
									);?>
								</div>
								<div class="print-block"><?=CNext::ShowPrintLink();?></div>
								<div id="bx-composite-banner"></div>
							</div>
							<div class="pull-right pay_system_icons">
								<span class="">
									<?$APPLICATION->IncludeFile(SITE_DIR."include/footer/copy/pay_system_icons.php", Array(), Array("MODE" => "html", "NAME" => GetMessage("PAY_SYSTEM"), "TEMPLATE" => "include_area.php",));?>
								</span>
							</div>
						</div>
					</div>
				</div>
				*/?>
			</div>
		</div>
	</div>
</div>
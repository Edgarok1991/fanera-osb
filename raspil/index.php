<?php
if (!isset($_GET['legacy']) || $_GET['legacy'] !== 'Y') {
	header('Location: /cutt-calc/');
	exit;
}
require($_SERVER["DOCUMENT_ROOT"]."/bitrix/header.php");
$APPLICATION->SetPageProperty("title", "Фанера с распилом в Москве раскрой по размерам - OSB плита ДВП распил по размерам заказчика ⭐");
$APPLICATION->SetPageProperty("description", "Распил фанеры,  OSB плит в Москве. Распил по размерам заказчика.⭐ ⭐⭐ Распиливание на профессиональных   форматно-раскроечных станках");

use Bitrix\Highloadblock\HighloadBlockTable as HLBT;

$APPLICATION->SetTitle("Распил");
?><?

	/*
	if ($USER->isAdmin()) {
		print "<pre>";
		print_r($_SESSION["local"]);
		print "</pre>";
	}
	*/

	if ($_GET["action"] == "ADD2BASKET") {

		$APPLICATION->IncludeComponent(
			"bitrix:catalog", 
			"", 
			array(
				"IBLOCK_TYPE" => "aspro_next_catalog",
				"IBLOCK_ID" => "28",
			), 
			false
		);
	}
	else {
?>
	<link href="css/css1.css" type="text/css"  data-template-style="true" rel="stylesheet" />
		<div class="container bx-content-seection raspil">
			<div class="row">
				<div class="bx-content col-xs-12">
					<div class="row">
							<div id="section-area" class="view-tile col-xs-12">
							<h2 style="color: #000;">Расчет стоимости распила по вашим размерам</h2>
								<div class="goods-list calc-input-custom">
									<div id="error-container"></div>
									<form id="calc-input-custom">
										<div class="col">
											<label>Длина детали</label><br>
											<input type="text" name="length" size="2" id="length-input"> мм
										</div>
										<div class="col">
											<label>Ширина детали</label><br>
											<input type="text" name="width" size="2" id="width-input"> мм
										</div>
										<div class="col">
											<label>Толщина листа</label><br>
											<input type="text" name="depth" size="2" id="depth-input"> мм
										</div>
										<div class="col">
											<label>Количество деталей</label><br>
											<input type="text" name="detail_quantity" size="2" id="detail-quantity-input"> шт
										</div>
										<div class="goods-list">
											<input id="calc-button" type="submit" value="Рассчитать" class="btn-lg w_icons btn btn-default transition_bg">
										</div>
									</form>
									<div id="bx_dr1" class="calc-result">
										<input type="hidden" class="bx_col_input" id="bx_dr1_quantity"	name="quantity">
										<div class="calc-result-header">Стоимость распила</div>
										<div id="bx_dr1_price" class="bx_price"></div>
										<div id="calc-input-custom_to-basket"	class="bx_catalog_item_controls_blocktwo">
											<a  class="calc-custom-btn btn-lg w_icons to-cart btn btn-default transition_bg animate-load" data-title="В корзину" data-title-inbasket="В корзине" href="javascript:void(0)" rel="nofollow"  data-bakset_div="bx_basket_div_820" data-quantity="1"></a>
										</div>
									</div>
								</div>
								<h2 style="color: #000;">Распил на одинаковые фрагменты</h2>
								<div class="goods-list calc-input">
									
									<form id="calc-input-calc-whole">
									<input type="hidden" name="big_form" value="1"/>
										<span class="col">
											<label for="dimensions-select">Формат листа</label><br>
											<select id="dimensions-select" name="dimensions">
												
												<?
												CModule::IncludeModule('highloadblock');
												$hlblock = HLBT::getById(5)->fetch();
												$entity = HLBT::compileEntity($hlblock);
												$entity_data_class = $entity->getDataClass();
												$rsData = $entity_data_class::getList(array(
												   'select' => array('*')
												));
												while($el = $rsData->fetch()){
													?><option value="<?=$el["UF_XML_ID"]?>" data-id="<?=$el["ID"]?>"><?=$el["UF_NAME"]?></option><?
												}
												?>
												<?/*
												<option value="d1525x1525" data-id="1">1525 × 1525</option>
												<option value="d2440x1220" data-id="2">2440 × 1220</option>
												<option value="d2500x1250" data-id="3">2500 × 1250</option>
												<option value="d3000x1500" data-id="4">3000 × 1500</option>
												*/?>
											</select>
											мм
										</span>
										<span class="col">
											<label for="depth-input-calc-whole">Толщина листа</label><br>
											<input type="text" name="depth" size="2" id="depth-input-calc-whole">
											мм<br>
											<span class="comment">(от 3 до 40 мм)</span>
											<select id="depth-range-select-calc-whole" name="depth-range">
												<option value=""></option>
												
												<?
												CModule::IncludeModule('highloadblock');
												$hlblock = HLBT::getById(7)->fetch();
												$entity = HLBT::compileEntity($hlblock);
												$entity_data_class = $entity->getDataClass();
												$rsData = $entity_data_class::getList(array(
												   'select' => array('*')
												));
												while($el = $rsData->fetch()){
													?><option value="<?=$el["UF_XML_ID"]?>"><?=$el["UF_NAME"]?></option><?
												}
												?>
												<?/*
												<option value="dr1">3-17</option>
												<option value="dr2">18-30</option>
												<option value="dr3">31-40</option>
												*/?>
											</select>
										</span>
										<span class="col">
											<label for="bx_3966226736_13711_quantity">Количество листов</label><br>
											<div style="display: inline-block; position: relative;">
												<a id="bx_3966226736_13711_quant_down" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">-</a>
												<input type="text" class="bx_col_input" id="bx_3966226736_13711_quantity" name="quantity" value="1">
												<a id="bx_3966226736_13711_quant_up" href="javascript:void(0)" class="bx_bt_button_type_2 bx_small" rel="nofollow">+</a>
												<span id="bx_3966226736_13711_quant_measure">шт. </span>
											</div>
										</span>

										<label style="clead: both;">Вариант распила</label>
										<div id="sawed-variants-block">
											
											<?
											$HlBlockTableName = "b_hlbd_variantraspila";
											$hlblock = HLBT::getList(["filter" => ["TABLE_NAME" => $HlBlockTableName]])->fetch();
											$entity = HLBT::compileEntity($hlblock);
											$entity_data_class = $entity->getDataClass();
											$arData = $entity_data_class::getList(
												array(
													'select' => array('ID', 'UF_NAME', 'UF_FILE', 'UF_SAWED_DIMENSIONS', 'UF_XML_ID'),
													'order' => array('UF_SORT' => 'ASC'),
													'filter' => ["=UF_SAWED_DIMENSIONS" => 1]
												)
											)->fetchAll();
											
											$iSelected = 1;
											foreach ($arData as $key => $arHlEl) {
												$arVariants["SAWED_VARIANT"][$arHlEl["UF_XML_ID"]] = ["NAME" => $arHlEl["UF_NAME"], "PICTURE_SRC" => CFile::GetPath($arHlEl["UF_FILE"])];
												if ($arHlEl["UF_XML_ID"] == "sqr1x2")
													$iSelected = $key + 1;
											}
											?>
											<div id="sawed-variant">
												<div>
												<?
													$i = 0;
													foreach ($arVariants["SAWED_VARIANT"] as $propKey => $arPropValue) {
														$i++;?>
														<div class="sawed-variant-container<?=($i == $iSelected)?" selected":""?>" data-value="<?=$propKey?>">
															<div class="sawed-variant-picture"><img src="<?=$arPropValue["PICTURE_SRC"]?>"></div>
															<div class="sawed-variant-name"><?=$arPropValue["NAME"]?></div>
														</div>
														<?if ($i % 4 === 0 && $i < count($arVariants["SAWED_VARIANT"])) echo "</div><div>";
													}?>
												</div>
											</div>
											<?/*
											<div id="sawed-variant">
												<div>
																			<div class="sawed-variant-container selected" data-value="sqr1x2">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/974/1x2.png"></div>
															<div class="sawed-variant-name">1 × 2</div>
														</div>
																				<div class="sawed-variant-container" data-value="sqr2x2">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/548/2x2.png"></div>
															<div class="sawed-variant-name">2 × 2</div>
														</div>
																				<div class="sawed-variant-container" data-value="sqr3x3">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/4d4/3x3.png"></div>
															<div class="sawed-variant-name">3 × 3</div>
														</div>
																				<div class="sawed-variant-container" data-value="sqr4x4">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/a5b/4x4.png"></div>
															<div class="sawed-variant-name">4 × 4</div>
														</div>
														</div><div>                        <div class="sawed-variant-container" data-value="sqr5x5">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/977/5x5.png"></div>
															<div class="sawed-variant-name">5 × 5</div>
														</div>
																				<div class="sawed-variant-container" data-value="sqr6x6">
															<div class="sawed-variant-picture"><img src="https://www.fanera-osb.ru/upload/uf/c46/eilvwkyoz7y61f7pic4fz8prje2o6lam/6x6.png"></div>
															<div class="sawed-variant-name">6 × 6</div>
														</div>
																		</div>
											</div>
										*/?>
										</div>
										<input id="sawed-variant-input" type="hidden" name="sawed-variant" value="sqr1x2">
										<input type="hidden" name="iblock_id" value="1">
										<input type="hidden" name="hlb_variant_input" value="b_hlbd_variantraspila">
									</form>
									<?/*
									<div id=""	class="calc_step_one">
													<a  class="btn-lg w_icons btn btn-default transition_bg" href="javascript:void(0)" rel="nofollow" >Рассчитать</a>
									</div><br>
									*/?>
									<div id="error-container-calc-whole" class="error-container" style="position:relative;"></div>
									<div id="bx_3966226736_13711" class="calc-result-whole">
										<div class="calc-result-header">Стоимость распила</div>
										<div id="bx_3966226736_13711_price" class="bx_price">69 руб.</div>
										<div id="bx_3966226736_13711_basket_actions" class="bx_catalog_item_controls_blocktwo">
											<a id="bx_3966226736_13711_buy_link" data-title="В корзину" data-title-inbasket="В корзине" class="to-cart bx_bt_button bx_medium calc-custom-btn" href="javascript:void(0)" rel="nofollow">
											</a>
										</div>
									</div>
								</div>


							</div><!--//id="section-area"-->
						</div>
					</div><!--//bx-content-->
				</div><!--//row-->
			</div><!--//container bx-content-seection-->
<br><br>
Многим нашим клиентам нужна услуга раскроя фанеры. Мы предлагаем распил фанеры, цену которого можно рассчитать на этой странице сайта. Если вам неудобно или непонятно как пользоваться калькулятором распила, можете обратиться за помощью к нашим специалистам. Распил фанеры по размерам заказчика или на стандартные детали производится на профессиональном итальянском оборудовании, оно позволяет добиться высокой точности и чистоты реза.<br>
Отличное состояние дисков исключает образование прижогов и сколов. Наличие вспомогательного подрезного диска — гарантия чистого реза ламинированных материалов.
Своевременное техническое обслуживание оборудования позволяет добиться точности реза ±0,5 мм на погонный метр.<br><br>

Фанера и другие плитные материалы на древесной основе широко применяются как конструкционный и отделочный материал.<br>
Зачастую, требуется применение листов нестандартных размеров. В этом случае вы можете купить фанеру с распилом, оформив заказ на сайте или позвонив по телефону.<br>
Форматно-раскроечный станок позволяет производить точный распил фанеры по размерам заказчика, а также других древесных плитных материалов: ОСБ, ДВП, ДСП. Аккуратный распил ламинированного ДСП без повреждения ламинации не получится сделать обычной циркулярной пилой. Для чистого реза на «форматнике» используется подрезной диск. Ширина пропила подрезным диском на 0,1-0,2 мм больше ширины пропила основным диском. Подрезной диск установлен перед основным. Таким образом исключается контакт основного пильного диска с ламинацией.<br>
<!--Ещё одна особенность станка — возможность наклона пильного узла. Если вам необходим распил под углом (45 градусов, например), мы готовы помочь.<br>-->
Как правило, заказчики ограничены в сроках. Будьте уверены — раскрой фанеры будет выполнен в кратчайшие сроки и с высоким качеством.<br>
При сборке мебели своими руками также удобно заказать распил фанеры. Цена у нас невысока, однако точность реза, и как следствие удобство сборки, будут на высоком уровне.<br>

Длина распила считается как сумма полупериметров необходимых деталей, округлённая до целого п. м. в большую сторону.
<script type="text/javascript" src="js/core.min.js"></script>
<script type="text/javascript" src="js/currency-core.bundle.min.js"></script>
<script type="text/javascript" src="js/core_currency.min.js"></script>

<script type="text/javascript"  src="js/calc2.js"></script>
<?  if ($USER->isAdmin()) { // Открыть только для админа?>
	<script type="text/javascript"  src="js/calc1_admin.js?v=3"></script>
<? }else{ ?>
	<script type="text/javascript"  src="js/calc1_admin.js?v=<?=md5(time())?>"></script>
<?}?>
<script type="text/javascript">
    var obSawedProduct = new JCCatalogSectionCalcWhole({'PRODUCT_TYPE':'1','SHOW_QUANTITY':true,'SHOW_ADD_BASKET_BTN':false,'SHOW_BUY_BTN':true,'SHOW_ABSENT':true,'SHOW_OLD_PRICE':true,'ADD_TO_BASKET_ACTION':'ADD','SHOW_CLOSE_POPUP':true,'SHOW_DISCOUNT_PERCENT':true,'DISPLAY_COMPARE':false,'PRODUCT':{'ID':'13711','NAME':'Распил листа 1525×1525 мм толщиной 3-17 мм на фрагменты 1×2 шт','PICT':{'SRC':'/local/templates/fan_2020/components/bitrix/catalog.section/calc_whole/images/Raspil-fanery-220-220.jpg'},'CAN_BUY':true,'SUBSCRIPTION':false,'CHECK_QUANTITY':true,'MAX_QUANTITY':'999999','STEP_QUANTITY':'1','QUANTITY_FLOAT':false,'SUBSCRIBE_URL':'/raspil/?action=SUBSCRIBE_PRODUCT&id=13711','BASIS_PRICE':{'PRICE_ID':'1','ID':'17062','CAN_ACCESS':'Y','CAN_BUY':'Y','MIN_PRICE':'Y','CURRENCY':'RUB','VALUE_VAT':'68.63','VALUE_NOVAT':'68.63','DISCOUNT_VALUE_VAT':'68.63','DISCOUNT_VALUE_NOVAT':'68.63','ROUND_VALUE_VAT':'69','ROUND_VALUE_NOVAT':'69','VALUE':'69','UNROUND_DISCOUNT_VALUE':'68.63','DISCOUNT_VALUE':'69','DISCOUNT_DIFF':'0','DISCOUNT_DIFF_PERCENT':'0','VATRATE_VALUE':'0','DISCOUNT_VATRATE_VALUE':'0','ROUND_VATRATE_VALUE':'0','PRINT_VALUE_NOVAT':'69 руб.','PRINT_VALUE_VAT':'69 руб.','PRINT_VATRATE_VALUE':'0 руб.','PRINT_DISCOUNT_VALUE_NOVAT':'69 руб.','PRINT_DISCOUNT_VALUE_VAT':'69 руб.','PRINT_DISCOUNT_VATRATE_VALUE':'0 руб.','PRINT_VALUE':'69 руб.','PRINT_DISCOUNT_VALUE':'69 руб.','PRINT_DISCOUNT_DIFF':'0 руб.'}},'BASKET':{'ADD_PROPS':false,'QUANTITY':'quantity','PROPS':'prop','EMPTY_PROPS':'','ADD_URL_TEMPLATE':'/raspil/?action=ADD2BASKET&id=#ID#','BUY_URL_TEMPLATE':'/raspil/?action=BUY&id=#ID#'},'VISUAL':{'ID':'bx_3966226736_13711','PICT_ID':'bx_3966226736_13711_pict','QUANTITY_ID':'bx_3966226736_13711_quantity','QUANTITY_UP_ID':'bx_3966226736_13711_quant_up','QUANTITY_DOWN_ID':'bx_3966226736_13711_quant_down','PRICE_ID':'bx_3966226736_13711_price','BUY_ID':'bx_3966226736_13711_buy_link','BASKET_PROP_DIV':'bx_3966226736_13711_basket_prop','BASKET_ACTIONS_ID':'bx_3966226736_13711_basket_actions','NOT_AVAILABLE_MESS':'bx_3966226736_13711_not_avail','COMPARE_LINK_ID':'bx_3966226736_13711_compare_link'},'LAST_ELEMENT':''});
	BX.Currency.setCurrencies([{'CURRENCY':'RUB','FORMAT':{'FORMAT_STRING':'# руб.','DEC_POINT':',','THOUSANDS_SEP':'&nbsp;','DECIMALS':0,'THOUSANDS_VARIANT':'B','HIDE_ZERO':'Y'}}]);
</script>
<script type="text/javascript">
	var ob_bx_dr1 =
	  new JCCatalogSection({'PRODUCT_TYPE':'1','SHOW_QUANTITY':true,'SHOW_ADD_BASKET_BTN':false,'SHOW_BUY_BTN':true,'SHOW_ABSENT':true,'SHOW_OLD_PRICE':true,'ADD_TO_BASKET_ACTION':'ADD','SHOW_CLOSE_POPUP':true,'SHOW_DISCOUNT_PERCENT':true,'DISPLAY_COMPARE':false,'PRODUCT':{'ID':'7899','NAME':'Распил листа толщиной 3…17 мм по индивидуальным размерам заказчика','PICT':{'SRC':'/local/templates/fan_2020/components/bitrix/catalog.section/calc_custom/images/Raspil-fanery-220-220.jpg'},'CAN_BUY':true,'SUBSCRIPTION':false,'CHECK_QUANTITY':false,'MAX_QUANTITY':'999','STEP_QUANTITY':'0.01','QUANTITY_FLOAT':true,'SUBSCRIBE_URL':'/raspil/?action=SUBSCRIBE_PRODUCT&id=7899','BASIS_PRICE':{'PRICE_ID':'1','ID':'16372','CAN_ACCESS':'Y','CAN_BUY':'Y','MIN_PRICE':'Y','CURRENCY':'RUB','VALUE_VAT':'45','VALUE_NOVAT':'45','DISCOUNT_VALUE_VAT':'45','DISCOUNT_VALUE_NOVAT':'45','ROUND_VALUE_VAT':'45','ROUND_VALUE_NOVAT':'45','VALUE':'45','UNROUND_DISCOUNT_VALUE':'45','DISCOUNT_VALUE':'45','DISCOUNT_DIFF':'0','DISCOUNT_DIFF_PERCENT':'0','VATRATE_VALUE':'0','DISCOUNT_VATRATE_VALUE':'0','ROUND_VATRATE_VALUE':'0','PRINT_VALUE_NOVAT':'45 руб.','PRINT_VALUE_VAT':'45 руб.','PRINT_VATRATE_VALUE':'0 руб.','PRINT_DISCOUNT_VALUE_NOVAT':'45 руб.','PRINT_DISCOUNT_VALUE_VAT':'45 руб.','PRINT_DISCOUNT_VATRATE_VALUE':'0 руб.','PRINT_VALUE':'45 руб.','PRINT_DISCOUNT_VALUE':'45 руб.','PRINT_DISCOUNT_DIFF':'0 руб.'}},'BASKET':{'ADD_PROPS':false,'QUANTITY':'quantity','PROPS':'prop','EMPTY_PROPS':'','ADD_URL_TEMPLATE':'/raspil/?action=ADD2BASKET&id=#ID#','BUY_URL_TEMPLATE':'/raspil/?action=BUY&id=#ID#'},'VISUAL':{'ID':'bx_dr1','PICT_ID':'bx_dr1_pict','QUANTITY_ID':'bx_dr1_quantity','QUANTITY_UP_ID':'bx_dr1_quant_up','QUANTITY_DOWN_ID':'bx_dr1_quant_down','PRICE_ID':'bx_dr1_price','BUY_ID':'bx_dr1_buy_link','BASKET_PROP_DIV':'bx_dr1_basket_prop','BASKET_ACTIONS_ID':'bx_dr1_basket_actions','NOT_AVAILABLE_MESS':'bx_dr1_not_avail','COMPARE_LINK_ID':'bx_dr1_compare_link'},'LAST_ELEMENT':''});
  </script>

<? } ?>
<?require($_SERVER["DOCUMENT_ROOT"]."/bitrix/footer.php");?>
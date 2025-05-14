<?php
use \Bitrix\Sale\Order;
use Bitrix\Main\Localization\Loc;
use VampiRUS\Yookassa\Orm\PaymentTable;
use VampiRUS\Yookassa\Helper;

require_once $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_before.php";
require_once $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/sale/include.php";
require_once $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/sale/general/admin_tool.php";

IncludeModuleLangFile(__FILE__);

$saleModulePermissions = $APPLICATION->GetGroupRight("vampirus.yandexkassa");
if ($saleModulePermissions == "D") {
	$APPLICATION->AuthForm(GetMessage("ACCESS_DENIED"));
}
ClearVars("l_");

CModule::IncludeModule("vampirus.yandexkassa");
CModule::IncludeModule("sale");
/*
\CJSCore::RegisterExt('vampirus_yookassa', array(
	'js' => '/bitrix/js/vampirus.yandexkassa/admin/script.js',
));

\CUtil::InitJSCore(array('vampirus_yookassa'));
*/
\Bitrix\Main\Page\Asset::getInstance()->addJs('/bitrix/js/vampirus.yandexkassa/admin/script.js');
require_once $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/sale/prolog.php";

require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/prolog_admin_after.php";




if (!empty($_POST) && check_bitrix_sessid()) {
	$result = CVampiRUSYandexKassaPayment::sendApiRequest($_POST);
	if (!$result->isSuccess()) {
		CAdminMessage::ShowMessage(array("MESSAGE"=>GetMessage("admin_lib_error"), "DETAILS"=>implode(", ",$result->getErrorMessages()), "TYPE"=>"ERROR"));
	} else {
		CAdminMessage::ShowMessage(array("MESSAGE"=>Loc::getMessage("VAMPIRUS.YANDEXKASSA_SUCCESS_TITLE"), "DETAILS"=>Loc::getMessage("VAMPIRUS.YANDEXKASSA_SUCCESS_TEXT"), "TYPE"=>"OK"));
	}
}

$aMenu = [[
	"ICON" => "btn_list",
	"TEXT" => Loc::getMessage("VAMPIRUS.YANDEXKASSA_TRANSACTION_LIST"),
	"TITLE"=> Loc::getMessage("VAMPIRUS.YANDEXKASSA_TRANSACTION_LIST"),
	"LINK" => 'vampirus_yandexkassa_new.php?lang='.LANGUAGE_ID
]];

$context = new CAdminContextMenu($aMenu);
$context->Show();

$transaction = PaymentTable::getByPrimary($id)
	->fetchObject();
$orderId = $transaction->getOrderId();
$APPLICATION->SetTitle(GetMessage("VAMPIRUS.YANDEXKASSA_TRANSACTION_TITLE").$orderId);

$status = $transaction->getStatus();
$receipt = $transaction->getReceipt();
$readonly = 0;
$order = Order::load($orderId);
$orderSum = $order->getSumPaid();

$sberLoan = false;
$extra = $transaction->getExtra();
$extra = Bitrix\Main\Web\Json::decode($extra);
if ($extra['payment_method']['type'] === 'sber_loan') {
	$sberLoan = true;
}

if ($receipt) {
	$receipt = Bitrix\Main\Web\Json::decode($receipt);

	$hold = $transaction->getHold();
	if ($sberLoan && $status === 'succeeded' && !$hold) {
		$discount = $extra['payment_method']['discount_amount']['value'];
		$amount = $transaction->getAmount();
		$discount = $discount / $amount;
		$orderSum -= round($discount * $orderSum, 2);
		$normalizeSum = intval($orderSum * 100);
		$items = Helper::normalizeReceiptItems($receipt['items'], $normalizeSum, 1);
		$receipt['items'] = Helper::correctDimmensoin($items, 100, 1);
	}
}


if ($status == 'waiting_for_capture') {
	$readonly = 1;
	$paymentId = $transaction->getPaymentId();
	$collection = $order->getPaymentCollection();
	$payment = $collection->getItemById($paymentId);
	$receipt = [];
	$isSecondReceipt = false;
	$isCommit = true;
	$receipt['items'] = CVampiRUSYandexKassaPayment::getReceiptItems($payment, $orderSum, $isSecondReceipt, $isCommit);
	$sumDiff = $transaction->getAmount() - $orderSum;
}
$marking = array_reduce($receipt['items'], function($carry, $item){
	if (isset($item['mark_code_info'])){
		$carry += 1;
	}
	if (isset($item['product_code'])){
		$carry += 1;
	}
	return $carry;
}, 0);
if (in_array($status, ['succeeded', 'waiting_for_capture'])):
?>
<form method="POST" action="<?echo $APPLICATION->GetCurPage()?>?id=<?=htmlspecialcharsbx($id)?>&lang=<?=LANGUAGE_ID?>" name="fform">
	<?=GetFilterHiddens('filter_')?>
	<input type="hidden" name="id" value="<?=$transaction->getId()?>">
	<?=bitrix_sessid_post()?>
	<table>
	<tr>
		<td>
			<? if ($status == 'succeeded' && $transaction->getRefundable()):?>
				<?php if ($sberLoan):?>
						<div class="adm-detail-title-view-tab"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_SBER_LOAN_ALERT")?></div>
					<?php endif;?>
					<div class="adm-detail-title-view-tab"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_SELECT_REFUND_POSITIONS")?></div>
				<? endif;?>
				<? if ($status == 'waiting_for_capture' ):?>
					<div class="adm-detail-title-view-tab"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_ITEMS_FROM_ORDER")?></div>
				<? endif;?>
					<div class="adm-list-table-wrap adm-list-table-without-header adm-list-table-without-footer">
					<table class="adm-list-table">
						<thead>
							<tr class="adm-list-table-header">
								<td class="adm-list-table-cell"></td>
								<td class="adm-list-table-cell"><div class="adm-list-table-cell-inner">
									<strong><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_COLLUMN_NAME_TITLE")?></strong>
								</div></td>
								<td class="adm-list-table-cell"><div class="adm-list-table-cell-inner">
									<strong><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_COLLUMN_QUANTITY_TITLE")?></strong>
								</div></td>
								<td class="adm-list-table-cell"><div class="adm-list-table-cell-inner">
									<strong><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_COLLUMN_PRICE_TITLE")?></strong>
								</div></td>
								<? if($marking):?>
									<td class="adm-list-table-cell"><div class="adm-list-table-cell-inner">
									<strong><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_COLLUMN_MARKING_TITLE")?></strong>
								</div></td>
								<? endif;?>
							</tr>
						</thead>
						<tbody>
						<?
						foreach($receipt['items'] as $id => $item):?>
							<tr class="adm-list-table-row">
								<td class="adm-list-table-cell">
									<input class="vampirus_payment_position" id="vampirus_payment_position_<?=$id?>" type="checkbox" name="position[]" value="<?=$id?>" checked<? if($readonly):?> readonly<? endif;?>>
								</td>
								<td class="adm-list-table-cell">
									<label for="vampirus_payment_position_<?=$id?>"><?=htmlspecialcharsbx($item['description'])?></label>
								</td>
								<td class="adm-list-table-cell">
									<input size="7" id="vampirus_payment_qty_<?=$id?>" class="vampirus_payment_qty" type="text" name="qty[<?=$id?>]" value="<?=htmlspecialcharsbx($item['quantity']??1)?>"<? if($readonly):?> readonly<? endif;?>>
								</td>
								<td class="adm-list-table-cell adm-list-table-cell-last" align="right">
									<input size="7" id="vampirus_payment_price_<?=$id?>" class="vampirus_payment_price" type="text" name="price[<?=$id?>]" value="<?=htmlspecialcharsbx($item['amount']['value'])?>"<? if($readonly):?> readonly<? endif;?>>
								</td>
								<? if($marking):?>
									<td class="adm-list-table-cell adm-list-table-cell-last" align="right">
									<? if (isset($item['product_code'])):
									echo htmlspecialcharsbx($item['product_code']);
									endif;?>
									<? if (isset($item['mark_code_info'])):
									echo htmlspecialcharsbx(current($item['mark_code_info']));
									endif;?>
								</td>
								<? endif;?>
							</tr>
						<?endforeach;?>
							<tr class="adm-list-table-row">
								<td class="adm-list-table-cell">

								</td>
								<td class="adm-list-table-cell">
									<?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_ITEMS_TOTAL")?>
								</td>
								<td class="adm-list-table-cell">

								</td>
								<td class="adm-list-table-cell adm-list-table-cell-last" align="right">
									<input size="7" id="vampirus_payment_total" class="vampirus_payment_price" name="sum" type="text" value="<?=$orderSum;?>"readonly>
								</td>
								<? if($marking):?>
									<td class="adm-list-table-cell"></td>
								<?endif;?>
							</tr>
						</tbody>
					</table>
				</td>
			</tr>
			<tr><td>&nbsp;</td></tr>
			<? if ($status == 'succeeded') :?>
				<tr><td>
					<?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_REFUND_CAUSE")?> <input type="text" name="refund_cause" value="">
				</td></tr>
				<tr>
		<td>
			<button type="submit" name="action" value="return" class="adm-btn"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_REFUND_BUTTON")?></button>
			</td>
	</tr>
			<? endif;?>
			<? if ($status == 'waiting_for_capture') :?>
				<tr>
					<td>
				<? if ($sumDiff) :?>
					<input type="checkbox" name="to_budget" value="1" checked>&nbsp;<?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_TO_BUDGET")?>&nbsp;<?=round($sumDiff, 2)?>&#8381;<br><br>
				<? endif;?>
			<button type="submit" name="action" value="confirm" class="adm-btn adm-btn-save"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_CONFIRM_BUTTON")?></button>&nbsp;
			<button type="submit" name="action" value="cancel" class="adm-btn"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_CANCEL_BUTTON")?></button>
			</td>
	</tr>
			<? endif; ?>
	</table>

</form>
<?
endif;
if ($status == 'refunded'):
?>
<div class="adm-detail-title-view-tab"><?=Loc::getMessage("VAMPIRUS.YANDEXKASSA_PAYMENT_REFUNDED")?></div>
<? endif;
require $_SERVER["DOCUMENT_ROOT"] . "/bitrix/modules/main/include/epilog_admin.php";
?>
<?php
/*leann andrewb "Loader onto the floor" extra service for delivery*/

use Bitrix\Sale\Shipment;

class extraDeliveryLoaderClassElevator extends \Bitrix\Sale\Delivery\ExtraServices\Base
{
	
	public $priceDelivery;

	public function __construct($id, array $structure, $currency, $value = null, array $additionalParams = array())
	{
		$structure["PARAMS"]["ONCHANGE"] = $this->createJSOnchange($id, $structure["PARAMS"]["PRICE"] ?? 0);
		parent::__construct($id, $structure, $currency, $value, $additionalParams);
		$this->params["TYPE"] = "Y/N";
	}

	public static function getClassTitle()
	{
		return "Поднять на этаж с грузовым лифтом";
	}

	public function getCost()
	{
		if($this->value == "Y"){
			//$result = floatval($this->getPrice()) + floatval($this->getPrice()/2)*ceil($this->orderWeight);
			$result = 4000 + 2000 * ceil($this->orderWeight / 1000);
		}else{
			$result = 0;
		}			
		return $result;
	}

	public static function getAdminParamsName()
	{
		return "Цена за тонну";
	}

	public static function getAdminParamsControl($name, array $params, $currency = "")
	{
		$currency = (string)$currency;

		return
			\Bitrix\Sale\Internals\Input\Manager::getEditHtml(
				$name."[PARAMS][PRICE]",
				[
					"TYPE" => "NUMBER"
				],
				$params["PARAMS"]["PRICE"] ?? 0
			)
			. ($currency !== '' ? ' (' . $currency . ')' : '')
		;
	}

	public function setOperatingCurrency($currency)
	{
		$this->params["ONCHANGE"] = $this->createJSOnchange($this->id, $this->getPrice());
		parent::setOperatingCurrency($currency);
	}

	protected function createJSOnchange($id, $price)
	{
		$price = roundEx(floatval($price), SALE_VALUE_PRECISION);		
		return "BX.onCustomEvent('onDeliveryExtraServiceValueChange', [{'id' : '".$id."', 'value': this.checked, 'price': this.value*parseFloat('".$price."')*parseFloat('".$this->orderWeight."')}]);";
	}

	/**
	 * @inheritDoc
	 */
	public function getDisplayValue(): ?string
	{
		if ($this->value === 'Y')
		{
			return Loc::getMessage('DELIVERY_EXTRA_SERVICE_CHECKBOX_YES');
		}

		if ($this->value === 'N')
		{
			return Loc::getMessage('DELIVERY_EXTRA_SERVICE_CHECKBOX_NO');
		}

		return null;
	}

	public function getCostShipment(Shipment $shipment = null)
	{				
        if($shipment->getField('WEIGHT') > 0){
            $this->orderWeight = $shipment->getField('WEIGHT') / 1000; // kg
			if($this->orderWeight < 1){
                $this->orderWeight = 1;
            }
        }    
        
        return parent::getCostShipment($shipment);
	}
}
?>
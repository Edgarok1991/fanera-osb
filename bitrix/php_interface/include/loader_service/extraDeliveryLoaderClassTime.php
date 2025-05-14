<?php
/*leann andrewb "Loader onto the floor" extra service for delivery*/

use Bitrix\Sale\Shipment;

class extraDeliveryLoaderClassTime extends \Bitrix\Sale\Delivery\ExtraServices\Base
{

    public $priceDelivery;

	public function __construct($id, array $structure, $currency, $value = null, array $additionalParams = array())
	{        
		if(isset($structure["PARAMS"]["PRICE"]))
			$structure["PARAMS"]["ONCHANGE"] = $this->createJSOnchange($id, $structure["PARAMS"]["PRICE"]);

		parent::__construct($id, $structure, $currency, $value);
		$this->params["TYPE"] = "STRING";
	}

	public static function getClassTitle()
	{
		return "К конкретному времени";
	}

	public function setValue($value)
	{		
		$this->value = !empty($value) ? $value : "";	
	}

	public function getCost()
	{        	
		//if(!empty($this->value)){
		if(!empty($this->value) && $this->value != "N"){
			$extra_cost = $this->priceDelivery;			
		}	        

		return $extra_cost;
	}

	public static function getAdminParamsName()
	{		
        return "Итоговая цена умножается на два";
	}

	public static function getAdminParamsControl($name, array $params = array(), $currency = "")
	{
		if(!empty($params["PARAMS"]["PRICE"]))
			$price = roundEx(floatval($params["PARAMS"]["PRICE"]), SALE_VALUE_PRECISION);
		else
			$price = 0;

		return '<input type="text" name="'.$name.'[PARAMS][PRICE]" value="'.$price.'">'.($currency <> '' ? " (".htmlspecialcharsbx($currency).")" : "");
	}

	public function setOperatingCurrency($currency)
	{
		$this->params["ONCHANGE"] = $this->createJSOnchange($this->id, $this->getPrice());
		parent::setOperatingCurrency($currency);
	}

	protected function createJSOnchange($id, $price)
	{        
		$price = roundEx(floatval($price), SALE_VALUE_PRECISION);		
		return "BX.onCustomEvent('onDeliveryExtraServiceValueChange', [{'id' : '".$id."', 'value': 789, 'price': 12345}]);";
	}

	public function getCostShipment(Shipment $shipment = null)
	{						    		
		if($shipment->getField('PRICE_DELIVERY') > 0){            
			$this->priceDelivery = $shipment->getField('PRICE_DELIVERY');			
        }
        
        return parent::getCostShipment($shipment);
	}

    public function getPrintValue()
	{
		return $this->getCost();
	}
}
?>
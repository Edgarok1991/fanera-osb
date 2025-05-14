<?php
/*leann andrewb "Loader onto the floor" extra service for delivery*/

use Bitrix\Sale\Shipment;

class extraDeliveryLoaderClassOnFloor extends \Bitrix\Sale\Delivery\ExtraServices\Base
{

    public $orderWeight;

	public function __construct($id, array $structure, $currency, $value = null, array $additionalParams = array())
	{        
		if(isset($structure["PARAMS"]["PRICE"]))
			$structure["PARAMS"]["ONCHANGE"] = $this->createJSOnchange($id, $structure["PARAMS"]["PRICE"]);

		parent::__construct($id, $structure, $currency, $value);
		$this->params["TYPE"] = "STRING";
	}

	public static function getClassTitle()
	{
		return "Подъём на этаж";
	}

	public function setValue($value)
	{
		$this->value = intval($value) >= 0 ? intval($value) : 0;
	}

	public function getCost()
	{
        if (!empty($this->value)) {
			//$extra_cost = floatval($this->getPrice())*floatval($this->value)*floatVal($this->orderWeight);        
			if (ceil($this->orderWeight) < 5000) {
				//$extra_cost = floatval($this->getPrice())*2 + floatval($this->getPrice())/10*floatval($this->value)*ceil($this->orderWeight*10);
				$extra_cost = 3000 + 200 * $this->value * ceil($this->orderWeight / 100);
			} else {
				//$extra_cost = floatval($this->getPrice())*2 + floatval($this->getPrice())/10*floatval($this->value)*50 + floatval($this->getPrice())/10/4*floatval($this->value)*(ceil($this->orderWeight*10)-50);
				$extra_cost = 3000 + 50 * $this->value * ceil($this->orderWeight / 100);
			}
		}

		return  $extra_cost;
	}

	public static function getAdminParamsName()
	{		
        return "Цена за подъём 1 тонны на 1 этаж";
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
		return "BX.onCustomEvent('onDeliveryExtraServiceValueChange', [{'id' : '".$id."', 'value': this.value, 'price': this.value*parseFloat('".$price."')*parseFloat('".$this->orderWeight."')}]);";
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

    public function getPrintValue()
	{
		return $this->getCost();
	}
}
?>
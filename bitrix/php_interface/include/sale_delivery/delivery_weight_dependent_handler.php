<?

namespace Sale\Handlers\Delivery;

use Bitrix\Sale\Delivery\CalculationResult;
use Bitrix\Sale\Delivery\Services\Base;

class CustomHandler extends Base
{
	public static function getClassTitle()
	{
		return 'Автомобильная доставка OSB';
	}

	public static function getClassDescription()
	{
		return 'Доставка зависящая от расстояния (OSB)';
	}

	protected function calculateConcrete(\Bitrix\Sale\Shipment $shipment)
	{
		$DISTANCE = 0;
		$order = $shipment->getCollection()->getOrder();
		$props = $order->getPropertyCollection()->getArray()['properties']; 
		if (isset($props) && is_array($props)) {
			foreach ($props as $prop) {
				if ($prop['CODE'] == $this->config["MAIN"]["OSB_DISTANCE_ORDER_FIELD"]) {
					$DISTANCE = $prop['VALUE'][0];
					break;
				}
			}
		}

		$result = new CalculationResult();
		$price = floatval( $this->config["MAIN"]["OSB_BASE_PRICE"] + ($this->config["MAIN"]["OSB_PRICE_PER_KILOMETER"] * $DISTANCE) );
		$result->setDeliveryPrice(roundEx($price, 2));

		return $result;
	}

	protected function getConfigStructure()
	{
		return array(
			"MAIN" => array(
				"TITLE" => 'Настройка обработчика',
				"DESCRIPTION" => 'Настройка обработчика',
				"ITEMS" => array(
					"OSB_BASE_PRICE" => array(
						"NAME" => 'Базовая ставка',
						"TYPE" => "NUMBER",
						"MIN" => 0,
						"DEFAULT" => '0',
					),
					"OSB_PRICE_PER_KILOMETER" => array(
						"TYPE" => "NUMBER",
						"MIN" => 0,
						"NAME" => 'Стоимость километра',
						"DEFAULT" => '0',
					),
					"OSB_DISTANCE_ORDER_FIELD" => array(
						"NAME" => 'Поле заказа с расстоянием',
						"TYPE" => "STRING",
					),
				)
			)
		);
	}

	public function isCalculatePriceImmediately()
	{
		return true;
	}

	public static function whetherAdminExtraServicesShow()
	{
		return true;
	}
}

?>
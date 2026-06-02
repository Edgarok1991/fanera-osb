<?
require_once(dirname(__FILE__) . DIRECTORY_SEPARATOR . 'bitrix/modules/main/include/prolog_before.php');

use Bitrix\Main\Loader;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Objectify\EntityObject;
use Bitrix\Highloadblock\HighloadBlockTable;

Loader::includeModule('highloadblock');

/**
 * Class setMyCode
 */
class TestManager extends DataManager {
    const HL_BLOCK_NAME = 'Variantraspila';
        
    protected static $entity;
    
    public static function getEntity()
    {
        if (self::$entity === null) {
            $hlblock = HighloadBlockTable::getList([
                'filter' => ['=NAME' => self::HL_BLOCK_NAME],
                //'cache' => ['ttl' => 3600]
            ])->fetch();
            
            if (!$hlblock) {
                throw new \Bitrix\Main\SystemException('HL-блок '.self::HL_BLOCK_NAME.' не найден');
            }
            
            self::$entity = HighloadBlockTable::compileEntity($hlblock);
        }
        
        return self::$entity;
    }
    
    public static function getObjectClass()
    {
        return Row::class;
    }

    public function getTest() {
		$query = static::query();
		$query->setSelect(array('*'));
		$query->setCacheTtl(0);
		$filter = [
			'!' . "UF_NAME" => ""
		];
		$query->setFilter($filter);
		$order = ['UF_NAME' => 'ASC'];
		foreach ($fields as $field) {
			$order[$field] = 'ASC';
		}
		$query->setOrder($order);
		if ($limit > 0) {
			$query->setLimit($limit);
		}
        $result = $query->exec();
        //$result->setObjectClass(Deliverycity\Row::class);
        //$elements = $result->fetchAll();
        //$elements = $result->fetchCollection();
        
        $elements = [];
        $i=0;
        while ($element = $result->fetchObject()) {
            $element->setLangCode($langCode);
            $elements[] = $element;
			//print $element->get("UF_NAME")."<br>";
            //$row = new Row($element->collectValues());
            //$row->setMyCode("test".$i++);
            //$elements[] = $row;
        }
        
        return $elements;
    }
}

/**
 * Class Row
 */
class Row extends EntityObject {

    /** @var string */
    protected $myCode;
    
	static public $dataClass = TestManager::class;
    
    /**
     * Тест
     *
     * @param string $value
     * @return $this
     */
    public function setMyCode($value) {
        $this->myCode = $value;

        return $this;
    }
    
    public function getMyCode() {
        return $this->myCode;
    }
}

$test = new TestManager();
$elements = $test->getTest();
foreach ($elements as $element) {
	print $element->get("UF_NAME").$element->getMyCode()."<br>";
}
?>
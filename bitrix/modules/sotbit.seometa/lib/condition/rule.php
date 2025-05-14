<?
namespace Sotbit\Seometa\Condition;

use Sotbit\Seometa\Property\PropertyCollection;
use Sotbit\Seometa\Property\PropertySet;
use Sotbit\Seometa\Property\PropertySetCollection;
use Sotbit\Seometa\Property\PropertySetEntity;

class Rule {
    private array $checkedProps = [];

    public function parse(Condition $condition, $siteID) {
        $rule = unserialize($condition->RULE, ['allowed_classes' => false]);
        $cond = new \Sotbit\Seometa\Helper\Condition();
        $openCond = $cond->openGroups($rule);

        return $this->mapPropertySet($openCond['CHILDREN'], $siteID, $condition->REINDEX, $openCond['DATA']['All']);
    }

    private function checkCondition($condition, $siteID) {
        return !isset($this->checkedProps[$condition['CLASS_ID'] . ':' . $siteID]);
    }

    private function saveContition($condition, $siteID) {
        if($condition['DATA']['value'] === '') {
            $this->checkedProps[$condition['CLASS_ID'] . ':' . $siteID] = true;
        }
    }

    private function isConditionRepeated($condition, $siteID) {
        $result = true;
        if($this->checkCondition($condition, $siteID)) {
            $this->saveContition($condition, $siteID);
            $result = false;
        }

        return $result;
    }

    private function mapPropertySet(array &$conditions, $siteID, $reindex, $condType) {
        $propertySetCollection = new PropertySetCollection();
        foreach ($conditions as $conditionSet) {
            $propertySet = new PropertySet();
            if (!$conditionSet) {
                return null;
            }

            foreach ($conditionSet as $key => $condition) {
                if($this->isConditionRepeated($condition, $siteID) && $reindex !== true && $condType === "AND") {
                    if(count($conditionSet) - 1 !== $key) {
                        continue;
                    }

                    continue 2;
                }

                $propertySetEntity = new PropertySetEntity($condition);
                $propertySet->add($propertySetEntity);
            }

            $propertySetCollection->addSet($propertySet);
        }

        return $propertySetCollection;
    }
}
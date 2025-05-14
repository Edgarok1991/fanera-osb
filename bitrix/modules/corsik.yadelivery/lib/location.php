<?php

namespace Corsik\YaDelivery;

use CSaleLocation;
use Bitrix\Main\Loader;
use Bitrix\Main\Diag\Debug;
use Bitrix\Main\Config\Option;
use Bitrix\Main\SystemException;
use Bitrix\Main\LoaderException;
use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ArgumentException;
use Bitrix\Sale\Location as BxLocation;
use Bitrix\Main\ObjectPropertyException;

class Location
{
    public $module_id = 'corsik.yadelivery';
    private $log_path = "";

    public function __construct()
    {
        $this->log_path = Option::get($this->module_id, "log_path");
        Loader::includeModule('sale');
        Loader::includeModule($this->module_id);
    }

    /**
     * @param $post
     * @return array|bool
     * @throws ArgumentException
     * @throws LoaderException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    function getLocation($post)
    {
        array_walk($post, [$this, 'unEscape']);
        $delivery = $post['DELIVERY'];
        $personType = $post['PERSON_TYPE'];
        unset($post['DELIVERY']);
        unset($post['PERSON_TYPE']);

        if (Option::get($this->module_id, "enable_location_options_" . $personType) == 'Y') {
            if (CSaleLocation::isLocationProEnabled()) {
                $arResult = $this->getLocationRecursive($post);
                if (!$arResult) {
                    Debug::writeToFile($post, "(" . date("d.m.Y H:i:s") . ") Location", $this->log_path);
                    return $delivery[0];
                }

                foreach ($delivery as $d) {
                    if (Handler::checkLocation($arResult['CODE'], $d)) {
                        $arResult['DELIVERY'] = $d;
                        break;
                    } else {
                        $arResult['DELIVERY'] = 'N';
                    }
                }
                return $arResult;
            } else {
                return $delivery[0];
            }
        } else {
            return $delivery[0];
        }
    }

    /**
     * ���������� ��������� ��� �������������� �� �����
     * @param $post
     * @return array
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    function getLocationRecursive($post): array
    {
        Debug::dumpToFile($post, "( " . date("H:i:s") . ")", "/pub/log_dadata.txt");
        if (!empty($post['CITY']['query']) || !empty($post['SUBREGION']['query'])) {
            if (!empty($post['CITY']['query'])) {
                $query = $post['CITY']['query'];
                $type = $post['CITY']['type'];
                $options = $post['SUBREGION']['query'] ?? $post['REGION']['query'];
            } elseif (!empty($post['SUBREGION']['query'])) {
                $query = $post['SUBREGION']['query'];
                $type = $post['SUBREGION']['type'];
                $options = $post['REGION']['query'];
            }
        } elseif ($post['REGION']['query']) {
            $query = "%{$post['REGION']['query']}";
            $type = $post['REGION']['type'];
        } else if (empty($post)) {
            return [];
        }

        $result = $this->getLocCode($query, $type, $options);

        if (!$result && !empty($post)) {
            array_shift($post);
            return $this->getLocationRecursive($post);
        } else {
            return $result;
        }
    }

    /**
     * �������� ��� ��������������
     * @param $needle
     * @param $type
     * @param null $options
     * @return array|bool|false
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getLocCode($needle, $type, $options = null)
    {
        $type = $this->getLocType($type);
        $filter = ['NAME.NAME' => $needle, 'TYPE_ID' => $type, '=PARENTS.NAME.LANGUAGE_ID' => LANGUAGE_ID];
        if ($options) {
            $option = explode(' - ', $options);
            $filter = array_merge($filter, ['?PARENTS.NAME.NAME' => '%' . $option[0]]);
        }
        $select = ['CODE', 'ID'];
        $code = BxLocation\LocationTable::getList(['filter' => $filter, 'select' => $select])->fetchRaw();
        return $code ?? false;
    }

    /**
     * �������� ��� ��������������
     * @param $type
     * @return array|false
     * @throws ArgumentException
     * @throws ObjectPropertyException
     * @throws SystemException
     */
    private function getLocType($type)
    {
        return BxLocation\TypeTable::getList(['filter' => ['=CODE' => $type], 'select' => ['ID']])->fetch();
    }

    /**
     * @param $post
     * @param $key
     */
    private function unEscape(&$post, $key)
    {
        global $APPLICATION;
        if ($key !== 'DELIVERY' && $key !== 'PERSON_TYPE' && $post) {
            $post = [
                'type' => $APPLICATION->UnJSEscape(trim($key)),
                'query' => $APPLICATION->UnJSEscape(trim($post)) . '%'
            ];
        }
    }

}

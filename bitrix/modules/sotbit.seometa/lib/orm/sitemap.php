<?
namespace Sotbit\Seometa\Orm;

use Bitrix\Main\Localization\Loc;

Loc::loadMessages(__FILE__);
class SitemapTable extends \DataManagerEx_SeoMeta
{
	public static function getFilePath()
	{
		return __FILE__;
	}

	public static function getTableName()
	{
		return 'b_sotbit_seometa_sitemaps';
	}

	public static function getMap() 
	{
		return array(
			'ID' => array( 
				'data_type' => 'integer',
				'primary' => true,
				'autocomplete' => true,
			),
			'TIMESTAMP_CHANGE' => array(
				'data_type' => 'datetime'
			),
			'SITE_ID' => array(
				'data_type' => 'string',
				'required' => true,
			),
			'NAME' => array(
				'data_type' => 'string',
				'required' => true,
				'title' => Loc::getMessage('SITEMAP_NAME_TITLE'),
			),
			'DATE_RUN' => array(
				'data_type' => 'datetime',
			),
			'SETTINGS' => array(
				'data_type' => 'text',
			),
		);
	}

    public static function deleteAgent($id)
    {
        \CModule::IncludeModule('main');
        $xmlWriterAgentChpuWithRegenerate = \CAgent::GetList(array(), array("NAME"=>"\Sotbit\Seometa\Agent::xmlWriterAgentChpuWithRegenerate({$id});"))->Fetch();
        $xmlWriterAgentChpuNotRegenerate = \CAgent::GetList(array(), array("NAME"=>"\Sotbit\Seometa\Agent::xmlWriterAgentChpuNotRegenerate($id);"))->Fetch();
        if($xmlWriterAgentChpuWithRegenerate){
            \CAgent::Delete($xmlWriterAgentChpuWithRegenerate["ID"]);
        }
        if ($xmlWriterAgentChpuNotRegenerate){
            \CAgent::Delete($xmlWriterAgentChpuNotRegenerate["ID"]);
        }
    }

    public static function deleteAgentAction($id)
    {
        is_array($id) ? array_map(fn($item) => self::deleteAgent($item), $id) : self::deleteAgent($id);
    }
}

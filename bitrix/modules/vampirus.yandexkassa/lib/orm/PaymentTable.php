<?php
namespace VampiRUS\Yookassa\Orm;

use Bitrix\Main\Localization\Loc;
use Bitrix\Main\ORM\Data\DataManager;
use Bitrix\Main\ORM\Fields\DatetimeField;
use Bitrix\Main\ORM\Fields\FloatField;
use Bitrix\Main\ORM\Fields\IntegerField;
use Bitrix\Main\ORM\Fields\StringField;
use Bitrix\Main\ORM\Fields\TextField;
use Bitrix\Main\ORM\Fields\Validators\LengthValidator;

/**
 * Class PaymentTable
 *
 * Fields:
 * <ul>
 * <li> id string(36) mandatory
 * <li> order_id int mandatory
 * <li> payment_id int mandatory
 * <li> status string(20) mandatory
 * <li> refundable int optional default 0
 * <li> rrn string(12) optional
 * <li> receipt text mandatory
 * <li> date datetime mandatory
 * <li> extra text optional
 * <li> amount double mandatory
 * <li> second int optional default 0
 * <li> saved int optional default 0
 * <li> expires_at datetime optional
 * <li> hold int optional default 0
 * </ul>
 *
 * @package VampiRUS\Yookassa\Orm
 **/

class PaymentTable extends DataManager
{
	/**
	 * Returns DB table name for entity.
	 *
	 * @return string
	 */
	public static function getTableName()
	{
		return 'vampirus_yandexkassa_new';
	}

	/**
	 * Returns entity map definition.
	 *
	 * @return array
	 */
	public static function getMap()
	{
		return [
			new StringField(
				'id',
				[
					'primary' => true,
					'validation' => function()
					{
						return[
							new LengthValidator(null, 36),
						];
					},
					'title' => Loc::getMessage('NEW_ENTITY_ID_FIELD'),
				]
			),
			new IntegerField(
				'order_id',
				[
					'required' => true,
					'title' => Loc::getMessage('NEW_ENTITY_ORDER_ID_FIELD'),
				]
			),
			new IntegerField(
				'payment_id',
				[
					'required' => true,
					'title' => Loc::getMessage('NEW_ENTITY_PAYMENT_ID_FIELD'),
				]
			),
			new StringField(
				'status',
				[
					'required' => true,
					'validation' => function()
					{
						return[
							new LengthValidator(null, 20),
						];
					},
					'title' => Loc::getMessage('NEW_ENTITY_STATUS_FIELD'),
				]
			),
			new IntegerField(
				'refundable',
				[
					'default' => 0,
					'title' => Loc::getMessage('NEW_ENTITY_REFUNDABLE_FIELD'),
				]
			),
			new StringField(
				'rrn',
				[
					'validation' => function()
					{
						return[
							new LengthValidator(null, 12),
						];
					},
					'title' => Loc::getMessage('NEW_ENTITY_RRN_FIELD'),
				]
			),
			new TextField(
				'receipt',
				[
					'required' => true,
					'title' => Loc::getMessage('NEW_ENTITY_RECEIPT_FIELD'),
				]
			),
			new DatetimeField(
				'date',
				[
					'required' => true,
					'title' => Loc::getMessage('NEW_ENTITY_DATE_FIELD'),
				]
			),
			new TextField(
				'extra',
				[
					'title' => Loc::getMessage('NEW_ENTITY_EXTRA_FIELD'),
				]
			),
			new FloatField(
				'amount',
				[
					'required' => true,
					'title' => Loc::getMessage('NEW_ENTITY_AMOUNT_FIELD'),
				]
			),
			new IntegerField(
				'second',
				[
					'default' => 0,
					'title' => Loc::getMessage('NEW_ENTITY_SECOND_FIELD'),
				]
			),
			new TextField(
				'articles',
				[
					'title' => Loc::getMessage('NEW_ENTITY_ARTICLES_FIELD'),
				]
			),
			new TextField(
				'articles_meta',
				[
					'title' => Loc::getMessage('NEW_ENTITY_ARTICLES_META_FIELD'),
				]
			),
			new IntegerField(
				'saved',
				[
					'default' => 0,
					'title' => Loc::getMessage('NEW_ENTITY_SAVED_FIELD'),
				]
			),
			new DatetimeField(
				'expires_at',
				[
					'title' => Loc::getMessage('NEW_ENTITY_EXPIRES_AT_FIELD'),
				]
			),
			new IntegerField(
				'hold',
				[
					'default' => 0,
					'title' => Loc::getMessage('NEW_ENTITY_HOLD_FIELD'),
				]
			),
		];
	}
}
<?php
/**
 * Provisional (pre-checkout) order numbers and raspil blank indices.
 *
 * - Number is reserved for FUSER when first item hits the basket OR when
 *   the customer calculates cutting on the raspil tab.
 * - Same number is reused while the reservation is active (edits do not change it).
 * - If the customer never places an order, the reservation is burned (number is spent).
 * - On real checkout, ACCOUNT_NUMBER is taken from the reserved value.
 * - Blank № is 1..N per distinct parent sheet position in the basket (by basket ID).
 */

if (!defined('B_PROLOG_INCLUDED') && !defined('START_EXEC_PROLOG_BEFORE_1')) {
	// Allow include from ajax without full component context.
}

use Bitrix\Main\Application;
use Bitrix\Main\Loader;

const FANERA_ORDER_NUMBER_TABLE = 'b_fanera_order_number';

/**
 * Ensure DB table exists (idempotent).
 */
function faneraOrderNumberEnsureTable(): void
{
	static $done = false;
	if ($done) {
		return;
	}
	$done = true;

	try {
		$connection = Application::getConnection();
		$helper = $connection->getSqlHelper();
		if (!$connection->isTableExists(FANERA_ORDER_NUMBER_TABLE)) {
			$connection->queryExecute(
				'CREATE TABLE ' . FANERA_ORDER_NUMBER_TABLE . ' (
					ID INT NOT NULL AUTO_INCREMENT,
					NUMBER INT NOT NULL,
					FUSER_ID INT NOT NULL DEFAULT 0,
					USER_ID INT NOT NULL DEFAULT 0,
					STATUS VARCHAR(16) NOT NULL DEFAULT \'reserved\',
					ORDER_ID INT NULL,
					DATE_CREATE DATETIME NOT NULL,
					DATE_UPDATE DATETIME NOT NULL,
					PRIMARY KEY (ID),
					UNIQUE KEY ux_number (NUMBER),
					KEY ix_fuser_status (FUSER_ID, STATUS),
					KEY ix_status_date (STATUS, DATE_CREATE)
				)'
			);
		}
	} catch (\Throwable $e) {
		// ignore — next call will retry
		$done = false;
	}
}

function faneraOrderNumberSessionGet(): int
{
	$n = (int)($_SESSION['local']['provisional_order_number'] ?? 0);
	return $n > 0 ? $n : 0;
}

function faneraOrderNumberSessionSet(int $number): void
{
	if (!isset($_SESSION['local']) || !is_array($_SESSION['local'])) {
		$_SESSION['local'] = [];
	}
	$_SESSION['local']['provisional_order_number'] = $number > 0 ? $number : null;
	if ($number <= 0) {
		unset($_SESSION['local']['provisional_order_number']);
	}
}

/**
 * Current FUSER id (0 if sale module unavailable).
 */
function faneraOrderNumberFuserId(): int
{
	if (!Loader::includeModule('sale')) {
		return 0;
	}
	return (int)CSaleBasket::GetBasketUserID(true);
}

/**
 * Active reserved number for current FUSER (DB), or 0.
 */
function faneraOrderNumberFindReserved(int $fuserId): int
{
	if ($fuserId <= 0) {
		return 0;
	}
	faneraOrderNumberEnsureTable();
	try {
		$connection = Application::getConnection();
		$row = $connection->query(sprintf(
			"SELECT NUMBER FROM %s WHERE FUSER_ID = %d AND STATUS = 'reserved' ORDER BY ID DESC LIMIT 1",
			FANERA_ORDER_NUMBER_TABLE,
			$fuserId
		))->fetch();
		return $row ? (int)$row['NUMBER'] : 0;
	} catch (\Throwable $e) {
		return 0;
	}
}

/** Next free order number across Bitrix orders + reservations. */
function faneraOrderNumberNextValue(): int
{
	faneraOrderNumberEnsureTable();
	$max = 0;
	try {
		$connection = Application::getConnection();
		$row = $connection->query(
			'SELECT GREATEST(
				IFNULL(MAX(ID), 0),
				IFNULL(MAX(CAST(ACCOUNT_NUMBER AS UNSIGNED)), 0)
			) AS M FROM b_sale_order'
		)->fetch();
		$max = max($max, (int)($row['M'] ?? 0));
		$row2 = $connection->query(
			'SELECT IFNULL(MAX(NUMBER), 0) AS M FROM ' . FANERA_ORDER_NUMBER_TABLE
		)->fetch();
		$max = max($max, (int)($row2['M'] ?? 0));
	} catch (\Throwable $e) {
		// ignore
	}
	return $max + 1;
}

/**
 * Reserve a new number or return the existing reserved one for this FUSER.
 * Idempotent — safe to call on every add-to-cart / calculate.
 */
function faneraOrderNumberEnsure(bool $forceNew = false): int
{
	$existing = faneraOrderNumberSessionGet();
	$fuserId = faneraOrderNumberFuserId();

	if (!$forceNew && $existing > 0) {
		// Validate still reserved in DB (not burned/converted).
		faneraOrderNumberEnsureTable();
		try {
			$connection = Application::getConnection();
			$row = $connection->query(sprintf(
				"SELECT NUMBER, STATUS FROM %s WHERE NUMBER = %d LIMIT 1",
				FANERA_ORDER_NUMBER_TABLE,
				$existing
			))->fetch();
			if ($row && $row['STATUS'] === 'reserved') {
				return $existing;
			}
		} catch (\Throwable $e) {
			// fall through
		}
		faneraOrderNumberSessionSet(0);
	}

	if (!$forceNew && $fuserId > 0) {
		$fromDb = faneraOrderNumberFindReserved($fuserId);
		if ($fromDb > 0) {
			faneraOrderNumberSessionSet($fromDb);
			return $fromDb;
		}
	}

	faneraOrderNumberEnsureTable();
	$userId = (int)($GLOBALS['USER'] instanceof \CUser && $GLOBALS['USER']->IsAuthorized()
		? $GLOBALS['USER']->GetID()
		: 0);
	$now = date('Y-m-d H:i:s');
	$number = faneraOrderNumberNextValue();

	try {
		$connection = Application::getConnection();
		$helper = $connection->getSqlHelper();
		$connection->queryExecute(sprintf(
			"INSERT INTO %s (NUMBER, FUSER_ID, USER_ID, STATUS, ORDER_ID, DATE_CREATE, DATE_UPDATE)
			 VALUES (%d, %d, %d, 'reserved', NULL, '%s', '%s')",
			FANERA_ORDER_NUMBER_TABLE,
			$number,
			$fuserId,
			$userId,
			$helper->forSql($now),
			$helper->forSql($now)
		));
		faneraOrderNumberSessionSet($number);
		return $number;
	} catch (\Throwable $e) {
		// Race on UNIQUE(NUMBER) — retry once with a fresh max.
		try {
			$number = faneraOrderNumberNextValue();
			$connection = Application::getConnection();
			$helper = $connection->getSqlHelper();
			$connection->queryExecute(sprintf(
				"INSERT INTO %s (NUMBER, FUSER_ID, USER_ID, STATUS, ORDER_ID, DATE_CREATE, DATE_UPDATE)
				 VALUES (%d, %d, %d, 'reserved', NULL, '%s', '%s')",
				FANERA_ORDER_NUMBER_TABLE,
				$number,
				$fuserId,
				$userId,
				$helper->forSql($now),
				$helper->forSql($now)
			));
			faneraOrderNumberSessionSet($number);
			return $number;
		} catch (\Throwable $e2) {
			return 0;
		}
	}
}

/**
 * Mark reserved number as burned (customer left without buying).
 */
function faneraOrderNumberBurn(?int $number = null): void
{
	$number = $number ?? faneraOrderNumberSessionGet();
	if ($number <= 0) {
		$number = faneraOrderNumberFindReserved(faneraOrderNumberFuserId());
	}
	if ($number <= 0) {
		faneraOrderNumberSessionSet(0);
		return;
	}

	faneraOrderNumberEnsureTable();
	try {
		$connection = Application::getConnection();
		$now = date('Y-m-d H:i:s');
		$connection->queryExecute(sprintf(
			"UPDATE %s SET STATUS = 'burned', DATE_UPDATE = '%s'
			 WHERE NUMBER = %d AND STATUS = 'reserved'",
			FANERA_ORDER_NUMBER_TABLE,
			$connection->getSqlHelper()->forSql($now),
			$number
		));
	} catch (\Throwable $e) {
		// ignore
	}
	faneraOrderNumberSessionSet(0);
}

/**
 * Attach reserved number to a real Bitrix order (checkout).
 */
function faneraOrderNumberConvertToOrder(int $orderId): ?int
{
	$number = faneraOrderNumberSessionGet();
	if ($number <= 0) {
		$number = faneraOrderNumberFindReserved(faneraOrderNumberFuserId());
	}
	if ($number <= 0 || $orderId <= 0) {
		return null;
	}

	faneraOrderNumberEnsureTable();
	try {
		$connection = Application::getConnection();
		// Do not reuse a number already present on another order.
		$exists = $connection->query(sprintf(
			"SELECT ID FROM b_sale_order WHERE ACCOUNT_NUMBER = '%s' LIMIT 1",
			$connection->getSqlHelper()->forSql((string)$number)
		))->fetch();
		if ($exists) {
			faneraOrderNumberBurn($number);
			return null;
		}

		$now = date('Y-m-d H:i:s');
		$connection->queryExecute(sprintf(
			"UPDATE %s SET STATUS = 'converted', ORDER_ID = %d, DATE_UPDATE = '%s'
			 WHERE NUMBER = %d AND STATUS = 'reserved'",
			FANERA_ORDER_NUMBER_TABLE,
			$orderId,
			$connection->getSqlHelper()->forSql($now),
			$number
		));
	} catch (\Throwable $e) {
		return $number;
	}

	faneraOrderNumberSessionSet(0);
	return $number;
}

/**
 * Parent (sheet) basket items for current FUSER — excludes raspil/delivery services.
 * @return list<array{ID:int, NAME:string}>
 */
function faneraOrderNumberGetParentBasketItems(): array
{
	if (!Loader::includeModule('sale')) {
		return [];
	}

	$fuserId = faneraOrderNumberFuserId();
	if ($fuserId <= 0) {
		return [];
	}

	$items = [];
	$res = CSaleBasket::GetList(
		['ID' => 'ASC'],
		[
			'FUSER_ID' => $fuserId,
			'LID' => SITE_ID,
			'ORDER_ID' => 'NULL',
		],
		false,
		false,
		['ID', 'NAME', 'PRODUCT_ID']
	);

	while ($row = $res->Fetch()) {
		$basketId = (int)$row['ID'];
		$isService = false;
		$props = CSaleBasket::GetPropsList([], ['BASKET_ID' => $basketId]);
		while ($prop = $props->Fetch()) {
			$code = (string)($prop['CODE'] ?? '');
			$val = strtoupper((string)($prop['VALUE'] ?? ''));
			if ($code === 'RASPIL_SERVICE' && $val === 'Y') {
				$isService = true;
				break;
			}
			if ($code === 'DELIVERY_SERVICE' && $val === 'Y') {
				$isService = true;
				break;
			}
		}
		if ($isService) {
			continue;
		}
		$items[] = [
			'ID' => $basketId,
			'NAME' => (string)$row['NAME'],
		];
	}

	return $items;
}

/**
 * Map parent basket item ID → blank number (1-based, by basket ID order).
 * @return array<int,int>
 */
function faneraOrderNumberGetBlankMap(): array
{
	$map = [];
	$n = 0;
	foreach (faneraOrderNumberGetParentBasketItems() as $item) {
		$n += 1;
		$map[(int)$item['ID']] = $n;
	}
	return $map;
}

function faneraOrderNumberGetBlankForBasketItem(int $basketItemId): int
{
	if ($basketItemId <= 0) {
		return 0;
	}
	$map = faneraOrderNumberGetBlankMap();
	return (int)($map[$basketItemId] ?? 0);
}

/**
 * Blank number for cutt-calc position (basket item or manual).
 * Manual / first raspil without basket → 1 (stored in session until basket parents appear).
 */
function faneraOrderNumberResolveBlank(int $basketItemId = 0, string $positionKey = ''): int
{
	if ($basketItemId > 0) {
		$n = faneraOrderNumberGetBlankForBasketItem($basketItemId);
		if ($n > 0) {
			return $n;
		}
	}

	$parents = faneraOrderNumberGetParentBasketItems();
	if ($parents) {
		// No matching parent yet — next blank after existing parents.
		return count($parents) + 1;
	}

	// Pure raspil tab (empty basket): sticky blank №1 for this session position.
	if (!isset($_SESSION['local']) || !is_array($_SESSION['local'])) {
		$_SESSION['local'] = [];
	}
	if (!isset($_SESSION['local']['raspil_blank_by_position']) || !is_array($_SESSION['local']['raspil_blank_by_position'])) {
		$_SESSION['local']['raspil_blank_by_position'] = [];
	}

	$key = $positionKey !== '' ? $positionKey : 'manual';
	if (!isset($_SESSION['local']['raspil_blank_by_position'][$key])) {
		$_SESSION['local']['raspil_blank_by_position'][$key] = 1;
	}

	return (int)$_SESSION['local']['raspil_blank_by_position'][$key];
}

/**
 * Burn provisional number when basket has no buyable parent items left.
 * Pure raspil-tab reservation (no sheets in cart) is kept until checkout or session end.
 */
function faneraOrderNumberMaybeBurnIfBasketEmpty(): void
{
	$parents = faneraOrderNumberGetParentBasketItems();
	if (count($parents) > 0) {
		return;
	}

	$number = faneraOrderNumberSessionGet();
	if ($number <= 0) {
		$number = faneraOrderNumberFindReserved(faneraOrderNumberFuserId());
	}
	if ($number <= 0) {
		return;
	}

	$hadBasket = !empty($_SESSION['local']['had_basket_order_number']);
	$raspilActive = !empty($_SESSION['local']['raspil_number_active']);

	if ($hadBasket) {
		faneraOrderNumberBurn($number);
		unset($_SESSION['local']['had_basket_order_number'], $_SESSION['local']['raspil_number_active'], $_SESSION['local']['raspil_blank_by_position']);
		return;
	}

	if (!$raspilActive) {
		faneraOrderNumberBurn($number);
	}
}

function faneraOrderNumberMarkRaspilActive(): void
{
	if (!isset($_SESSION['local']) || !is_array($_SESSION['local'])) {
		$_SESSION['local'] = [];
	}
	$_SESSION['local']['raspil_number_active'] = 1;
}

function faneraOrderNumberMarkBasketActive(): void
{
	if (!isset($_SESSION['local']) || !is_array($_SESSION['local'])) {
		$_SESSION['local'] = [];
	}
	$_SESSION['local']['had_basket_order_number'] = 1;
}

/**
 * Remember which entry-point touched the reservation.
 * Never creates a new number — only updates session flags.
 * If the cart already has sheet items, basket flag is always set.
 */
function faneraOrderNumberTouchSource(string $source): void
{
	$source = mb_strtolower(trim($source));
	if ($source === 'basket') {
		faneraOrderNumberMarkBasketActive();
	} else {
		faneraOrderNumberMarkRaspilActive();
	}
	if (count(faneraOrderNumberGetParentBasketItems()) > 0) {
		faneraOrderNumberMarkBasketActive();
	}
}

/**
 * Single entry for “first basket add OR first raspil calculate”.
 * Always returns the same reserved number for the current FUSER.
 */
function faneraOrderNumberEnsureOnce(string $source = 'raspil'): int
{
	$number = faneraOrderNumberEnsure(false);
	if ($number > 0) {
		faneraOrderNumberTouchSource($source);
	}
	return $number;
}

/**
 * Event: custom ACCOUNT_NUMBER from reservation.
 * @return int|string|false
 */
function faneraOnBeforeOrderAccountNumberSet($orderId, $type)
{
	$number = faneraOrderNumberConvertToOrder((int)$orderId);
	if ($number && $number > 0) {
		unset($_SESSION['local']['raspil_number_active'], $_SESSION['local']['raspil_blank_by_position']);
		return (string)$number;
	}
	return false;
}

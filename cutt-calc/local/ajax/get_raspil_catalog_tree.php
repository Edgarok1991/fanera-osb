<?php
define('STATISTIC_SKIP_ACTIVITY_CHECK', true);
define('NO_KEEP_STATISTIC', true);
define('NO_AGENT_STATISTIC', true);
define('NO_AGENT_CHECK', true);
define('DisableEventsCheck', true);

require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';
require __DIR__ . '/catalog_raspil_helpers.php';

use Bitrix\Main\Loader;
use Bitrix\Main\Web\Json;

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');
header('Pragma: no-cache');

if (!Loader::includeModule('iblock') || !Loader::includeModule('catalog')) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не удалось подключить модули Bitrix',
  ]);
  die();
}

try {
  $categories = faneraRaspilGetCatalogTree();
  echo Json::encode([
    'status' => 'ok',
    'categories' => $categories,
  ]);
} catch (Throwable $e) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не удалось загрузить дерево каталога',
  ]);
}
die();

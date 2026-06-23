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

if (!Loader::includeModule('iblock') || !Loader::includeModule('catalog')) {
  echo Json::encode([
    'status' => 'error',
    'message' => 'Не удалось подключить модули Bitrix',
  ]);
  die();
}

$sectionId = (int)($_GET['sectionId'] ?? $_POST['sectionId'] ?? 0);

echo Json::encode([
  'status' => 'ok',
  'categories' => faneraRaspilGetCategories(),
  'sorts' => $sectionId > 0 ? faneraRaspilGetSortsForSection($sectionId) : [],
]);
die();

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
$sortEnumId = (int)($_GET['sortEnumId'] ?? $_POST['sortEnumId'] ?? 0);
$sheetLength = (int)($_GET['sheetLength'] ?? $_POST['sheetLength'] ?? 0);
$sheetWidth = (int)($_GET['sheetWidth'] ?? $_POST['sheetWidth'] ?? 0);

$categories = faneraRaspilGetCategories();
$sorts = [];
$formats = [];
$thicknesses = [];

if ($sectionId > 0) {
  $config = faneraRaspilGetCategoryConfig($sectionId);
  $sorts = faneraRaspilGetSortsForSection($sectionId);

  // If the category is marked as needing sort but products have no sort values
  // (e.g. bakelite plywood), skip sort and expose format/thickness directly.
  $requiresSort = !empty($config['requiresSort']) && count($sorts) > 0;

  $formatSortId = ($requiresSort && $sortEnumId > 0) ? $sortEnumId : 0;
  if ($requiresSort && $sortEnumId <= 0) {
    $formats = [];
  } else {
    $formats = faneraRaspilGetFormatsForSection($sectionId, $formatSortId);
  }

  if ($requiresSort && $sortEnumId <= 0) {
    $thicknesses = [];
  } else {
    $thicknesses = faneraRaspilGetThicknessesForSection(
      $sectionId,
      $formatSortId,
      $sheetLength,
      $sheetWidth
    );
  }
}

echo Json::encode([
  'status' => 'ok',
  'categories' => $categories,
  'sorts' => $sorts,
  'formats' => $formats,
  'thicknesses' => $thicknesses,
]);
die();

<?php

const FANERA_CATALOG_IBLOCK_ID = 18;
const FANERA_ROOT_SECTION_ID = 205;
const RASPIL_OSB_SECTION_ID = 206;
const RASPIL_DVP_SECTION_ID = 208;
/** Bakelite plywood: variants ФБВ / ФБС live in child sections. */
const RASPIL_BAKELITE_SECTION_ID = 209;
const RASPIL_FK_SECTION_ID = 211;
const RASPIL_FSF_SECTION_ID = 250;
const RASPIL_FSF_BIRCH_SECTION_ID = 220;
const RASPIL_FSF_CONIFER_SECTION_ID = 229;
const RASPIL_LAMINATED_SECTION_ID = 210;
const RASPIL_HPL_SECTION_ID = 258;

const FANERA_PROP_SORT = 'SORT_FANERY';
const FANERA_PROP_FORMAT = 'FORMAT_FANERY';
const FANERA_PROP_THICKNESS = 'TOLSHCHINA_FANERY';
const FANERA_PROP_COLOR = 'TSVET';

if (!function_exists('faneraRaspilSectionBelongsTo')) {
  function faneraRaspilSectionBelongsTo(int $sectionId, int $rootSectionId): bool
  {
    if ($sectionId <= 0 || $rootSectionId <= 0) {
      return false;
    }

    if ($sectionId === $rootSectionId) {
      return true;
    }

    $parentId = $sectionId;
    while ($parentId > 0) {
      $section = CIBlockSection::GetByID($parentId)->Fetch();
      if (!$section) {
        return false;
      }

      $parentId = (int)($section['IBLOCK_SECTION_ID'] ?? 0);
      if ($parentId === $rootSectionId) {
        return true;
      }
    }

    return false;
  }
}

if (!function_exists('faneraRaspilGetCategoryConfig')) {
  /**
   * @return array<string, mixed>|null
   */
  function faneraRaspilGetCategoryConfig(int $sectionId): ?array
  {
    static $cache = [];

    if ($sectionId <= 0) {
      return null;
    }

    if (isset($cache[$sectionId])) {
      return $cache[$sectionId];
    }

    $section = CIBlockSection::GetByID($sectionId)->Fetch();
    if (!$section || (int)($section['IBLOCK_ID'] ?? 0) !== FANERA_CATALOG_IBLOCK_ID) {
      return null;
    }

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_OSB_SECTION_ID)) {
      return $cache[$sectionId] = [
        'materialType' => 'osb',
        'sortProperty' => 'BREND',
        'formatProperty' => 'FORMAT_OSB',
        'thicknessProperty' => 'TOLSHCHINA_OSB',
        'sortLabel' => 'Бренд',
        'requiresSort' => true,
        'priceUnit' => 'шт',
      ];
    }

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_DVP_SECTION_ID)) {
      return $cache[$sectionId] = [
        'materialType' => 'dvp',
        'sortProperty' => null,
        'formatProperty' => 'FORMAT_PLITY',
        'thicknessProperty' => 'TOLSHCHINA_PLITY',
        'sortLabel' => null,
        'requiresSort' => false,
        'priceUnit' => 'шт',
      ];
    }

    if (faneraRaspilSectionBelongsTo($sectionId, FANERA_ROOT_SECTION_ID)) {
      // Bakelite: ФБВ / ФБС are subsections, not SORT_FANERY values.
      if ((int)$sectionId === RASPIL_BAKELITE_SECTION_ID) {
        return $cache[$sectionId] = [
          'materialType' => 'fanera',
          'sortProperty' => null,
          'variantSource' => 'subsections',
          'formatProperty' => FANERA_PROP_FORMAT,
          'thicknessProperty' => FANERA_PROP_THICKNESS,
          'sortLabel' => 'Вид',
          'requiresSort' => true,
          'priceUnit' => 'лист',
        ];
      }

      // HPL plywood is sold by color; grade is unused ("не указан").
      if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_HPL_SECTION_ID)) {
        return $cache[$sectionId] = [
          'materialType' => 'fanera',
          'sortProperty' => FANERA_PROP_COLOR,
          'formatProperty' => FANERA_PROP_FORMAT,
          'thicknessProperty' => FANERA_PROP_THICKNESS,
          'sortLabel' => 'Цвет',
          'requiresSort' => true,
          'priceUnit' => 'лист',
        ];
      }

      return $cache[$sectionId] = [
        'materialType' => 'fanera',
        'sortProperty' => FANERA_PROP_SORT,
        'formatProperty' => FANERA_PROP_FORMAT,
        'thicknessProperty' => FANERA_PROP_THICKNESS,
        'sortLabel' => 'Сорт',
        'requiresSort' => true,
        'priceUnit' => 'лист',
      ];
    }

    return null;
  }
}

if (!function_exists('faneraRaspilUsesSubsectionVariants')) {
  function faneraRaspilUsesSubsectionVariants(?array $config): bool
  {
    return is_array($config) && (($config['variantSource'] ?? '') === 'subsections');
  }
}

if (!function_exists('faneraRaspilFormatSubsectionVariantName')) {
  function faneraRaspilFormatSubsectionVariantName(string $sectionName): string
  {
    $name = trim($sectionName);
    if ($name === '') {
      return '';
    }

    // "Фанера ФБВ" / "Фанера ФБС" → "ФБВ" / "ФБС"
    if (preg_match('/^фанера\s+(.+)$/ui', $name, $matches)) {
      $short = trim((string)($matches[1] ?? ''));
      if ($short !== '') {
        return $short;
      }
    }

    return $name;
  }
}

if (!function_exists('faneraRaspilIsDirectChildSection')) {
  function faneraRaspilIsDirectChildSection(int $childSectionId, int $parentSectionId): bool
  {
    if ($childSectionId <= 0 || $parentSectionId <= 0 || $childSectionId === $parentSectionId) {
      return false;
    }

    $section = CIBlockSection::GetByID($childSectionId)->Fetch();
    if (!$section || (int)($section['IBLOCK_ID'] ?? 0) !== FANERA_CATALOG_IBLOCK_ID) {
      return false;
    }

    return (int)($section['IBLOCK_SECTION_ID'] ?? 0) === $parentSectionId;
  }
}

if (!function_exists('faneraRaspilCollectFormatsForSectionScope')) {
  /**
   * Formats + thicknesses for products inside one section (with subsections).
   *
   * @return array<int, array{key:string,label:string,length:int,width:int,thicknesses:array<int,int|float>}>
   */
  function faneraRaspilCollectFormatsForSectionScope(int $sectionId, array $config): array
  {
    $formatProperty = (string)($config['formatProperty'] ?? '');
    $thicknessProperty = (string)($config['thicknessProperty'] ?? '');
    if ($sectionId <= 0 || $formatProperty === '' || $thicknessProperty === '') {
      return [];
    }

    $formatsMap = [];
    $rsElements = CIBlockElement::GetList(
      ['ID' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => $sectionId,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'ACTIVE' => 'Y',
        'ACTIVE_DATE' => 'Y',
      ],
      false,
      false,
      ['ID', 'PROPERTY_' . $formatProperty, 'PROPERTY_' . $thicknessProperty]
    );

    while ($row = $rsElements->Fetch()) {
      $formatRaw = trim((string)($row['PROPERTY_' . $formatProperty . '_VALUE'] ?? ''));
      $parsedFormat = faneraRaspilParseFormatLabel($formatRaw);
      if (!$parsedFormat) {
        continue;
      }

      $thicknessRaw = trim((string)($row['PROPERTY_' . $thicknessProperty . '_VALUE'] ?? ''));
      $thickness = faneraRaspilNormalizeThicknessValue($thicknessRaw);
      if ($thickness === null) {
        continue;
      }

      $length = (int)$parsedFormat['length'];
      $width = (int)$parsedFormat['width'];
      $formatKey = $length . 'x' . $width;

      if (!isset($formatsMap[$formatKey])) {
        $formatsMap[$formatKey] = [
          'key' => $formatKey,
          'label' => $length . ' × ' . $width,
          'length' => $length,
          'width' => $width,
          'thicknesses' => [],
        ];
      }

      $formatsMap[$formatKey]['thicknesses'][(string)$thickness] = $thickness;
    }

    $formats = array_values($formatsMap);
    foreach ($formats as &$formatRow) {
      $thicknesses = array_values($formatRow['thicknesses']);
      usort($thicknesses, static fn($a, $b) => (float)$a <=> (float)$b);
      $formatRow['thicknesses'] = $thicknesses;
    }
    unset($formatRow);

    usort($formats, static function ($a, $b) {
      if ($a['length'] === $b['length']) {
        return $a['width'] <=> $b['width'];
      }
      return $a['length'] <=> $b['length'];
    });

    return $formats;
  }
}

if (!function_exists('faneraRaspilGetSubsectionVariantRows')) {
  /**
   * @return array<int, array{id:int,name:string}>
   */
  function faneraRaspilGetSubsectionVariantRows(int $sectionId): array
  {
    if ($sectionId <= 0) {
      return [];
    }

    $rows = [];
    $rsSections = CIBlockSection::GetList(
      ['SORT' => 'ASC', 'NAME' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => $sectionId,
        'ACTIVE' => 'Y',
        'GLOBAL_ACTIVE' => 'Y',
      ],
      false,
      ['ID', 'NAME']
    );

    while ($section = $rsSections->Fetch()) {
      $childId = (int)($section['ID'] ?? 0);
      $name = faneraRaspilFormatSubsectionVariantName((string)($section['NAME'] ?? ''));
      if ($childId <= 0 || $name === '') {
        continue;
      }
      $rows[] = [
        'id' => $childId,
        'name' => $name,
      ];
    }

    return $rows;
  }
}

if (!function_exists('faneraRaspilBuildSubsectionVariantTree')) {
  /**
   * @return array{requiresSort:bool,sorts:array<int,array{id:int,name:string,formats:array}>}
   */
  function faneraRaspilBuildSubsectionVariantTree(int $sectionId, array $config): array
  {
    $sorts = [];
    foreach (faneraRaspilGetSubsectionVariantRows($sectionId) as $variant) {
      $formats = faneraRaspilCollectFormatsForSectionScope((int)$variant['id'], $config);
      if (!$formats) {
        continue;
      }
      $sorts[] = [
        'id' => (int)$variant['id'],
        'name' => (string)$variant['name'],
        'formats' => $formats,
      ];
    }

    usort($sorts, static fn($a, $b) => strcmp((string)$a['name'], (string)$b['name']));

    return [
      'requiresSort' => count($sorts) > 0,
      'sorts' => $sorts,
    ];
  }
}

if (!function_exists('faneraRaspilResolveSubsectionVariantForProduct')) {
  /**
   * Map product → child section id under category (e.g. 236 ФБВ under 209).
   */
  function faneraRaspilResolveSubsectionVariantForProduct(int $categorySectionId, int $productId): int
  {
    if ($categorySectionId <= 0 || $productId <= 0) {
      return 0;
    }

    $variantIds = [];
    foreach (faneraRaspilGetSubsectionVariantRows($categorySectionId) as $variant) {
      $variantIds[(int)$variant['id']] = true;
    }
    if (!$variantIds) {
      return 0;
    }

    $rsGroups = CIBlockElement::GetElementGroups($productId, true, ['ID', 'IBLOCK_SECTION_ID']);
    while ($group = $rsGroups->Fetch()) {
      $groupId = (int)($group['ID'] ?? 0);
      if ($groupId > 0 && isset($variantIds[$groupId])) {
        return $groupId;
      }
    }

    $element = CIBlockElement::GetList(
      [],
      ['ID' => $productId, 'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID],
      false,
      ['nTopCount' => 1],
      ['ID', 'IBLOCK_SECTION_ID']
    )->Fetch();
    if ($element) {
      $directSectionId = (int)($element['IBLOCK_SECTION_ID'] ?? 0);
      if ($directSectionId > 0 && isset($variantIds[$directSectionId])) {
        return $directSectionId;
      }
    }

    return 0;
  }
}

if (!function_exists('faneraRaspilAppendCategoryMeta')) {
  /**
   * @param array<string, mixed> $category
   * @return array<string, mixed>
   */
  function faneraRaspilAppendCategoryMeta(array $category): array
  {
    $sectionId = (int)($category['id'] ?? 0);
    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config) {
      return $category;
    }

    $requiresSort = !empty($config['requiresSort']);
    // Categories like plain DVP have format/thickness but no sort values —
    // treat them as "sort not required" so the UI can skip to format + thickness.
    // Bakelite uses subsection variants (ФБВ/ФБС) — keep requiresSort when variants exist.
    if ($requiresSort && $sectionId > 0 && !faneraRaspilGetSortsForSection($sectionId)) {
      $requiresSort = false;
    }

    return array_merge($category, [
      'materialType' => (string)$config['materialType'],
      'sortLabel' => $config['sortLabel'],
      'requiresSort' => $requiresSort,
      'priceUnit' => (string)$config['priceUnit'],
      'variantSource' => (string)($config['variantSource'] ?? ''),
    ]);
  }
}

if (!function_exists('faneraRaspilGetCategories')) {
  /**
   * @return array<int, array{id: int, code: string, name: string, materialType?: string, sortLabel?: string|null, requiresSort?: bool, priceUnit?: string}>
   */
  function faneraRaspilGetCategories(): array
  {
    $categories = [];
    $rsSections = CIBlockSection::GetList(
      ['SORT' => 'ASC', 'NAME' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => FANERA_ROOT_SECTION_ID,
        'ACTIVE' => 'Y',
        'GLOBAL_ACTIVE' => 'Y',
      ],
      false,
      ['ID', 'NAME', 'CODE']
    );

    while ($section = $rsSections->Fetch()) {
      $sectionId = (int)$section['ID'];
      if ($sectionId <= 0) {
        continue;
      }

      // Catalog splits FSF into birch and conifer; expose those as calculator categories.
      if ($sectionId === RASPIL_FSF_SECTION_ID) {
        $rsFsfChildren = CIBlockSection::GetList(
          ['SORT' => 'ASC', 'NAME' => 'ASC'],
          [
            'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
            'SECTION_ID' => $sectionId,
            'ACTIVE' => 'Y',
            'GLOBAL_ACTIVE' => 'Y',
          ],
          false,
          ['ID', 'NAME', 'CODE']
        );

        $fsfChildrenAdded = 0;
        while ($child = $rsFsfChildren->Fetch()) {
          $childId = (int)$child['ID'];
          if ($childId <= 0) {
            continue;
          }

          $categories[] = faneraRaspilAppendCategoryMeta([
            'id' => $childId,
            'code' => (string)($child['CODE'] ?? ''),
            'name' => trim((string)($child['NAME'] ?? '')),
          ]);
          $fsfChildrenAdded++;
        }

        if ($fsfChildrenAdded > 0) {
          continue;
        }
      }

      $categories[] = faneraRaspilAppendCategoryMeta([
        'id' => $sectionId,
        'code' => (string)($section['CODE'] ?? ''),
        'name' => trim((string)($section['NAME'] ?? '')),
      ]);
    }

    foreach ([RASPIL_OSB_SECTION_ID, RASPIL_DVP_SECTION_ID] as $rootSectionId) {
      $section = CIBlockSection::GetByID($rootSectionId)->Fetch();
      if (!$section || ($section['ACTIVE'] ?? 'N') !== 'Y') {
        continue;
      }

      $categories[] = faneraRaspilAppendCategoryMeta([
        'id' => $rootSectionId,
        'code' => (string)($section['CODE'] ?? ''),
        'name' => trim((string)($section['NAME'] ?? '')),
      ]);
    }

    return $categories;
  }
}

if (!function_exists('faneraRaspilFindFormatEnumIdsByProperty')) {
  /**
   * @return int[]
   */
  function faneraRaspilFindFormatEnumIdsByProperty(string $propertyCode, int $sheetLength, int $sheetWidth): array
  {
    $length = max($sheetLength, $sheetWidth);
    $width = min($sheetLength, $sheetWidth);
    if ($length <= 0 || $width <= 0 || $propertyCode === '') {
      return [];
    }

    $property = CIBlockProperty::GetList([], [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'CODE' => $propertyCode,
    ])->Fetch();
    if (!$property || empty($property['ID'])) {
      return [];
    }

    $propertyId = (int)$property['ID'];
    $rsEnums = CIBlockPropertyEnum::GetList(
      ['SORT' => 'ASC'],
      ['PROPERTY_ID' => $propertyId]
    );

    $enumIds = [];
    while ($enum = $rsEnums->Fetch()) {
      $label = mb_strtolower(trim((string)($enum['VALUE'] ?? '')));
      if (!preg_match('/(\d+)\s*[*xх×]\s*(\d+)/u', $label, $matches)) {
        continue;
      }

      $enumLength = max((int)$matches[1], (int)$matches[2]);
      $enumWidth = min((int)$matches[1], (int)$matches[2]);
      if ($enumLength === $length && $enumWidth === $width) {
        $enumIds[] = (int)$enum['ID'];
      }
    }

    return array_values(array_unique($enumIds));
  }
}

if (!function_exists('faneraRaspilFindFormatEnumIdByProperty')) {
  function faneraRaspilFindFormatEnumIdByProperty(string $propertyCode, int $sheetLength, int $sheetWidth): int
  {
    $enumIds = faneraRaspilFindFormatEnumIdsByProperty($propertyCode, $sheetLength, $sheetWidth);
    return $enumIds[0] ?? 0;
  }
}

if (!function_exists('faneraRaspilFindFormatEnumId')) {
  function faneraRaspilFindFormatEnumId(int $sheetLength, int $sheetWidth): int
  {
    return faneraRaspilFindFormatEnumIdByProperty(FANERA_PROP_FORMAT, $sheetLength, $sheetWidth);
  }
}

if (!function_exists('faneraRaspilFindThicknessEnumIdByProperty')) {
  function faneraRaspilFindThicknessEnumIdByProperty(string $propertyCode, float $thickness): int
  {
    if ($thickness <= 0 || $propertyCode === '') {
      return 0;
    }

    $property = CIBlockProperty::GetList([], [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'CODE' => $propertyCode,
    ])->Fetch();
    if (!$property || empty($property['ID'])) {
      return 0;
    }

    $propertyId = (int)$property['ID'];
    $rsEnums = CIBlockPropertyEnum::GetList(
      ['SORT' => 'ASC'],
      ['PROPERTY_ID' => $propertyId]
    );

    $bestMatchId = 0;
    $bestDiff = PHP_FLOAT_MAX;

    while ($enum = $rsEnums->Fetch()) {
      $label = trim((string)($enum['VALUE'] ?? ''));
      if (!preg_match('/^(\d+(?:[.,]\d+)?)\s*мм$/u', $label, $matches)) {
        continue;
      }

      $enumValue = (float)str_replace(',', '.', $matches[1]);
      $diff = abs($enumValue - $thickness);
      if ($diff < 0.05 && $diff < $bestDiff) {
        $bestDiff = $diff;
        $bestMatchId = (int)$enum['ID'];
      }
    }

    return $bestMatchId;
  }
}

if (!function_exists('faneraRaspilFindThicknessEnumId')) {
  function faneraRaspilFindThicknessEnumId(int $thickness): int
  {
    return faneraRaspilFindThicknessEnumIdByProperty(FANERA_PROP_THICKNESS, (float)$thickness);
  }
}

if (!function_exists('faneraRaspilIsSortNameAllowed')) {
  /**
   * Calculator picker limits. Catalog products themselves stay unchanged.
   */
  function faneraRaspilIsSortNameAllowed(int $sectionId, string $sortName): bool
  {
    $name = trim($sortName);
    if ($name === '' || $sectionId <= 0) {
      return false;
    }

    $normalized = mb_strtolower($name);

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_OSB_SECTION_ID)) {
      return $normalized === 'муром';
    }

    if (faneraRaspilSectionBelongsTo($sectionId, RASPIL_LAMINATED_SECTION_ID)) {
      return (bool)preg_match('/(?<![0-9])1\/1(?![0-9])/u', $name);
    }

    if (
      faneraRaspilSectionBelongsTo($sectionId, RASPIL_FK_SECTION_ID)
      || faneraRaspilSectionBelongsTo($sectionId, RASPIL_FSF_SECTION_ID)
    ) {
      return $normalized !== 'строительная';
    }

    return true;
  }
}

if (!function_exists('faneraRaspilIsSortEnumAllowed')) {
  function faneraRaspilIsSortEnumAllowed(int $sectionId, int $sortEnumId): bool
  {
    if ($sortEnumId <= 0) {
      return true;
    }

    $enum = CIBlockPropertyEnum::GetByID($sortEnumId);
    if (!$enum) {
      return false;
    }

    return faneraRaspilIsSortNameAllowed($sectionId, (string)($enum['VALUE'] ?? ''));
  }
}

if (!function_exists('faneraRaspilGetSortsForSection')) {
  /**
   * @return array<int, array{id: int, name: string}>
   */
  function faneraRaspilGetSortsForSection(int $sectionId): array
  {
    if ($sectionId <= 0) {
      return [];
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config || empty($config['requiresSort'])) {
      return [];
    }

    if (faneraRaspilUsesSubsectionVariants($config)) {
      return faneraRaspilGetSubsectionVariantRows($sectionId);
    }

    if (empty($config['sortProperty'])) {
      return [];
    }

    $sortProperty = (string)$config['sortProperty'];
    $sortMap = [];
    $rsElements = CIBlockElement::GetList(
      ['NAME' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => $sectionId,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'ACTIVE' => 'Y',
        'ACTIVE_DATE' => 'Y',
        '!PROPERTY_' . $sortProperty => false,
      ],
      ['PROPERTY_' . $sortProperty],
      false,
      ['ID', 'PROPERTY_' . $sortProperty]
    );

    while ($row = $rsElements->Fetch()) {
      $enumId = (int)($row['PROPERTY_' . $sortProperty . '_ENUM_ID'] ?? 0);
      $enumValue = trim((string)($row['PROPERTY_' . $sortProperty . '_VALUE'] ?? ''));
      if ($enumId <= 0 || $enumValue === '' || !faneraRaspilIsSortNameAllowed($sectionId, $enumValue)) {
        continue;
      }
      $sortMap[$enumId] = [
        'id' => $enumId,
        'name' => $enumValue,
      ];
    }

    $sorts = array_values($sortMap);
    usort($sorts, static fn($a, $b) => strcmp($a['name'], $b['name']));

    return $sorts;
  }
}

if (!function_exists('faneraRaspilParseFormatLabel')) {
  /**
   * @return array{length:int,width:int}|null
   */
  function faneraRaspilParseFormatLabel(string $label): ?array
  {
    if (!preg_match('/(\d+)\s*[*xх×]\s*(\d+)/u', mb_strtolower(trim($label)), $matches)) {
      return null;
    }

    $first = (int)$matches[1];
    $second = (int)$matches[2];
    if ($first <= 0 || $second <= 0) {
      return null;
    }

    return [
      'length' => max($first, $second),
      'width' => min($first, $second),
    ];
  }
}

if (!function_exists('faneraRaspilGetFormatsForSection')) {
  /**
   * Formats that exist on active products in the section.
   * Optional $sortEnumId narrows to one sort/brand so UI only shows real combos.
   *
   * @return array<int, array{key:string,label:string,length:int,width:int}>
   */
  function faneraRaspilGetFormatsForSection(int $sectionId, int $sortEnumId = 0): array
  {
    if ($sectionId <= 0) {
      return [];
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    $formatProperty = (string)($config['formatProperty'] ?? '');
    if (!$config || $formatProperty === '') {
      return [];
    }

    $filter = [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'SECTION_ID' => $sectionId,
      'INCLUDE_SUBSECTIONS' => 'Y',
      'ACTIVE' => 'Y',
      'ACTIVE_DATE' => 'Y',
      '!PROPERTY_' . $formatProperty => false,
    ];
    if (faneraRaspilUsesSubsectionVariants($config) && $sortEnumId > 0) {
      if (!faneraRaspilIsDirectChildSection($sortEnumId, $sectionId)) {
        return [];
      }
      $filter['SECTION_ID'] = $sortEnumId;
    } elseif (
      $sortEnumId > 0
      && !empty($config['requiresSort'])
      && !empty($config['sortProperty'])
    ) {
      if (!faneraRaspilIsSortEnumAllowed($sectionId, $sortEnumId)) {
        return [];
      }
      $filter['PROPERTY_' . $config['sortProperty']] = $sortEnumId;
    }

    $formatsMap = [];
    $rsElements = CIBlockElement::GetList(
      ['NAME' => 'ASC'],
      $filter,
      ['PROPERTY_' . $formatProperty],
      false,
      ['ID', 'PROPERTY_' . $formatProperty]
    );

    while ($row = $rsElements->Fetch()) {
      $rawValue = trim((string)($row['PROPERTY_' . $formatProperty . '_VALUE'] ?? ''));
      $parsed = faneraRaspilParseFormatLabel($rawValue);
      if (!$parsed) {
        continue;
      }

      $length = (int)$parsed['length'];
      $width = (int)$parsed['width'];
      $key = $length . 'x' . $width;
      $formatsMap[$key] = [
        'key' => $key,
        'label' => $length . ' × ' . $width,
        'length' => $length,
        'width' => $width,
      ];
    }

    $formats = array_values($formatsMap);
    usort($formats, static function ($a, $b) {
      if ($a['length'] === $b['length']) {
        return $a['width'] <=> $b['width'];
      }
      return $a['length'] <=> $b['length'];
    });

    return $formats;
  }
}

if (!function_exists('faneraRaspilGetThicknessesForSection')) {
  /**
   * Thicknesses that exist on active products in the section.
   * Optional sort / format filters keep only real Bitrix combinations.
   *
   * @return array<int, int|float>
   */
  function faneraRaspilGetThicknessesForSection(
    int $sectionId,
    int $sortEnumId = 0,
    int $sheetLength = 0,
    int $sheetWidth = 0
  ): array
  {
    if ($sectionId <= 0) {
      return [];
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    $thicknessProperty = (string)($config['thicknessProperty'] ?? '');
    if (!$config || $thicknessProperty === '') {
      return [];
    }

    $filter = [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'SECTION_ID' => $sectionId,
      'INCLUDE_SUBSECTIONS' => 'Y',
      'ACTIVE' => 'Y',
      'ACTIVE_DATE' => 'Y',
      '!PROPERTY_' . $thicknessProperty => false,
    ];
    if (faneraRaspilUsesSubsectionVariants($config) && $sortEnumId > 0) {
      if (!faneraRaspilIsDirectChildSection($sortEnumId, $sectionId)) {
        return [];
      }
      $filter['SECTION_ID'] = $sortEnumId;
    } elseif (
      $sortEnumId > 0
      && !empty($config['requiresSort'])
      && !empty($config['sortProperty'])
    ) {
      if (!faneraRaspilIsSortEnumAllowed($sectionId, $sortEnumId)) {
        return [];
      }
      $filter['PROPERTY_' . $config['sortProperty']] = $sortEnumId;
    }
    if ($sheetLength > 0 && $sheetWidth > 0 && !empty($config['formatProperty'])) {
      $formatEnumIds = faneraRaspilFindFormatEnumIdsByProperty(
        (string)$config['formatProperty'],
        $sheetLength,
        $sheetWidth
      );
      if (!$formatEnumIds) {
        return [];
      }
      $filter['PROPERTY_' . $config['formatProperty']] = count($formatEnumIds) === 1
        ? $formatEnumIds[0]
        : $formatEnumIds;
    }

    $thicknessMap = [];
    $rsElements = CIBlockElement::GetList(
      ['NAME' => 'ASC'],
      $filter,
      ['PROPERTY_' . $thicknessProperty],
      false,
      ['ID', 'PROPERTY_' . $thicknessProperty]
    );

    while ($row = $rsElements->Fetch()) {
      $rawValue = trim((string)($row['PROPERTY_' . $thicknessProperty . '_VALUE'] ?? ''));
      if (!preg_match('/(\d+(?:[.,]\d+)?)/u', $rawValue, $matches)) {
        continue;
      }

      $numeric = (float)str_replace(',', '.', $matches[1]);
      if ($numeric <= 0) {
        continue;
      }

      $normalized = round($numeric, 1);
      $mapKey = (string)$normalized;
      if (abs($normalized - round($normalized)) < 0.001) {
        $thicknessMap[$mapKey] = (int)round($normalized);
      } else {
        $thicknessMap[$mapKey] = $normalized;
      }
    }

    $thicknesses = array_values($thicknessMap);
    usort($thicknesses, static fn($a, $b) => (float)$a <=> (float)$b);

    return $thicknesses;
  }
}

if (!function_exists('faneraRaspilResolveProduct')) {
  /**
   * @return array{found: bool, productId?: int, name?: string, price?: float, currency?: string, canBuy?: bool, priceUnit?: string, message?: string}
   */
  function faneraRaspilResolveProduct(int $sectionId, int $sortEnumId, int $sheetLength, int $sheetWidth, float $thickness): array
  {
    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config) {
      return [
        'found' => false,
        'message' => 'Выбранная категория не поддерживается для распила',
      ];
    }

    if ($thickness <= 0 || $sheetLength <= 0 || $sheetWidth <= 0) {
      return [
        'found' => false,
        'message' => 'Укажите формат листа и толщину',
      ];
    }

    $requiresSort = !empty($config['requiresSort']);
    $usesSubsectionVariants = faneraRaspilUsesSubsectionVariants($config);
    if ($requiresSort && !$usesSubsectionVariants && !faneraRaspilGetSortsForSection($sectionId)) {
      $requiresSort = false;
    }

    if ($requiresSort && $sortEnumId <= 0) {
      $label = mb_strtolower((string)($config['sortLabel'] ?? 'параметр'));
      return [
        'found' => false,
        'message' => 'Укажите ' . $label,
      ];
    }

    if (
      $requiresSort
      && !$usesSubsectionVariants
      && $sortEnumId > 0
      && !faneraRaspilIsSortEnumAllowed($sectionId, $sortEnumId)
    ) {
      return [
        'found' => false,
        'message' => 'Товар с выбранными параметрами не найден в каталоге',
      ];
    }

    if ($usesSubsectionVariants) {
      if (!faneraRaspilIsDirectChildSection($sortEnumId, $sectionId)) {
        return [
          'found' => false,
          'message' => 'Укажите вид фанеры (ФБВ или ФБС)',
        ];
      }
    }

    $formatEnumIds = faneraRaspilFindFormatEnumIdsByProperty(
      (string)$config['formatProperty'],
      $sheetLength,
      $sheetWidth
    );
    if (!$formatEnumIds) {
      return [
        'found' => false,
        'message' => 'Для выбранного формата листа не найдено соответствие в каталоге',
      ];
    }

    $thicknessEnumId = faneraRaspilFindThicknessEnumIdByProperty(
      (string)$config['thicknessProperty'],
      $thickness
    );
    if ($thicknessEnumId <= 0) {
      return [
        'found' => false,
        'message' => 'Для выбранной толщины не найдено соответствие в каталоге',
      ];
    }

    $productSectionId = $usesSubsectionVariants ? $sortEnumId : $sectionId;
    $filter = [
      'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
      'SECTION_ID' => $productSectionId,
      'INCLUDE_SUBSECTIONS' => 'Y',
      'ACTIVE' => 'Y',
      'ACTIVE_DATE' => 'Y',
      'PROPERTY_' . $config['formatProperty'] => count($formatEnumIds) === 1 ? $formatEnumIds[0] : $formatEnumIds,
      'PROPERTY_' . $config['thicknessProperty'] => $thicknessEnumId,
    ];

    if (
      !$usesSubsectionVariants
      && $requiresSort
      && !empty($config['sortProperty'])
      && $sortEnumId > 0
    ) {
      $filter['PROPERTY_' . $config['sortProperty']] = $sortEnumId;
    }

    $rsElements = CIBlockElement::GetList(
      ['CATALOG_AVAILABLE' => 'DESC', 'NAME' => 'ASC'],
      $filter,
      false,
      ['nTopCount' => 2],
      ['ID', 'NAME', 'IBLOCK_ID']
    );

    $products = [];
    while ($element = $rsElements->Fetch()) {
      $products[] = $element;
    }

    if (!$products) {
      return [
        'found' => false,
        'message' => 'Товар с выбранными параметрами не найден в каталоге',
      ];
    }

    if (count($products) > 1) {
      $hint = !empty($config['sortLabel'])
        ? ' — уточните ' . mb_strtolower((string)$config['sortLabel'])
        : '';
      return [
        'found' => false,
        'message' => 'Найдено несколько товаров с такими параметрами' . $hint,
      ];
    }

    $productId = (int)$products[0]['ID'];
    $productName = trim((string)$products[0]['NAME']);
    $price = 0.0;
    $currency = 'RUB';
    $canBuy = true;

    if (CModule::IncludeModule('catalog')) {
      $catalogProduct = CCatalogProduct::GetByID($productId);
      if ($catalogProduct) {
        $canBuy = ($catalogProduct['AVAILABLE'] ?? 'Y') === 'Y';
      }

      $basePrice = CPrice::GetBasePrice($productId);
      if (is_array($basePrice)) {
        $price = (float)($basePrice['PRICE'] ?? 0);
        $currency = (string)($basePrice['CURRENCY'] ?? 'RUB');
      }
    }

    return [
      'found' => true,
      'productId' => $productId,
      'name' => $productName,
      'price' => $price,
      'currency' => $currency,
      'canBuy' => $canBuy,
      'priceUnit' => (string)$config['priceUnit'],
    ];
  }
}

if (!function_exists('faneraRaspilAddProductToBasket')) {
  /**
   * @return array{added: bool, basketItemId?: int, message?: string}
   */
  function faneraRaspilAddProductToBasket(int $productId, int $quantity): array
  {
    if ($productId <= 0 || $quantity <= 0) {
      return [
        'added' => false,
        'message' => 'Некорректные параметры добавления товара',
      ];
    }

    if ((int)CIBlockElement::GetIBlockByID($productId) !== FANERA_CATALOG_IBLOCK_ID) {
      return [
        'added' => false,
        'message' => 'Выбранный товар не относится к каталогу',
      ];
    }

    $basketItemId = Add2BasketByProductID($productId, $quantity, [], []);
    if (!$basketItemId) {
      $message = 'Не удалось добавить товар в корзину';
      if ($ex = $GLOBALS['APPLICATION']->GetException()) {
        $message = $ex->GetString();
      }

      return [
        'added' => false,
        'message' => $message,
      ];
    }

    return [
      'added' => true,
      'basketItemId' => (int)$basketItemId,
    ];
  }
}

if (!function_exists('faneraRaspilNormalizeThicknessValue')) {
  /**
   * @return int|float|null
   */
  function faneraRaspilNormalizeThicknessValue(string $rawValue)
  {
    if (!preg_match('/(\d+(?:[.,]\d+)?)/u', trim($rawValue), $matches)) {
      return null;
    }

    $numeric = (float)str_replace(',', '.', $matches[1]);
    if ($numeric <= 0) {
      return null;
    }

    $normalized = round($numeric, 1);
    if (abs($normalized - round($normalized)) < 0.001) {
      return (int)round($normalized);
    }

    return $normalized;
  }
}

if (!function_exists('faneraRaspilBuildSectionTree')) {
  /**
   * One section scan → sorts → formats → thicknesses (real product combos only).
   *
   * @return array{requiresSort:bool,sorts:array<int,array{id:int,name:string,formats:array}>}
   */
  function faneraRaspilBuildSectionTree(int $sectionId): array
  {
    $empty = ['requiresSort' => false, 'sorts' => []];
    if ($sectionId <= 0) {
      return $empty;
    }

    $config = faneraRaspilGetCategoryConfig($sectionId);
    if (!$config) {
      return $empty;
    }

    if (faneraRaspilUsesSubsectionVariants($config)) {
      return faneraRaspilBuildSubsectionVariantTree($sectionId, $config);
    }

    $sortProperty = !empty($config['sortProperty']) ? (string)$config['sortProperty'] : '';
    $formatProperty = (string)($config['formatProperty'] ?? '');
    $thicknessProperty = (string)($config['thicknessProperty'] ?? '');
    if ($formatProperty === '' || $thicknessProperty === '') {
      return $empty;
    }

    $wantsSort = !empty($config['requiresSort']) && $sortProperty !== '';
    $select = ['ID', 'PROPERTY_' . $formatProperty, 'PROPERTY_' . $thicknessProperty];
    if ($wantsSort) {
      $select[] = 'PROPERTY_' . $sortProperty;
    }

    /** @var array<string, array{id:int,name:string,formats:array<string,array>}> $sortsMap */
    $sortsMap = [];

    $rsElements = CIBlockElement::GetList(
      ['ID' => 'ASC'],
      [
        'IBLOCK_ID' => FANERA_CATALOG_IBLOCK_ID,
        'SECTION_ID' => $sectionId,
        'INCLUDE_SUBSECTIONS' => 'Y',
        'ACTIVE' => 'Y',
        'ACTIVE_DATE' => 'Y',
      ],
      false,
      false,
      $select
    );

    while ($row = $rsElements->Fetch()) {
      $sortId = 0;
      $sortName = '';
      if ($wantsSort) {
        $sortId = (int)($row['PROPERTY_' . $sortProperty . '_ENUM_ID'] ?? 0);
        $sortName = trim((string)($row['PROPERTY_' . $sortProperty . '_VALUE'] ?? ''));
        if ($sortId <= 0 || $sortName === '' || !faneraRaspilIsSortNameAllowed($sectionId, $sortName)) {
          continue;
        }
      }

      $formatRaw = trim((string)($row['PROPERTY_' . $formatProperty . '_VALUE'] ?? ''));
      $parsedFormat = faneraRaspilParseFormatLabel($formatRaw);
      if (!$parsedFormat) {
        continue;
      }

      $thicknessRaw = trim((string)($row['PROPERTY_' . $thicknessProperty . '_VALUE'] ?? ''));
      $thickness = faneraRaspilNormalizeThicknessValue($thicknessRaw);
      if ($thickness === null) {
        continue;
      }

      $length = (int)$parsedFormat['length'];
      $width = (int)$parsedFormat['width'];
      $formatKey = $length . 'x' . $width;
      $sortKey = (string)$sortId;

      if (!isset($sortsMap[$sortKey])) {
        $sortsMap[$sortKey] = [
          'id' => $sortId,
          'name' => $sortName,
          'formats' => [],
        ];
      }

      if (!isset($sortsMap[$sortKey]['formats'][$formatKey])) {
        $sortsMap[$sortKey]['formats'][$formatKey] = [
          'key' => $formatKey,
          'label' => $length . ' × ' . $width,
          'length' => $length,
          'width' => $width,
          'thicknesses' => [],
        ];
      }

      $thickKey = (string)$thickness;
      $sortsMap[$sortKey]['formats'][$formatKey]['thicknesses'][$thickKey] = $thickness;
    }

    $hasRealSorts = false;
    foreach ($sortsMap as $sortRow) {
      if ((int)$sortRow['id'] > 0) {
        $hasRealSorts = true;
        break;
      }
    }
    $requiresSort = $wantsSort && $hasRealSorts;

    $sorts = [];
    foreach ($sortsMap as $sortRow) {
      if ($requiresSort && (int)$sortRow['id'] <= 0) {
        continue;
      }

      $formats = array_values($sortRow['formats']);
      foreach ($formats as &$formatRow) {
        $thicknesses = array_values($formatRow['thicknesses']);
        usort($thicknesses, static fn($a, $b) => (float)$a <=> (float)$b);
        $formatRow['thicknesses'] = $thicknesses;
      }
      unset($formatRow);

      usort($formats, static function ($a, $b) {
        if ($a['length'] === $b['length']) {
          return $a['width'] <=> $b['width'];
        }
        return $a['length'] <=> $b['length'];
      });

      $sorts[] = [
        'id' => (int)$sortRow['id'],
        'name' => (string)$sortRow['name'],
        'formats' => $formats,
      ];
    }

    usort($sorts, static fn($a, $b) => strcmp((string)$a['name'], (string)$b['name']));

    // No-sort categories: keep a single synthetic branch id=0 for uniform UI.
    if (!$requiresSort) {
      $mergedFormats = [];
      foreach ($sorts as $sortRow) {
        foreach ($sortRow['formats'] as $formatRow) {
          $key = (string)$formatRow['key'];
          if (!isset($mergedFormats[$key])) {
            $mergedFormats[$key] = $formatRow;
            $mergedFormats[$key]['thicknesses'] = [];
          }
          foreach ($formatRow['thicknesses'] as $thicknessValue) {
            $mergedFormats[$key]['thicknesses'][(string)$thicknessValue] = $thicknessValue;
          }
        }
      }

      $formats = array_values($mergedFormats);
      foreach ($formats as &$formatRow) {
        $thicknesses = array_values($formatRow['thicknesses']);
        usort($thicknesses, static fn($a, $b) => (float)$a <=> (float)$b);
        $formatRow['thicknesses'] = $thicknesses;
      }
      unset($formatRow);
      usort($formats, static function ($a, $b) {
        if ($a['length'] === $b['length']) {
          return $a['width'] <=> $b['width'];
        }
        return $a['length'] <=> $b['length'];
      });

      $sorts = [[
        'id' => 0,
        'name' => '',
        'formats' => $formats,
      ]];
    }

    return [
      'requiresSort' => $requiresSort,
      'sorts' => $sorts,
    ];
  }
}

if (!function_exists('faneraRaspilClearCatalogTreeCache')) {
  function faneraRaspilClearCatalogTreeCache(): void
  {
    if (class_exists('\Bitrix\Main\Application')) {
      try {
        $taggedCache = \Bitrix\Main\Application::getInstance()->getTaggedCache();
        $taggedCache->clearByTag('fanera_raspil_catalog_tree');
        $taggedCache->clearByTag('iblock_id_' . FANERA_CATALOG_IBLOCK_ID);
      } catch (Throwable $e) {
        // ignore
      }
    }

    if (class_exists('BXClearCache')) {
      BXClearCache(true, '/cutt_calc/raspil_catalog');
    }
  }
}

if (!function_exists('faneraRaspilRegisterCatalogTreeCacheInvalidation')) {
  function faneraRaspilRegisterCatalogTreeCacheInvalidation(): void
  {
    static $registered = false;
    if ($registered) {
      return;
    }
    $registered = true;

    $onFields = static function (&$fields) {
      $iblockId = (int)($fields['IBLOCK_ID'] ?? 0);
      if ($iblockId === FANERA_CATALOG_IBLOCK_ID) {
        faneraRaspilClearCatalogTreeCache();
      }
    };

    AddEventHandler('iblock', 'OnAfterIBlockElementAdd', $onFields);
    AddEventHandler('iblock', 'OnAfterIBlockElementUpdate', $onFields);
    AddEventHandler('iblock', 'OnAfterIBlockSectionAdd', $onFields);
    AddEventHandler('iblock', 'OnAfterIBlockSectionUpdate', $onFields);

    AddEventHandler('iblock', 'OnBeforeIBlockElementDelete', static function ($id) {
      $row = CIBlockElement::GetByID((int)$id)->Fetch();
      if ($row && (int)($row['IBLOCK_ID'] ?? 0) === FANERA_CATALOG_IBLOCK_ID) {
        $GLOBALS['FANERA_RASPIL_CLEAR_TREE'] = true;
      }
    });
    AddEventHandler('iblock', 'OnAfterIBlockElementDelete', static function () {
      if (!empty($GLOBALS['FANERA_RASPIL_CLEAR_TREE'])) {
        unset($GLOBALS['FANERA_RASPIL_CLEAR_TREE']);
        faneraRaspilClearCatalogTreeCache();
      }
    });

    AddEventHandler('iblock', 'OnBeforeIBlockSectionDelete', static function ($id) {
      $row = CIBlockSection::GetByID((int)$id)->Fetch();
      if ($row && (int)($row['IBLOCK_ID'] ?? 0) === FANERA_CATALOG_IBLOCK_ID) {
        $GLOBALS['FANERA_RASPIL_CLEAR_TREE_SECTION'] = true;
      }
    });
    AddEventHandler('iblock', 'OnAfterIBlockSectionDelete', static function () {
      if (!empty($GLOBALS['FANERA_RASPIL_CLEAR_TREE_SECTION'])) {
        unset($GLOBALS['FANERA_RASPIL_CLEAR_TREE_SECTION']);
        faneraRaspilClearCatalogTreeCache();
      }
    });
  }
}

faneraRaspilRegisterCatalogTreeCacheInvalidation();

if (!function_exists('faneraRaspilGetCatalogTree')) {
  /**
   * Full cascade tree for the calculator.
   * Cached until Bitrix catalog (iblock) changes — then rebuilt immediately.
   *
   * @return array<int, array<string, mixed>>
   */
  function faneraRaspilGetCatalogTree(): array
  {
    $cacheTtl = 86400;
    $cacheId = 'raspil_catalog_tree_v6';
    $cacheDir = '/cutt_calc/raspil_catalog';

    if (class_exists('\Bitrix\Main\Data\Cache') && class_exists('\Bitrix\Main\Application')) {
      $cache = \Bitrix\Main\Data\Cache::createInstance();
      $taggedCache = \Bitrix\Main\Application::getInstance()->getTaggedCache();

      if ($cache->initCache($cacheTtl, $cacheId, $cacheDir)) {
        $vars = $cache->getVars();
        if (isset($vars['categories']) && is_array($vars['categories'])) {
          return $vars['categories'];
        }
      }

      $cache->startDataCache();
      $taggedCache->startTagCache($cacheDir);
      $taggedCache->registerTag('fanera_raspil_catalog_tree');
      $taggedCache->registerTag('iblock_id_' . FANERA_CATALOG_IBLOCK_ID);

      $categories = [];
      foreach (faneraRaspilGetCategories() as $category) {
        $sectionId = (int)($category['id'] ?? 0);
        $branch = faneraRaspilBuildSectionTree($sectionId);
        $categories[] = array_merge($category, [
          'requiresSort' => !empty($branch['requiresSort']),
          'sorts' => $branch['sorts'],
        ]);
      }

      $taggedCache->endTagCache();
      $cache->endDataCache(['categories' => $categories]);

      return $categories;
    }

    // Fallback without D7 cache.
    $categories = [];
    foreach (faneraRaspilGetCategories() as $category) {
      $sectionId = (int)($category['id'] ?? 0);
      $branch = faneraRaspilBuildSectionTree($sectionId);
      $categories[] = array_merge($category, [
        'requiresSort' => !empty($branch['requiresSort']),
        'sorts' => $branch['sorts'],
      ]);
    }

    return $categories;
  }
}

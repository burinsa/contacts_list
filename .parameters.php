<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

/** @var array $arCurrentValues */

use Bitrix\Main\Loader;
use Bitrix\Main\Localization\Loc;
Loc::loadMessages(__FILE__);

if (!Loader::includeModule('iblock'))
{
    return;
}
$iblockExists = (!empty($arCurrentValues['IBLOCK_ID']) && (int)$arCurrentValues['IBLOCK_ID'] > 0);

// типы инфоблоков
$iblockTypes = Bitrix\Iblock\TypeTable::getList([
        'order' => [
            'SORT' => 'ASC'
        ],
        'select' => [
            '*',
            'NAME' => 'LANG_MESSAGE.NAME'
        ],
        'filter' => [
            '=LANG_MESSAGE.LANGUAGE_ID' => 'ru'
        ]
    ]
)->FetchAll();
$arBlock = [];
if(!empty($iblockTypes)) {
    foreach($iblockTypes as $type) {
        $arBlock[$type['ID']] = '['. $type['ID'] . '] ' . $type['NAME'];
    }
}
// инфоблоки
$arIBlocks = [];
$iblockFilter = [
    'ACTIVE' => 'Y',
];
if (!empty($arCurrentValues['IBLOCK_TYPE']))
{
    $iblockFilter['IBLOCK_TYPE_ID'] = $arCurrentValues['IBLOCK_TYPE'];
}
if (isset($_REQUEST['site']))
{
    $iblockFilter['LID'] = $_REQUEST['site'];
}

$iblocks = \Bitrix\Iblock\IblockTable::getList([
    'filter' => $iblockFilter
])->FetchAll();

if(!empty($iblocks)) {
    foreach($iblocks as $iblock) {
        $arIBlocks[$iblock['ID']] = "[" . $iblock["ID"] . "] " . $iblock['NAME'];
    }
}
// сортировка
$arSorts = [
    "ASC"=>Loc::getMessage("T_IBLOCK_DESC_ASC"),
    "DESC"=>Loc::getMessage("T_IBLOCK_DESC_DESC"),
];
$arSortFields = [
    "ID" => Loc::getMessage("T_IBLOCK_DESC_FID"),
    "NAME" => Loc::getMessage("T_IBLOCK_DESC_FNAME"),
    "ACTIVE_FROM" => Loc::getMessage("T_IBLOCK_DESC_FACT"),
    "SORT" => Loc::getMessage("T_IBLOCK_DESC_FSORT"),
    "TIMESTAMP_X" => Loc::getMessage("T_IBLOCK_DESC_FTSAMP"),
];

$arProperty_LNS = [];
$arPropertyCoordinates = [];
$arPropertyPhone = [];
$arPropertyEmail = [];
$arPropertyAddress = [];
if($iblockExists) {
    $rsProperty = \Bitrix\Iblock\PropertyTable::getList([
        'filter' => [
            'IBLOCK_ID'=>$arCurrentValues["IBLOCK_ID"],
            'ACTIVE'=>'Y'
        ],
    ]);
    while ($arr = $rsProperty->fetch())
    {
        $arProperty_LNS[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
        if (
            $arr["PROPERTY_TYPE"] == "S"
            && $arr["MULTIPLE"] == "N" &&
            $arr["USER_TYPE"] == "map_yandex"
        ) {
            $arPropertyCoordinates[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
        }

        if($arr["PROPERTY_TYPE"] == "S") {
            $arPropertyPhone[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
            $arPropertyEmail[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
            $arPropertyAddress[$arr["CODE"]] = "[" . $arr["CODE"] . "] " . $arr["NAME"];
        }
    }
}


$arComponentParameters = array(
    "GROUPS" => array(
    ),
    "PARAMETERS" => array(
        "IBLOCK_TYPE" => array(
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("IBLOCK_TYPE"),
            "TYPE" => "LIST",
            "VALUES" => $arBlock,
            "REFRESH" => "Y",
        ),
        "IBLOCK_ID" => array(
            "PARENT" => "BASE",
            "NAME" => Loc::getMessage("IBLOCK_IBLOCK"),
            "TYPE" => "LIST",
            "VALUES" => $arIBlocks,
            "REFRESH" => "Y",
        ),
        "SORT_BY1" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_DESC_IBORD1"),
            "TYPE" => "LIST",
            "DEFAULT" => "ACTIVE_FROM",
            "VALUES" => $arSortFields,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_ORDER1" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_DESC_IBBY1"),
            "TYPE" => "LIST",
            "DEFAULT" => "DESC",
            "VALUES" => $arSorts,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_BY2" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_DESC_IBORD2"),
            "TYPE" => "LIST",
            "DEFAULT" => "SORT",
            "VALUES" => $arSortFields,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "SORT_ORDER2" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_DESC_IBBY2"),
            "TYPE" => "LIST",
            "DEFAULT" => "ASC",
            "VALUES" => $arSorts,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "CACHE_TIME"  =>  [
            "DEFAULT" => 3600
        ],
        "FILTER_NAME" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_FILTER"),
            "TYPE" => "STRING",
            "DEFAULT" => "",
        ],
        "FIELD_CODE" => CIBlockParameters::GetFieldCode(Loc::getMessage("IBLOCK_FIELD"), "DATA_SOURCE"),
        "PROPERTY_CODE" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY"),
            "TYPE" => "LIST",
            "MULTIPLE" => "Y",
            "VALUES" => $arProperty_LNS,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "PROPERTY_CODE_ADDRESS" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY_ADDRESS"),
            "TYPE" => "LIST",
            "MULTIPLE" => "N",
            "VALUES" => $arPropertyAddress,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "PROPERTY_CODE_COORDINATES" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY_COORDINATES"),
            "TYPE" => "LIST",
            "MULTIPLE" => "N",
            "VALUES" => $arPropertyCoordinates,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "PROPERTY_CODE_PHONE" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY_PHONE"),
            "TYPE" => "LIST",
            "MULTIPLE" => "N",
            "VALUES" => $arPropertyPhone,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "PROPERTY_CODE_EMAIL" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY_EMAIL"),
            "TYPE" => "LIST",
            "MULTIPLE" => "N",
            "VALUES" => $arPropertyEmail,
            "ADDITIONAL_VALUES" => "Y",
        ],
        "PROPERTY_CODE_SHEDULLE" => [
            "PARENT" => "DATA_SOURCE",
            "NAME" => Loc::getMessage("T_IBLOCK_PROPERTY_SHEDULLE"),
            "TYPE" => "LIST",
            "MULTIPLE" => "N",
            "VALUES" => $arPropertyEmail,
            "ADDITIONAL_VALUES" => "Y",
        ],
        'API_KEY' => [
            'NAME' => Loc::getMessage('MYMS_PARAM_API_KEY'),
            'TYPE' => 'STRING',
            'DEFAULT' => '',
            'PARENT' => 'ADDITIONAL_SETTINGS',
        ],
        "ICON_BALOON" => [
            "PARENT" => "BASE_SETTINGS",
            "NAME" => Loc::getMessage('ICON_BALOON_MAP'),
            "TYPE" => "FILE",
            "FD_TARGET" => "F",
            "FD_UPLOAD" => true,
            "FD_USE_MEDIALIB" => true,
            "FD_MEDIALIB_TYPES" => Array('image')
        ],
        "ICON_POINT" => [
            "PARENT" => "BASE_SETTINGS",
            "NAME" => Loc::getMessage('ICON_POINT'),
            "TYPE" => "FILE",
            "FD_TARGET" => "F",
            "FD_UPLOAD" => true,
            "FD_USE_MEDIALIB" => true,
            "FD_MEDIALIB_TYPES" => Array('image')
        ],
        "SHOW_INFO_TO_MAP" => [
            "PARENT" => "ADDITIONAL_SETTINGS",
            "NAME" => Loc::getMessage("T_IBLOCK_DESC_SHOW_INFO_TO_MAP"),
            "TYPE" => "CHECKBOX",
            "DEFAULT" => "N",
        ]

    ),
);
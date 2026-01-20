<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED!==true) die();

use Bitrix\Main\Loader;
use Bitrix\Main\Data\Cache;
use Bitrix\Iblock\ElementTable;
use Bitrix\Iblock\IblockTable;
use Bitrix\Main\ORM\Query\Query;
use Bitrix\Main\SystemException;
use Bitrix\Main\Localization\Loc;
use \Bitrix\Main\Page\Asset;



class vacanciesComponent extends CBitrixComponent
{

    // подключение языковых файлов (метод подключается автоматически)
    public function onIncludeComponentLang()
    {
        Loc::loadMessages(__FILE__);
    }
// проверяем установку модуля «Информационные блоки» (метод подключается внутри класса try...catch)
    protected function checkModules()
    {
        // если модуль не подключен
        if (!Loader::includeModule('iblock'))
            // выводим сообщение в catch
            throw new SystemException(Loc::getMessage('IBLOCK_MODULE_NOT_INSTALLED'));
    }
    // обработка массива $arParams (метод подключается автоматически)
    public function onPrepareComponentParams($arParams)
    {
        // время кеширования
        if (!isset($arParams['CACHE_TIME'])) {
            $arParams['CACHE_TIME'] = 3600;
        } else {
            $arParams['CACHE_TIME'] = intval($arParams['CACHE_TIME']);
        }
        // возвращаем в метод новый массив $arParams
        return $arParams;
    }
    public function onIncludeMap()
    {
        if (($this->arParams['API_KEY'] ?? null) == "") {
           $this->arParams['API_KEY'] = \Bitrix\Main\Config\Option::get('fileman', 'yandex_map_api_key', '');
        }
        if (!($this->arParams['LOCALE'] ?? null))
        {
            switch (LANGUAGE_ID)
            {
                case 'us':
                    $this->arParams['LOCALE'] = 'en-US';
                    break;
                case 'ua':
                    $this->arParams['LOCALE'] = 'ru-UA';
                    break;
                case 'tk':
                    $this->arParams['LOCALE'] = 'tr-TR';
                    break;
                default:
                    $this->arParams['LOCALE'] = 'ru-RU';
                    break;
            }
        }

        if($this->arParams['API_KEY'] == '')
        {
            $host = 'api-maps.yandex.ru';
        }
        else
        {
            $host = 'api-maps.yandex.ru';
            $this->arParams['API_KEY'] = CUtil::JSEscape($this->arParams['API_KEY']);
        }
        $mapsUrl = 'https://'.$host.'/2.1/?load=package.full&mode=release&lang='.$this->arParams['LOCALE'];

        if($this->arParams['API_KEY'] <> '')
        {
            $mapsUrl .= '&apikey='.$this->arParams['API_KEY'];
        }
?>
        <script>
            var script = document.createElement('script');
            script.src = '<?=$mapsUrl?>';
            script.defer = true;
            document.head.insertBefore(script, document.head.firstChild);
        </script>

<?

    }

    private function getFilter(): array
    {
        if (!empty($this->arParams['FILTER'])) {
            return $this->arParams['FILTER'];
        }
        return [];
    }

    private function getOrder(): array
    {
        if (!empty($this->arParams['SORT_BY1']) && !empty($this->arParams['SORT_ORDER1'])) {
            return [$this->arParams['SORT_BY1'] => $this->arParams['SORT_ORDER1']];
        }
        return ['SORT' => 'ASC'];
    }

    private function getSelect(): array
    {
        $arFields = [];
        if (!empty($this->arParams['FIELD_CODE'])) {
            foreach ($this->arParams['FIELD_CODE'] as $key=>$val)
            {
                if ($val==="" || in_array($val, $arFields))
                {
                    unset($this->arParams['FIELD_CODE'][$key]);
                }
            }

            return array_merge($this->arParams['FIELD_CODE'], $arFields);
        }
        return $arFields;
    }
    private function getProperty(): array
    {
        $arFields = [];
        if (!empty($this->arParams['PROPERTY_CODE'])) {
            foreach ($this->arParams['PROPERTY_CODE'] as $key=>$val)
            {
                if ($val==="")
                {
                    unset($this->arParams['PROPERTY_CODE'][$key]);
                }
            }
            return $this->arParams['PROPERTY_CODE'];
        }
        return [];
    }

    private function getPropertyCoordinates(): array
    {
        if (!empty($this->arParams['PROPERTY_CODE_COORDINATES'])) {
            return [$this->arParams['PROPERTY_CODE_COORDINATES']];
        }
        return [];
    }
    private function getPropertyPhones(): array
    {
        if (!empty($this->arParams['PROPERTY_CODE_PHONE'])) {
            return [$this->arParams['PROPERTY_CODE_PHONE']];
        }
        return [];
    }
    private function getPropertyAddress(): array
    {
        if (!empty($this->arParams['PROPERTY_CODE_ADDRESS'])) {
            return [$this->arParams['PROPERTY_CODE_ADDRESS']];
        }
        return [];
    }
    private function getPropertyEmail(): array
    {
        if (!empty($this->arParams['PROPERTY_CODE_EMAIL'])) {
            return [$this->arParams['PROPERTY_CODE_EMAIL']];
        }
        return [];
    }
    private function getBaloonIcon()
    {
        if (!empty($this->arParams['ICON_BALOON'])) {
            return $this->arParams['ICON_BALOON'];
        }
        return false;
    }
    private function showInfoToMap()
    {
        if ($this->arParams['SHOW_INFO_TO_MAP'] === "Y") {
            return true;
        }
        return false;
    }

    private function processing(): array
    {
        //return $this->getSelect();
        $arResult = [];
        $result = \Bitrix\Iblock\ElementTable::getList([
            "select" => [
                "ID",
                "NAME",
                'SORT',
                'PREVIEW_PICTURE',
                'PREVIEW_TEXT',
                'PROPERTY_VALUE' => 'PROPERTY_ELEMENT.VALUE',
                'PROPERTY_DESCRIPTION' => 'PROPERTY_ELEMENT.DESCRIPTION',
                'PROPERTY_CODE' => "PROPERTY_TABLE.CODE",
                'PROPERTY_NAME' => "PROPERTY_TABLE.NAME",
                'PROPERTY_MULTIPLE' => "PROPERTY_TABLE.MULTIPLE",
                'PROPERTY_USER_TYPE' => "PROPERTY_TABLE.USER_TYPE"
            ],
            "filter" => [
                "IBLOCK_ID" => $this->arParams['IBLOCK_ID'],
                'ACTIVE' => 'Y'
            ],
            "order" => $this->getOrder(),
            'runtime' => [
                new \Bitrix\Main\ORM\Fields\Relations\Reference(
                    'PROPERTY_ELEMENT',
                    \Bitrix\Iblock\ElementPropertyTable::class,
                    \Bitrix\Main\Entity\Query\Join::on('this.ID', 'ref.IBLOCK_ELEMENT_ID')
                ),
                new \Bitrix\Main\ORM\Fields\Relations\Reference(
                    'PROPERTY_TABLE',
                    \Bitrix\Iblock\PropertyTable::class,
                    \Bitrix\Main\Entity\Query\Join::on('this.PROPERTY_ELEMENT.IBLOCK_PROPERTY_ID', 'ref.ID')
                )
            ],
        ])->fetchAll();

        foreach ($result as $row) {
            $arResult['ITEMS'][$row['ID']]['ID'] = $row['ID'];
            $arResult['ITEMS'][$row['ID']]['SORT'] = $row['SORT'];
            $arResult['ITEMS'][$row['ID']]['NAME'] = $row['NAME'];
            $arResult['ITEMS'][$row['ID']]['PREVIEW_TEXT'] = $row['PREVIEW_TEXT'];
            $arResult['ITEMS'][$row['ID']]['PICTURE'] = CFile::ResizeImageGet($row['PREVIEW_PICTURE'], array('width'=>200, 'height'=>200), BX_RESIZE_IMAGE_PROPORTIONAL, true);
            if (in_array($row['PROPERTY_CODE'], $this->getProperty())) {
                $arResult['ITEMS'][$row['ID']]['PROPERTIES'][$row['PROPERTY_CODE']]['CODE'] = $row['PROPERTY_CODE'];
                $arResult['ITEMS'][$row['ID']]['PROPERTIES'][$row['PROPERTY_CODE']]['NAME'] = $row['PROPERTY_NAME'];
                if ($row['PROPERTY_MULTIPLE'] == 'Y') {
                    $arResult['ITEMS'][$row['ID']]['PROPERTIES'][$row['PROPERTY_CODE']]['VALUE'][] = ($row['PROPERTY_USER_TYPE'] == 'HTML') ? unserialize($row['PROPERTY_VALUE'])['TEXT'] : $row['PROPERTY_VALUE'];
                } else {
                    $arResult['ITEMS'][$row['ID']]['PROPERTIES'][$row['PROPERTY_CODE']]['VALUE'] = ($row['PROPERTY_USER_TYPE'] == 'HTML') ? unserialize($row['PROPERTY_VALUE'])['TEXT'] : $row['PROPERTY_VALUE'];
                }
            }
            if(in_array($row['PROPERTY_CODE'], $this->getPropertyCoordinates())) {
                $arResult['ITEMS'][$row['ID']]['COORDINATES']['CODE'] = $row['PROPERTY_CODE'];
                $arResult['ITEMS'][$row['ID']]['COORDINATES']['NAME'] = $row['PROPERTY_NAME'];
                $arResult['ITEMS'][$row['ID']]['COORDINATES']['VALUE'] = explode(',', $row['PROPERTY_VALUE']);
            }
            if(in_array($row['PROPERTY_CODE'], $this->getPropertyAddress())) {
                $arResult['ITEMS'][$row['ID']]['ADDRESS']['CODE'] = $row['PROPERTY_CODE'];
                $arResult['ITEMS'][$row['ID']]['ADDRESS']['NAME'] = $row['PROPERTY_NAME'];
                if ($row['PROPERTY_MULTIPLE'] == 'Y') {
                    $arResult['ITEMS'][$row['ID']]['ADDRESS']['VALUE'][] = ($row['PROPERTY_USER_TYPE'] == 'HTML') ? unserialize($row['PROPERTY_VALUE'])['TEXT'] : $row['PROPERTY_VALUE'];
                } else {
                    $arResult['ITEMS'][$row['ID']]['ADDRESS']['VALUE'] = ($row['PROPERTY_USER_TYPE'] == 'HTML') ? unserialize($row['PROPERTY_VALUE'])['TEXT'] : $row['PROPERTY_VALUE'];
                }
            }
            if(in_array($row['PROPERTY_CODE'], $this->getPropertyEmail())) {
                $arResult['ITEMS'][$row['ID']]['EMAIL']['CODE'] = $row['PROPERTY_CODE'];
                $arResult['ITEMS'][$row['ID']]['EMAIL']['NAME'] = $row['PROPERTY_NAME'];
                $arResult['ITEMS'][$row['ID']]['EMAIL']['VALUE'][] = $row['PROPERTY_VALUE'];
                $arResult['ITEMS'][$row['ID']]['EMAIL']['DESCRIPTION'][] = $row['PROPERTY_DESCRIPTION'];
            }

            if(in_array($row['PROPERTY_CODE'], $this->getPropertyPhones())) {
                $arResult['ITEMS'][$row['ID']]['PHONE']['CODE'] = $row['PROPERTY_CODE'];
                $arResult['ITEMS'][$row['ID']]['PHONE']['NAME'] = $row['PROPERTY_NAME'];
                $arResult['ITEMS'][$row['ID']]['PHONE']['VALUE'][] = [
                    'LINK' => str_replace([' ', '(', ')', '-'], '', $row["PROPERTY_VALUE"]),
                    'FORMATED' => $row["PROPERTY_VALUE"]
                ];
                $arResult['ITEMS'][$row['ID']]['PHONE']['DESCRIPTION'][] = $row['PROPERTY_DESCRIPTION'];
            }
            $arButtons = CIBlock::GetPanelButtons(
                $this->arParams['IBLOCK_ID'],
                $row["ID"],
                0,
                array("SECTION_BUTTONS" => false, "SESSID" => false)
            );
            $arResult['ITEMS'][$row['ID']]["EDIT_LINK"] = $arButtons["edit"]["edit_element"]["ACTION_URL"] ?? '';
            $arResult['ITEMS'][$row['ID']]["DELETE_LINK"] = $arButtons["edit"]["delete_element"]["ACTION_URL"] ?? '';

        }

        if(is_array($arResult['ITEMS'])) {
            $arResult['ITEMS'] = array_values($arResult['ITEMS']);
        }
        $arResult['ICON_BALOON'] = $this->getBaloonIcon();
        $arResult['SHOW_INFO_TO_MAP'] = $this->showInfoToMap();

        return $arResult;
    }
    private function getArResult()
    {
        // если нет валидного кеша, получаем данные из БД
        if ($this->startResultCache()) {
            $this->arResult = $this->processing();
            // кэш не затронет весь код ниже, он будет выполняться на каждом хите, здесь работаем с другим $arResult, будут доступны только те ключи массива, которые перечислены в вызове SetResultCacheKeys()
            if (isset($this->arResult)) {
                // ключи $arResult перечисленные при вызове этого метода, будут доступны в component_epilog.php и ниже по коду, обратите внимание там будет другой $arResult
                $this->SetResultCacheKeys(
                    array()
                );
                $this->onIncludeMap();
                // подключаем шаблон и сохраняем кеш
                $this->IncludeComponentTemplate();
            } else { // если выяснилось что кешировать данные не требуется, прерываем кеширование и выдаем сообщение «Страница не найдена»
                $this->AbortResultCache();
                \Bitrix\Iblock\Component\Tools::process404(
                    Loc::getMessage('PAGE_NOT_FOUND'),
                    true,
                    true
                );
            }
        }
    }


    // выполняет основной код компонента, аналог конструктора (метод подключается автоматически)
    public function executeComponent()
    {
        try {
            // подключаем метод проверки подключения модуля «Информационные блоки»
            $this->checkModules();
            // подключаем метод подготовки массива $arResult
            $this->getArResult();
        } catch (SystemException $e) {
            ShowError($e->getMessage());
        }
    }

}

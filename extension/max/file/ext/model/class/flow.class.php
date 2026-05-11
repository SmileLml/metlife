<?php
class flowFile extends fileModel
{
    /**
     * Print files.
     *
     * @param  object      $files
     * @param  bool        $print
     * @param  object      $field
     * @param  object      $object
     * @access public
     * @return string|void
     */
    public function printFiles($files, $print = true, $field = null, $object = null)
    {
        if(empty($files)) return false;

        $fileItems = "<ul class='files-list'>";
        foreach($files as $file) $fileItems .= $this->file->printFile($file, 'view', common::hasPriv('file', 'edit'), common::hasPriv('file', 'delete'), $object);
        $fileItems .= '</ul>';

        /* method/objectType/showDelete printfile 文件内使用 */
        $method     = $this->app->rawMethod;
        $objectType = $field->module;
        $showDelete = common::hasPriv('file', 'delete') && common::hasPriv($objectType, 'edit');
        ob_start();
        include $this->app->getExtensionRoot() . $this->config->edition . '/flow/ui/printfile.html.php';
        $fileItems .= ob_get_contents();
        ob_end_clean();

        if($print)
        {
            echo $fileItems;
        }
        else
        {
            return $fileItems;
        }
    }

    public function parseExcel($fields = array(), $sheetIndex = 0)
    {
        $this->app->loadClass('phpexcel', true);
        $spreadsheet  = phpExcel::load($this->session->importFile);
        $currentSheet = $spreadsheet->getSheet($sheetIndex);
        $allRows      = $currentSheet->getHighestRow();
        $allColumns   = $currentSheet->getHighestColumn();
        /* In php, 'A'++  === 'B', 'Z'++ === 'AA', 'a'++ === 'b', 'z'++ === 'aa'. */
        $allColumns++;
        $currentColumn = 'A';
        $columnKey = array();
        while($currentColumn != $allColumns)
        {
            $title = $currentSheet->getCell($currentColumn . '1')->getValue();
            $field = array_search($title, $fields);
            $columnKey[$currentColumn] = $field ? $field : '';
            $currentColumn++;
        }

        $dataList   = array();
        $dateFields = isset($this->config->excel->dateFields) ? $this->config->excel->dateFields : array();

        for($currentRow = 2; $currentRow <= $allRows; $currentRow++)
        {
            $currentColumn = 'A';
            $data          = new stdclass();
            while($currentColumn != $allColumns)
            {
                $cell      = $currentSheet->getCell($currentColumn . $currentRow);
                $cellValue = $cell->getValue();
                if($cellValue instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText)
                {
                    $cellValue = $cellValue->getPlainText();
                }
                if(is_string($cellValue)) $cellValue = trim($cellValue);
                if(empty($columnKey[$currentColumn]))
                {
                    $currentColumn++;
                    continue;
                }
                $field = $columnKey[$currentColumn];
                $currentColumn++;

                if($cell->getDataType() == \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_NUMERIC)
                {
                    $cellStyleFormat = $cell->getStyle($cell->getCoordinate())->getNumberFormat();

                    $formatcode = $cellStyleFormat->getFormatCode();

                    if(preg_match('/^(\[\$[A-Z]*-[0-9A-F]*\])*[hmsdy]/i', $formatcode))
                    {
                        $cellValue = gmdate("Y-m-d H:i:s", \PhpOffice\PhpSpreadsheet\Shared\Date::excelToTimestamp($cellValue));
                        if(strpos($cellValue, '00:00:00') === 11) $cellValue = substr($cellValue, 0, 10);
                    }
                    else
                    {
                        $cellValue = \PhpOffice\PhpSpreadsheet\Style\NumberFormat::toFormattedString($cellValue, $formatcode);
                    }
                }

                $data->$field = empty($cellValue) ? '' : $cellValue;
            }
            foreach(array_keys($fields) as $key) if(!isset($data->$key)) $data->$key = '';

            $dataList[] = $data;
        }

        foreach($dataList as $key => $data)
        {
            $emptyData = true;
            foreach($data as $field => $value)
            {
                if($value)
                {
                    $emptyData = false;
                    break;
                }
            }
            if($emptyData) unset($dataList[$key]);
        }

        $dataList = $this->processImportData($dataList);
        return $dataList;
    }
}

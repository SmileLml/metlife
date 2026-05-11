<?php
class myWeekly extends weekly
{
    /**
     * 刷新报告数据。
     * Refresh report data.
     *
     * @param  int    $projectID
     * @access public
     * @return string
     */
    public function ajaxRefreshData($projectID)
    {
        if($_POST)
        {
            $this->loadModel('reporttemplate');

            $postData    = fixer::input('post')->get();
            $holders     = array();
            $zentaoList  = array();
            $zentaoChart = array();

            /* Refresh property and measurement data. */
            if(!empty($postData->holders))
            {
                $properties = array();
                $holderList = array();
                foreach($postData->holders as $holder)
                {
                    if(strpos($holder, 'property_') !== false)
                    {
                        $properties[$holder] = str_replace('property_', '', $holder);
                    }
                    else
                    {
                        list($module, $holderKey, $blockID) = explode('_', "{$holder}_");
                        if(empty($blockID)) $holders[$holder] = $this->reporttemplate->getHolderCount($module, $holderKey, $projectID);
                        if(!empty($blockID)) $holderList[$blockID] = array('key' => $holder,'module' => $module, 'type' => $holderKey);
                    }
                }

                $holderBlocks = empty($holderList) ? array() : $this->reporttemplate->getDocBlocks(array_keys($holderList));
                foreach($holderBlocks as $blockID => $holderBlock)
                {
                    $holderInfo = $holderList[$blockID];
                    $holders[$holderInfo['key']] = $this->reporttemplate->getHolderCount($holderInfo['module'], $holderInfo['type'], $projectID, json_decode($holderBlock->content, true));
                }

                $properties = $this->reporttemplate->getPropertyValues($properties, $projectID);
            }

            /* Refresh zentao list. */
            if(!empty($postData->zentaoList))
            {
                $this->loadModel('doc');

                $docBlocks = $this->reporttemplate->getDocBlocks($postData->zentaoList);
                foreach($docBlocks as $blockID => $docBlock)
                {
                    $blockContent = $this->buildListData($docBlock);
                    $newBlockID   = $this->reporttemplate->saveDataList($docBlock->doc, $projectID, $docBlock->type, $blockContent, false);
                    $zentaoList[] = array('type' => $docBlock->type, 'newBlockID' => $newBlockID, 'oldBlockID' => $blockID, 'props' => array('isTemplate' => false));
                }
            }

            /* Refresh zentao list. */
            if(!empty($postData->zentaoChart))
            {
                $docBlocks = $this->reporttemplate->getDocBlocks($postData->zentaoChart);
                foreach($docBlocks as $blockID => $docBlock)
                {
                    $blockContent = json_decode($docBlock->content);
                    if(isset($blockContent->chart)) unset($blockContent->chart);

                    $newBlockID = $this->reporttemplate->saveBlockConfig($docBlock->doc, $docBlock->type, $blockContent, $projectID);
                    $zentaoChart[] = array('type' => $docBlock->type, 'newBlockID' => $newBlockID, 'oldBlockID' => $blockID, 'props' => array('isTemplate' => false));
                }
            }

            $newData = array();
            $newData['holders']     = !empty($properties) ? arrayUnion($properties, $holders) : $holders;
            $newData['zentaoList']  = $zentaoList;
            $newData['zentaoChart'] = $zentaoChart;

            $this->send(array('result' => 'success', 'data' => $newData));
        }
        return '';
    }

    /**
     * 构造任务、需求等列表数据。
     * Build task, story list data.
     *
     * @param  object $docBlock
     * @access public
     * @return array
     */
    public function buildListData($docBlock)
    {
        $blockContent  = json_decode($docBlock->content, true);
        $type          = $docBlock->type;
        $getDataMethod = strpos(',HLDS,DDS,DBDS,ADS,', ",{$type},") !== false ? 'getDesignTableData' : "get{$type}TableData";
        if(method_exists($this->doc, $getDataMethod))
        {
            $params     = array();
            $filterType = strpos(',HLDS,DDS,DBDS,ADS,', ",{$type},") !== false ? 'design' : $type;
            foreach($this->config->doc->getTableDataParams[$filterType] as $paramKey) $params[$paramKey] = $blockContent[$paramKey];
            if(strpos(',HLDS,DDS,DBDS,ADS,', ",{$type},") !== false) $params['type'] = $type;

            $contentData = call_user_func_array(array($this->doc, $getDataMethod), $params);
            $blockContent['data'] = $contentData;
        }

        return $blockContent;
    }
}

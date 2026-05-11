<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax获取知识对象列表。
     * AJAX: Get knowledge object list.
     *
     * @param  int    $knowledgeLibID
     * @param  string $objectType
     * @access public
     * @return void
     */
    public function ajaxGetKnowledgeObjectList($knowledgeLibID, $objectType)
    {
        $data       = ['needSyncList' => [], 'allList' => [], 'lang' => []];
        $type       = $objectType === 'all' ? 'all' : $objectType;
        if(!in_array($type, ['all', 'text', 'file'])) $type = 'object';
        if($type !== 'object')                        $objectType = '';

        $knowledgeLib = $this->ai->getKnowledgeLibByID($knowledgeLibID);
        if(!$knowledgeLib) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noKnowledgeLib));
        if(!$this->ai->checkKnowledgeLibPriv($knowledgeLib)) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noPrivToView));

        $objectList = $this->ai->getKnowledgeItems($knowledgeLibID, $type, $objectType);
        foreach($objectList as $object)
        {
            if($this->ai->isKnowledgeNeedSync($object)) $data['needSyncList'][] = $object->id;
            $data['allList'][] = $object->id;
        }

        $data['lang']['syncingData']             = $this->lang->ai->knowledgeLibs->syncingData;
        $data['lang']['syncListToZAIConfirm']    = sprintf($this->lang->ai->knowledgeLibs->syncListToZAIConfirm, count($data['needSyncList']));
        $data['lang']['noDataNeedToUpdate']      = $this->lang->ai->knowledgeLibs->noDataNeedToUpdate;
        $data['lang']['updateFromSourceData']    = $this->lang->ai->knowledgeLibs->updateFromSourceData;
        $data['lang']['updateFromSourceConfirm'] = $this->lang->ai->knowledgeLibs->updateFromSourceConfirm;
        $data['lang']['syncFailedCountAlert']    = $this->lang->ai->knowledgeLibs->syncFailedCountAlert;

        return $this->send(array('result' => 'success', 'data' => $data));
    }
}

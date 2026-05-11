<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 知识库详情页面。
     * Knowledge base view page.
     *
     * @param  int    $id         知识库ID
     * @param  string $type       类型信息，可以为 text、file、object_story、object_task、object_case、object_bug、object_plan、object_release，当为 object 时，需要用 _ 连接对象类型
     * @param  string $objectType 对象类型
     * @param  int    $contentID  内容 ID
     * @param  int    $recTotal   总记录数
     * @param  int    $recPerPage 每页记录数
     * @param  int    $pageID     页码
     * @access public
     */
    public function knowledgeLibView($id, $type = '', $contentID = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $knowledgeLib = $this->ai->getKnowledgeLibByID($id);
        if(empty($knowledgeLib))
        {
            return $this->sendError($this->lang->notFound, $this->createLink('ai', 'teamknowledgelib'));
        }

        if(!$this->ai->checkKnowledgeLibPriv($knowledgeLib))
        {
            $from = $knowledgeLib->type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
            return $this->sendError($this->lang->ai->knowledgeLibs->noPrivToView, $this->createLink('ai', $from));
        }

        $typeInfo      = explode('_', $type);
        $type          = $typeInfo[0];
        $objectType    = isset($typeInfo[1]) ? $typeInfo[1] : '';
        $stats         = $this->ai->getKnowledgeLibStats($id);
        $from          = $knowledgeLib->type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
        $isEmpty       = empty($stats->totalItems); // 是否无可用数据
        $knowledgeData = empty($contentID) ? null : $this->ai->getKnowledgeItemByID($contentID);
        $currentItem   = $knowledgeData ? $knowledgeData : $stats->firstItem;
        $type          = empty($type) && $currentItem ? $currentItem->type : $type;
        $objectType    = empty($objectType) && $currentItem ? $currentItem->objectType : $objectType;
        $objectList    = array();
        $pager         = null;
        $objectCols    = array();

        /* 如果 type 为 text/file 且尚未选择具体条目，则默认选中最新的一条。 */
        if(in_array($type, array('text', 'file')) && !$knowledgeData && $currentItem)
        {
            $contentID     = $currentItem->id;
            $knowledgeData = $this->ai->getKnowledgeItemByID($contentID);
        }

        $users = array();
        if($type == 'object' && !$contentID)
        {
            $this->app->loadClass('pager', true);
            $pager = new pager($recTotal, $recPerPage, $pageID);

            $objectTypeName = isset($this->lang->ai->knowledgeLibs->knowledgeObjectTypes[$objectType]['label'])
                ? $this->lang->ai->knowledgeLibs->knowledgeObjectTypes[$objectType]['label']
                : '';
            if(empty($objectTypeName))
            {
                $objectTypeName = isset($this->lang->ai->knowledgeLibs->knowledgeObjectImportTypes[$objectType]['label'])
                    ? $this->lang->ai->knowledgeLibs->knowledgeObjectImportTypes[$objectType]['label']
                    : '';
            }

            $knowledgeData = (object)array(
                'id'         => 0,
                'title'      => sprintf($this->lang->ai->knowledgeLibs->objectTypeList, $objectTypeName),
                'type'       => $type,
                'objectType' => $objectType,
            );

            $objectList = $this->ai->getKnowledgeItemsByObjectType($id, $objectType, $pager);

            $objectCols = $this->ai->getKnowledgeObjectCols($objectType);
            if(empty($objectCols))
            {
                $objectCols = isset($this->config->ai->dtable->knowledgeObjectCols[$objectType])
                    ? $this->config->ai->dtable->knowledgeObjectCols[$objectType]
                    : $this->config->ai->dtable->knowledgeObjectCols['default'];
            }
            $objectCols['syncedDate'] = ['name' => 'syncedDate', 'title' => $this->lang->ai->knowledgeLibs->lastSyncedTime, 'type' => 'datetime', 'invalidDate' => $this->lang->ai->knowledgeLibs->neverSynced, 'fixed' => 'right', 'sortType' => false];
            $objectCols['actions']    = $this->config->ai->dtable->knowledgeObjectActions;

            $users = $this->loadModel('user')->getPairs('noletter|pofirst|nodeleted');
        }

        $this->view->knowledgeLib   = $knowledgeLib;
        $this->view->stats          = $stats;
        $this->view->isEmpty        = $isEmpty;
        $this->view->textFileItems  = $this->ai->getTextFileItems($id);
        $this->view->title          = $knowledgeLib->name;
        $this->view->type           = $type;
        $this->view->objectType     = $objectType;
        $this->view->contentID      = $contentID;
        $this->view->knowledgeData  = $knowledgeData;
        $this->view->objectList     = $objectList;
        $this->view->objectCols     = $objectCols;
        $this->view->from           = $from;
        $this->view->pager          = $pager;
        $this->view->activeMenuItem = $from;
        $this->view->users          = $users;

        $this->display();
    }
}

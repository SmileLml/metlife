<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax批量创建知识。
     * AJAX: Batch create knowledge.
     *
     * @param  int    $knowledgeLibID
     * @access public
     * @return void
     */
    public function ajaxBatchCreateKnowledge($knowledgeLibID)
    {
        $formData   = form::data($this->config->ai->form->knowledge->importZentao)->get();
        $data       = trim($formData->data);
        $objectType = $formData->type;
        $zentaoData = json_decode(html_entity_decode($data, ENT_QUOTES), true);
        $idList     = explode(',', str_replace($objectType . '_', '', $formData->idList));
        $existData  = $this->ai->getKnowledgeByObjectIdList($knowledgeLibID, $formData->type, $idList);
        $user       = $this->app->user->account;
        $now        = helper::now();

        $zaiClass = get_class($this->loadModel('zai'));

        $knowledge = new stdclass();
        $knowledge->lib         = $knowledgeLibID;
        $knowledge->type        = 'object';
        $knowledge->contentType = 'markdown';
        $knowledge->objectType  = $objectType ;

        if($objectType == 'release' && $zentaoData) $zentaoData = $this->ai->prepareReleaseKnowledgeImportList($zentaoData);

        $langMap = $this->ai->prepareMarkdownLangMap($objectType);

        foreach($zentaoData as $item)
        {
            $objectID = isset($item['id']) ? (int)$item['id'] : 0;
            if(!$objectID && isset($item['objectID'])) $objectID = (int)$item['objectID'];

            $markdownTarget = is_array($item) ? (object)$item : $item;
            if($objectType == 'doc') $markdownTarget->api = !empty($markdownTarget->protocol);

            $markdown       = $zaiClass::convertTargetToMarkdown($objectType, $markdownTarget, $langMap);

            $knowledge->title      = empty($item['title']) ? $item['name'] : $item['title'];
            $knowledge->objectID   = $objectID;
            $knowledge->objectData = $this->ai->buildKnowledgeObjectData($objectType, $item);
            $knowledge->attrs      = json_encode(empty($markdown['attrs']) ? ['objectType' => $objectType , 'objectID' => $objectID] : $markdown['attrs']);
            $knowledge->content    = empty($markdown['content']) ? '' : $markdown['content'];

            $existAndNotDeleted = isset($existData[$objectID]) && $existData[$objectID]->deleted == '0';

            if($existAndNotDeleted)
            {
                $knowledge->editedBy   = $user;
                $knowledge->editedDate = $now;

                $result = $this->ai->updateKnowledge($existData[$objectID]->id, $knowledge, true);
                if(!$result) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            }
            else
            {
                $knowledge->createdBy   = $user;
                $knowledge->createdDate = $now;

                $this->ai->createKnowledge($knowledge, true);
                if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            }
        }

        return $this->send([
            'result'     => 'success',
            'message'    => $this->lang->saveSuccess,
            'closeModal' => true,
            'load'       => inlink('knowledgelibview', "id={$knowledgeLibID}&type=object_{$objectType}"),
            'callback'   => ['name' => 'requestSyncObjectListToZAI', 'params' => [$knowledgeLibID, $objectType, true]]
        ]);
    }
}

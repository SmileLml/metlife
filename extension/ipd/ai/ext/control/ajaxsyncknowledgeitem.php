<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax 更新知识条目到 ZAI。
     * Ajax sync knowledge item to ZAI.
     *
     * @param  int    $id    知识条目 ID
     * @param  string $force 是否强制同步, 'yes' 表示强制同步, 'no' 表示不强制同步，'update' 表示先从原始对象更新内容再进行同步
     * @access public
     */
    public function ajaxSyncKnowledgeItem($id, $force = 'no')
    {
        $this->app->loadLang('zai');

        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => $this->lang->zai->onlyPostRequest));

        $knowledge = $this->ai->getKnowledgeItemByID($id);
        if(!$knowledge) return $this->send(array('result' => 'fail', 'message' => $this->lang->notFound));

        $knowledgeLib = $this->ai->getKnowledgeLibByID($knowledge->lib);
        if(!$knowledgeLib) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noKnowledgeLib));
        if(!$this->ai->checkKnowledgeLibPriv($knowledgeLib)) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noPrivToView));

        if($force == 'no' && $knowledge->syncedDate && $knowledge->syncedDate != '0000-00-00 00:00:00' && strtotime($knowledge->editedDate) <= strtotime($knowledge->syncedDate))
        {
            /* 比较 editedDate 和 syncedDate，如果 editedDate 早于 syncedDate，则无须更新。 */
             return $this->send(array('result' => 'success', 'syncedDate' => $knowledge->syncedDate));
        }

        if($force == 'update' && $knowledge->type == 'object')
        {
            $result = $this->ai->updateKnowledgeItemFromSource($knowledge);
        }
        else
        {
            $result = $this->ai->updateExternalKnowledge($knowledge);
        }

        if($result) return $this->send(array('result' => 'success', 'syncedDate' => helper::now()));

        return $this->send(array('result' => 'fail', 'message' => $this->lang->zai->syncRequestFailed));
    }
}

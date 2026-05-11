<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 获取知识库条目分块。
     * Get knowledge item chunks.
     *
     * @param  int $id 知识条目 ID
     * @access public
     */
    public function ajaxGetKnowledgeChunks($id)
    {
        $knowledge = $this->ai->getKnowledgeItemByID($id);
        if(!$knowledge) return $this->send(array('result' => 'fail', 'message' => $this->lang->notFound));

        $attrs = !empty($knowledge->attrs) ? json_decode($knowledge->attrs, true) : [];
        if(isset($attrs['error'])) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->getKnowledgeChunksFailed, 'error' => $attrs['error']));

        $knowledgeLib = $this->ai->getKnowledgeLibByID($knowledge->lib);
        if(!$knowledgeLib) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noKnowledgeLib));
        if(!$this->ai->checkKnowledgeLibPriv($knowledgeLib)) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noPrivToView));

        if($this->ai->isKnowledgeNeedSync($knowledge)) return $this->send(array('result' => 'success', 'data' => array(), 'needSync' => true, 'message' => $this->lang->ai->knowledgeLibs->needSyncKnowledgeItem));

        $chunks = $this->loadModel('zai')->getKnowledgeChunks($knowledgeLib->externalID, $knowledge->externalID);
        if(!is_array($chunks)) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->getKnowledgeChunksFailed));

        return $this->send(array('result' => 'success', 'data' => $chunks));
    }
}

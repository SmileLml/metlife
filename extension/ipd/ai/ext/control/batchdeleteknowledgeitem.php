<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 批量删除知识条目。
     * Batch delete knowledge items.
     *
     * @access public
     * @return void
     */
    public function batchDeleteKnowledgeItem()
    {
        $knowledgeItemList = $this->post->knowledgeItem ? $this->post->knowledgeItem : array();
        if(empty($knowledgeItemList)) return $this->send(array('result' => 'fail', 'message' => $this->lang->ai->knowledgeLibs->noItemSelected));

        $this->ai->batchDeleteKnowledgeItem($knowledgeItemList);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        return $this->send(array('result' => 'success', 'message' => $this->lang->deleteSuccess, 'load' => true));
    }
}

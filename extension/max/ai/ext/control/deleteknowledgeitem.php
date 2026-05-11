<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 删除知识条目。
     * Delete knowledge item.
     *
     * @param  int    $id 知识条目 ID
     * @param  int    $knowledgeLibID
     * @access public
     */
    public function deleteKnowledgeItem($id, $knowledgeLibID)
    {
        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => 'Method not allowed'));

        $result = $this->ai->deleteKnowledgeItem($id);
        $url    = $this->createLink('ai', 'knowledgelibview', "id=$knowledgeLibID");
        if($result) return $this->send(array('result' => 'success', 'message' => $this->lang->deleteSuccess, 'load' => $url));

        $error   = dao::getError();
        $message = $error ? $error : $this->lang->fail;
        return $this->send(array('result' => 'fail', 'message' => $message));
    }
}

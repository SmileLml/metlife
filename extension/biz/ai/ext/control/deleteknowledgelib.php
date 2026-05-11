<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 删除知识库。
     * Delete knowledge library.
     *
     * @param  int $id 知识库 ID
     * @access public
     */
    public function deleteKnowledgeLib($id)
    {
        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => 'Method not allowed'));

        $result = $this->ai->deleteKnowledgeLib($id);

        if($result) return $this->send(array('result' => 'success', 'message' => $this->lang->deleteSuccess));

        $error   = dao::getError();
        $message = $error ? $error : $this->lang->fail;
        return $this->send(array('result' => 'fail', 'message' => $message));
    }
}

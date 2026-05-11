<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 下架知识库。
     * Unpublish knowledge library.
     *
     * @param  int $id 知识库 ID
     * @access public
     */
    public function unpublishKnowledgeLib($id)
    {
        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => 'Method not allowed'));

        $result = $this->ai->unpublishKnowledgeLib($id);

        if($result) return $this->send(array('result' => 'success', 'message' => $this->lang->ai->prompts->action->unpublishSuccess));

        $error   = dao::getError();
        $message = $error ? $error : $this->lang->fail;
        return $this->send(array('result' => 'fail', 'message' => $message));
    }
}

<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 发布知识库。
     * Publish knowledge library.
     *
     * @param  int $id 知识库 ID
     * @access public
     */
    public function publishKnowledgeLib($id)
    {
        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => 'Method not allowed'));

        $result = $this->ai->publishKnowledgeLib($id);

        if($result) return $this->send(array('result' => 'success', 'message' => $this->lang->ai->prompts->action->publishSuccess));

        $error   = dao::getError();
        $message = $error ? $error : $this->lang->fail;
        return $this->send(array('result' => 'fail', 'message' => $message));
    }
}

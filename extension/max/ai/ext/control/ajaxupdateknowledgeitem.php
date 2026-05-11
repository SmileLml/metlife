<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax 更新知识条目。
     * Ajax update knowledge item.
     *
     * @param  int $id 知识条目 ID
     * @access public
     */
    public function ajaxUpdateKnowledgeItem($id)
    {
        if($_SERVER['REQUEST_METHOD'] != 'POST') return $this->send(array('result' => 'fail', 'message' => 'Method not allowed'));

        $data = form::data($this->config->ai->form->knowledge->editText)->get();

        if(empty($data->title)) return $this->send(array('result' => 'fail', 'message' => sprintf($this->lang->error->notempty, $this->lang->ai->knowledgeLibs->knowledgeName)));

        $result = $this->ai->updateKnowledgeItem($id, $data);

        if($result) return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'data' => $data));

        $error = dao::getError();
        $message = $error ? $error : $this->lang->fail;
        return $this->send(array('result' => 'fail', 'message' => $message));
    }
}

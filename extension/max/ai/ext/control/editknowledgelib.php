<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 编辑知识库页面。
     * Edit knowledge base page.
     *
     * @param  int    $id   知识库 ID
     * @access public
     */
    public function editKnowledgeLib($id)
    {
        if($_POST)
        {
            $knowledgeLib = form::data($this->config->ai->form->knowledgeLib->edit)->get();

            $result = $this->ai->editKnowledgeLib($id, $knowledgeLib);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => true));
        }

        $knowledgeLibData = $this->ai->getKnowledgeLibByID($id);
        if(empty($knowledgeLibData)) return $this->sendError($this->lang->ai->knowledgeLibs->noKnowledgeLib);

        $this->view->title         = $knowledgeLibData->type === 'my' ? $this->lang->ai->knowledgeLibs->editMyKnowledgeLib : $this->lang->ai->knowledgeLibs->editTeamKnowledgeLib;
        $this->view->type          = $knowledgeLibData->type;
        $this->view->knowledgeLib  = $knowledgeLibData;
        $this->display('ai', 'createknowledgelib');
    }
}

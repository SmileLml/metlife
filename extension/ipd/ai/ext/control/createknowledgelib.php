<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 创建知识库页面。
     * Create knowledge base page.
     *
     * @param  string $type 类型：my - 我的知识库，team - 组织知识库
     * @access public
     */
    public function createKnowledgeLib($type = 'my')
    {
        if($_POST)
        {
            $knowledgeLib = form::data($this->config->ai->form->knowledgeLib->create)->get();
            $knowledgeLib->type       = $type;
            $knowledgeLib->importType = 'custom';

            $knowledgeLibID = $this->ai->createKnowledgeLib($knowledgeLib);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $redirectUrl = $type === 'my' ? inlink('myknowledgelib') : inlink('teamknowledgelib');
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => $redirectUrl));
        }

        $this->view->title = $type === 'my' ? $this->lang->ai->knowledgeLibs->createMyKnowledgeLib : $this->lang->ai->knowledgeLibs->createTeamKnowledgeLib;
        $this->view->type  = $type;
        $this->display();
    }
}

<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 搜索知识库
     * Search knowledgeLib.
     *
     * @param  int    $knowledgeLibID 知识库ID
     * @access public
     * @return void
     */
    public function searchKnowledgeLib($knowledgeLibID, $type = '', $contentID = 0)
    {
        $knowledgeLib = $this->ai->getKnowledgeLibByID($knowledgeLibID);
        $from         = $knowledgeLib->type == 'my' ? 'myknowledgelib' : 'teamknowledgelib';
        $content      = '';
        $isEmpty      = false;
        $result       = array();

        $this->lang->aiapp->menu->knowledgelib['subMenu']->$from['alias'] = 'searchknowledgelib';

        if($_POST)
        {
            $data    = form::data($this->config->ai->form->knowledgeLib->search)->get();
            $content = $data->content;
            $result  = $this->loadModel('zai')->searchKnowledgeChunks($content, $knowledgeLib->externalID);
            $isEmpty = empty($result);
        }

        $this->view->title        = $this->lang->ai->knowledgeLibs->searchTest;
        $this->view->knowledgeLib = $knowledgeLib;
        $this->view->type         = $type;
        $this->view->contentID    = $contentID;
        $this->view->content      = $content;
        $this->view->isEmpty      = $isEmpty;
        $this->view->result       = $result ?? array();

        $this->display();
    }
}

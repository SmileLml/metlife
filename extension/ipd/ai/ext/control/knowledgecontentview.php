<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 知识库内容视图。
     * Knowledge content view.
     *
     * @param  int $id 知识库ID
     * @access public
     */
    public function knowledgeContentView($id)
    {
        $knowledgeData = $this->ai->getKnowledgeItemByID($id);

        $this->view->content = $knowledgeData->content;
        $this->view->title   = $this->lang->ai->knowledgeLibs->viewContent;
        $this->display();
    }
}

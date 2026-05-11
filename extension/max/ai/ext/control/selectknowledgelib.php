<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 选择知识库页面。
     * Select knowledge base page.
     *
     * @param  string $selectedID   已选中的知识库 ID，如 1,2,3
     * @param  string $callback     回调函数
     * @param  int    $multiple     是否多选，0 - 否，1 - 是
     * @param  int    $showSelected 是否显示已选中的知识库，0 - 否，1 - 是
     * @param  string $current      当前选中的知识库 ID，如 1,2,3
     * @access public
     */
    public function selectKnowledgeLib($selectedID = '', $callback = '', $multiple = 0, $showSelected = 0, $current = '')
    {
        $selectedID    = explode(',', $selectedID);
        $knowledgeLibs = $this->ai->getKnowledgeLibs('my', '', '1');

        $options = array();
        foreach($knowledgeLibs as $lib)
        {
            if(!$showSelected && in_array($lib->id, $selectedID)) continue;

            $options[]  = array('text' => $lib->name, 'value' => $lib->id, 'disabled' => in_array($lib->id, $selectedID));
        }

        $this->view->knowledgeLibs = array_values($knowledgeLibs);
        $this->view->options       = $options;
        $this->view->selectedID    = $selectedID;
        $this->view->callback      = $callback;
        $this->view->multiple      = (bool)$multiple;
        $this->view->current       = $current;
        $this->view->title         = $this->lang->ai->knowledgeLibs->selectKnowledgeLib;
        $this->display();
    }
}

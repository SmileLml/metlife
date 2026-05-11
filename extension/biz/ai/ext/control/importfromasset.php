<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 从资产库导入知识库
     * Import knowledge base from asset library
     *
     * @param  string $type 类型：my - 我的知识库，team - 组织知识库
     * @access public
     */
    public function importFromAsset($type = 'my')
    {
        if(!empty($_POST))
        {
            $knowledgeLib = form::data($this->config->ai->form->knowledgeLib->importFromAsset)->get();
            $knowledgeLib->type = $type;

            $knowledgeLibID = $this->ai->importFromAsset($knowledgeLib);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $redirectUrl = $type === 'my' ? inlink('myknowledgelib') : inlink('teamknowledgelib');
            return $this->send(array('result' => 'success', 'message' => $this->lang->importSuccess, 'closeModal' => true, 'load' => $redirectUrl, 'callback' => ['name' => 'requestSyncObjectListToZAI', 'params' => [$knowledgeLibID, 'all', true]]));
        }

        $this->view->type  = $type;
        $this->view->title = $this->lang->ai->knowledgeLibs->importActions['asset'];
        $this->display();
    }
}

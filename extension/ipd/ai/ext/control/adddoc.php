<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 添加文档
     * Add document.
     *
     * @access public
     * @return void
     */
    public function addDoc($lib, $from)
    {
        if(!common::hasPriv('ai', 'createknowledge')) $this->loadModel('common')->deny('ai', 'createknowledge', false);
        $this->loadModel('doc');

        $this->view->title = $this->lang->ai->knowledgeLibs->addDoc;
        $this->view->lib   = $lib;
        $this->view->from  = $from;
        $this->view->users = $this->loadModel('user')->getPairs('noletter');

        $this->display();
    }
}

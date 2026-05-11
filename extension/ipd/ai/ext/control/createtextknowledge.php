<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 知识库 - 创建自定义文本。
     * Create custom text for knowledge base.
     *
     * @param  int    $lib  知识库 ID
     * @param  string $from 来源页面
     * @access public
     */
    public function createTextKnowledge($lib, $from = 'myknowledgelib')
    {
        if(!common::hasPriv('ai', 'createknowledge')) $this->loadModel('common')->deny('ai', 'createknowledge', false);

        if($_POST)
        {
            $knowledge = form::data($this->config->ai->form->knowledge->createText)->get();
            $knowledge->lib = $lib;

            if(empty($knowledge->title)) dao::$errors['title'] = sprintf($this->lang->error->notempty, $this->lang->ai->knowledgeLibs->knowledgeName);
            if(empty($knowledge->content)) dao::$errors['content'] = sprintf($this->lang->error->notempty, $this->lang->ai->knowledgeLibs->knowledgeContent);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $contentID = $this->ai->createKnowledge($knowledge);

            if($contentID)
            {
                $url = $this->createLink('ai', 'knowledgelibview', "id={$lib}&type=text&contentId={$contentID}");
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => $url));
            }

            return $this->send(array('result' => 'fail', 'message' => $this->lang->fail));
        }

        $this->display();
    }
}

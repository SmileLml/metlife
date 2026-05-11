<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * Ajax获取知识库列表
     * Ajax get knowledge library list
     *
     * @param  string $type 类型：my - 我的知识库，team - 组织知识库
     * @access public
     * @return void
     */
    public function ajaxGetKnowledgeLibs($type = 'my')
    {
        $knowledgeLibs = $this->ai->getKnowledgeLibs($type, '', '1');

        return $this->send(array_values($knowledgeLibs));
    }
}

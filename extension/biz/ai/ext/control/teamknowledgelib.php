<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * 团队知识库列表。
     * Team knowledge library list.
     *
     * @param  string $category   分类
     * @param  string $published  发布状态（或 bysearch）
     * @param  string $orderBy    排序
     * @param  int    $param      参数（queryID 或其他）
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     */
    public function teamKnowledgeLib($category = '', $published = '', $orderBy = 'id_desc', $param = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->lang->aiapp->menu->knowledgelib['subModule'] = 'ai';
        $data = $this->ai->browseKnowledgeLib('team', $category, $published, $orderBy, $param, $recTotal, $recPerPage, $pageID);

        $this->view->knowledgeLibs   = $data->knowledgeLibs;
        $this->view->users           = $data->users;
        $this->view->userList        = $data->userList;
        $this->view->category        = $data->category;
        $this->view->published       = $data->published;
        $this->view->orderBy         = $data->orderBy;
        $this->view->pager           = $data->pager;
        $this->view->title           = $this->lang->ai->knowledgeLibs->teamKnowledgeLib;
        $this->view->currentMethod   = 'teamknowledgelib';

        $this->display('ai', 'knowledgelib');
    }
}

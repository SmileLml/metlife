<?php
helper::importControl('ai');
class myAI extends ai
{
    /**
     * AJAX获取文档列表
     * AJAX get doc list.
     *
     * @access public
     * @return void
     */
    public function ajaxGetDoc($libID, $space, $browseType = 'all')
    {
        if($space == 'api')
        {
            $docs = $browseType == 'all' ? $this->loadModel('api')->getListByModuleID($libID) : array();
        }
        else
        {
            $docIdList = $this->loadModel('doc')->getPrivDocs(array($libID), 0);
            $docs      = $this->dao->select('*')->from(TABLE_DOC)
                ->where('lib')->eq($libID)
                ->andWhere('deleted')->eq(0)
                ->beginIF($browseType == 'all')->andWhere("(status = 'normal' or (status = 'draft' and addedBy='{$this->app->user->account}'))")->fi()
                ->beginIF($browseType == 'draft')->andWhere('status')->eq('draft')->andWhere('addedBy')->eq($this->app->user->account)->fi()
                ->andWhere('id')->in($docIdList)
                ->orderBy('order_asc,id_desc')
                ->fetchAll();
        }
        $this->send($docs);
    }
}

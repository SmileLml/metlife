<?php
helper::importControl('testreport');
class myTestreport extends testreport
{
        /**
     * 浏览测试报告。
     * Browse report.
     *
     * @param  int    $objectID
     * @param  string $objectType
     * @param  int    $extra
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($objectID = 0, $objectType = 'product', $extra = 0, $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1, $currentObjectID = 0, $currentObjectType = '')
    {
        if(strpos('product|execution|project', $objectType) === false) return $this->send(array('result' => 'fail', 'message' => 'Type Error!'));

        $objectID = $this->commonAction($objectID, $objectType);
        $object   = $this->{$objectType}->getById($objectID);
        if($extra) $task = $this->testtask->getByID($extra);


        $reports = $this->getReportsForBrowse(($currentObjectType == 'product') ? $currentObjectID : $objectID, $currentObjectType ? $currentObjectType : $objectType, $extra, $orderBy, $recTotal, $recPerPage, $pageID);
        if(empty($reports) && common::hasPriv('testreport', 'create'))
        {
            $param = '';
            $taskIdList = empty($_POST['taskIdList']) ? $extra : implode(',', $_POST['taskIdList']);
            if($objectType == 'product' && $extra) $param = "objectID={$extra}&objectType=testtask";
            if(in_array($objectType, array('project', 'execution')) && ($extra || !empty($_POST['taskIdList']))) $param = "objectID={$objectID}&objectType={$objectType}&extra={$taskIdList}";
            if($param)
            {
                $url = $this->createLink('testreport', 'create', $param);
                $this->locate($url);
            }
        }

        $this->session->set('reportList', $this->app->getURI(true), $this->app->tab);

        $executions = array();
        $tasks      = array();
        foreach($reports as $report)
        {
            $executions[$report->execution] = $report->execution;
            foreach(explode(',', $report->tasks) as $taskID) $tasks[$taskID] = $taskID;
        }
        if($objectType != 'product') $this->view->currentProducts   = $this->loadModel('product')->getProducts($objectID, 'all', '', false);

        $this->view->title             = ($extra ? $task->name : $object->name) . $this->lang->hyphen . $this->lang->testreport->common;
        $this->view->reports           = $reports;
        $this->view->orderBy           = $orderBy;
        $this->view->objectID          = $objectID;
        $this->view->objectType        = $objectType;
        $this->view->currentObjectID   = $currentObjectID;
        $this->view->currentObjectType = $currentObjectType;
        $this->view->object            = $object;
        $this->view->extra             = $extra;
        $this->view->users             = $this->user->getPairs('noletter|noclosed|nodeleted');
        $this->view->tasks             = $tasks ? $this->loadModel('testtask')->getPairsByList($tasks) : array();
        $this->view->executions        = $this->dao->select('id,name')->from(TABLE_PROJECT)->fetchPairs();
        $this->view->canBeChanged      = common::canModify($objectType, $object); // Determines whether an object is editable.
        $this->display();
    }
}
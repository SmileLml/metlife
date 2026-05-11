<?php
/**
 * The control file of auditcl module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     activity
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class auditcl extends control
{
    /**
     * Browse auditcls.
     *
     * @param  int    $groupID
     * @param  int    $processID
     * @param  string $browseType
     * @param  string $param
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($groupID = 0, $processID = 0, $browseType = 'all', $param = '', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 50, $pageID = 1)
    {
        $browseType = strtolower($browseType);

        /* Build the search form. */
        $queryID   = ($browseType == 'bysearch') ? (int)$param : 0;
        $actionURL = $this->createLink('auditcl', 'browse', "groupID=$groupID&processID=$processID&browseType=bysearch&queryID=myQueryID");
        $this->auditcl->buildSearchForm($groupID, $queryID, $actionURL);

        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        $auditclList = $this->auditcl->getList($groupID, $browseType, $processID, $queryID, $orderBy, $pager);

        $this->view->title = $this->lang->auditcl->common . $this->lang->hyphen . $this->lang->auditcl->browse;

        $this->view->groupID      = $groupID;
        $this->view->browseType   = $browseType;
        $this->view->param        = $param;
        $this->view->orderBy      = $orderBy;
        $this->view->pager        = $pager;
        $this->view->processID    = $processID;
        $this->view->auditclList  = $auditclList;
        $this->view->hasAuditcl   = $this->loadModel('workflowGroup')->hasFeature($groupID, 'auditplan');
        $this->view->moduleTree   = $this->auditcl->getTree($groupID);
        $this->view->users        = $this->loadModel('user')->getPairs('noletter');

        $this->display();
    }

    /**
     * Edit a auditcl.
     *
     * @param  int    $auditclID
     * @access public
     * @return void
     */
    public function edit($auditclID)
    {
        $auditcl = $this->auditcl->getById($auditclID);
        if($_POST)
        {
            $this->auditcl->update($auditclID);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "groupID={$auditcl->workflowGroup}")));
        }

        $this->view->title      = $this->lang->auditcl->common . $this->lang->hyphen . $this->lang->auditcl->edit;
        $this->view->groupID    = $auditcl->workflowGroup;
        $this->view->auditcl    = $auditcl;
        $this->view->activities = $this->loadModel('activity')->getPairs($auditcl->workflowGroup, $auditcl->process);
        $this->view->processes  = $this->loadModel('process')->getPairs($auditcl->workflowGroup);
        $this->view->users      = $this->loadModel('user')->getPairs('noclosed');
        $this->display();
    }

    /**
     * Delete a auditcl.
     *
     * @param  int    $auditclID
     * @access public
     * @return void
     */
    public function delete($auditclID)
    {
        $auditcl = $this->auditcl->fetchByID($auditclID);
        $this->auditcl->delete(TABLE_AUDITCL, $auditclID);
        return $this->send(array('result' => 'success', 'load' => inlink('browse', "groupID={$auditcl->workflowGroup}")));
    }

    /**
     * View a auditcl.
     *
     * @param  int    $auditclID
     * @access public
     * @return void
     */
    public function view($auditclID)
    {
        $this->loadModel('action');

        $this->view->title      = $this->lang->auditcl->common . $this->lang->hyphen . $this->lang->auditcl->view;
        $this->view->position[] = $this->lang->auditcl->view;

        $this->view->auditcl = $this->auditcl->getById($auditclID);
        $this->view->actions = $this->action->getList('auditcl', $auditclID);
        $this->view->users   = $this->loadModel('user')->getPairs('noletter');

        $this->display();
    }

    /**
     * Batch Create auditcls.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function batchCreate($groupID = 0)
    {
        if($_POST)
        {
            $this->auditcl->batchCreate($groupID);
            if(dao::isError())
            {
                $message = current(dao::getError());
                return $this->send(array('result' => 'fail', 'message' => $message));
            }

            return $this->send(array('result' => 'success', 'message' => $this->lang->auditcl->addSuccess, 'load' => inlink('browse', "groupID=$groupID")));
        }

        $this->view->title        = $this->lang->auditcl->batchCreate;
        $this->view->processGroup = $this->auditcl->getProcessGroup($groupID);
        $this->view->groupID      = $groupID;

        $this->display();
    }

    /**
     * Batch edit auditcls.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function batchEdit($groupID = 0)
    {
        if($this->post->title)
        {
            $this->auditcl->batchUpdate();

            if(dao::isError())
            {
                $message = current(dao::getError());
                return $this->send(array('result' => 'fail', 'message' => $message));
            }

            return $this->send(array('result' => 'success', 'load' => inlink('browse', "groupID=$groupID")));
        }

        $auditclIDList = $this->post->auditclIdList ? $this->post->auditclIdList : array();
        if(empty($auditclIDList)) return $this->send(array('result' => 'success', 'locate' => inlink('browse', "groupID=$groupID")));

        $this->view->title        = $this->lang->auditcl->batchEdit;
        $this->view->groupID      = $groupID;
        $this->view->users        = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->processGroup = $this->auditcl->getUpdateList($auditclIDList);
        $this->display();
    }

    /**
     * ajax get all review.
     *
     * @param  int    $groupID
     * @param  int    $processID
     * @access public
     * @return string
     */
    public function ajaxGetActivities($groupID = 0, $processID = 0)
    {
        $items = array();
        $activities = $this->loadModel('activity')->getPairs($groupID, $processID);
        foreach($activities as $activityID => $activityName)
        {
            $items[] = array('value' => $activityID, 'text' => $activityName);
        }

        return print(json_encode($items));
    }
}
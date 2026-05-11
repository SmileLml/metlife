<?php
/**
 * The control file of activity module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     activity
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class activity extends control
{
    /**
     * 活动列表。
     * Browse activities.
     *
     * @param  int    $groupID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $scrollButtom
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($groupID = 0, $browseType = 'all', $param = 0, $orderBy = 'order_asc', $scrollButtom = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        /* Build the search form. */
        $browseType = strtolower($browseType);
        $queryID    = ($browseType == 'bysearch')  ? (int)$param : 0;
        $moduleID   = ($browseType == 'byprocess') ? (int)$param : 0;
        $actionURL  = $this->createLink('activity', 'browse', "groupID={$groupID}&browseType=bySearch&param=myQueryID");
        $processes  = $this->activity->getProcessPairs($groupID);

        $this->config->activity->search['params']['process']['values'] = $processes;
        $this->activity->buildSearchForm($queryID, $actionURL);

        /* Init pager and get activities. */
        $this->app->loadClass('pager', $static = true);
        $pager      = pager::init($recTotal, $recPerPage, $pageID);
        $activities = $this->activity->getList($groupID, $browseType, $param, true, $orderBy, $pager);

        $this->view->title        = $this->lang->activity->common . $this->lang->hyphen . $this->lang->activity->browse;
        $this->view->activities   = $activities;
        $this->view->browseType   = $browseType;
        $this->view->param        = $param;
        $this->view->orderBy      = $orderBy;
        $this->view->pager        = $pager;
        $this->view->groupID      = $groupID;
        $this->view->hasProcess   = $this->loadModel('workflowgroup')->hasFeature($groupID, 'process');
        $this->view->moduleID     = $moduleID;
        $this->view->scrollButtom = $scrollButtom;
        $this->view->users        = $this->loadModel('user')->getPairs('noletter');
        $this->view->moduleTree   = $this->activity->getTree($groupID);
        $this->view->processes    = $processes;
        $this->display();
    }

    /**
     * 创建活动。
     * Create an activity.
     *
     * @param  int    $groupID
     * @param  int    $processID
     * @param  string $from
     * @access public
     * @return void
     */
    public function create($groupID, $processID = 0, $from = '')
    {
        if($_POST)
        {
            $formData   = form::data($this->config->activity->form->create)->add('workflowGroup', $groupID)->get();
            $formData   = $this->loadModel('file')->processImgURL($formData, $this->config->activity->editor->create['id'], $this->post->uid);
            $activityID = $this->activity->create($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if($from == 'deliverable')
            {
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'callback' => "refreshActivity('$activityID')"));
            }

            $processID  = !empty($_POST['process']) ? $this->post->process : 0;
            $activities = $this->activity->getList($groupID, 'byprocess', $processID);
            if(count($activities) > $this->cookie->pagerActivityBrowse) helper::setcookie('pagerActivityBrowse', count($activities), 0, null, '', false, false);
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inLink('browse', "groupID=$groupID&browseType=byprocess&param=$processID"), 'callback' => "zui.DTable.query().$.scroll({to: 'bottom'})"));
        }

        $this->view->title     = $this->lang->activity->create;
        $this->view->groupID   = $groupID;
        $this->view->processID = $processID;
        $this->view->processes = $this->activity->getProcessPairs($groupID);
        $this->display();
    }

    /**
     * 批量创建活动。
     * Batch create activities.
     *
     * @param  int    $groupID
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function batchCreate($groupID, $processID = 0)
    {
        if($_POST)
        {
            $this->activity->batchCreate($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $processID  = !empty(array_filter($_POST['process'])) ? current($_POST['process']) : 0;
            $activities = $this->activity->getList($groupID, 'byprocess', $processID);
            if(count($activities) > $this->cookie->pagerActivityBrowse) helper::setcookie('pagerActivityBrowse', count($activities), 0, null, '', false, false);
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inLink('browse', "groupID=$groupID&browseType=byprocess&param=$processID&orderBy=order_asc&scrollButtom=1")));
        }

        $this->view->title     = $this->lang->activity->common . $this->lang->hyphen . $this->lang->activity->batchCreate;
        $this->view->groupID   = $groupID;
        $this->view->processID = $processID;
        $this->view->processes = $this->activity->getProcessPairs($groupID);
        $this->display();
    }

   /**
    * 批量编辑活动。
    * Batch update activities.
    *
    * @param  int    $groupID
    * @access public
    * @return void
    */
    public function batchEdit($groupID = 0)
    {
        if($this->post->name)
        {
            $this->activity->batchUpdate($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "groupID=$groupID")));
        }

        $activityIdList = $this->post->activityIdList;
        if(empty($activityIdList)) return $this->send(array('result' => 'success', 'load' => inlink('browse', "groupID=$groupID")));

        $this->view->title      = $this->lang->activity->common . $this->lang->hyphen . $this->lang->activity->batchEdit;
        $this->view->groupID    = $groupID;
        $this->view->processes  = $this->activity->getProcessPairs($groupID);
        $this->view->activities = $this->activity->getByList($activityIdList);
        $this->display();
    }

    /**
     * 活动详情。
     * View an activity.
     *
     * @param  int    $activityID
     * @access public
     * @return void
     */
    public function view($activityID)
    {
        $activity = $this->activity->getById($activityID);

        $this->view->title     = $this->lang->activity->common . $this->lang->hyphen . $this->lang->activity->view;
        $this->view->activity  = $activity;
        $this->view->groupID   = $activity->workflowGroup;
        $this->view->users     = $this->loadModel('user')->getPairs('noletter');
        $this->view->actions   = $this->loadModel('action')->getList('activity', $activity->id);
        $this->view->processes = $this->activity->getProcessPairs($activity->workflowGroup);
        $this->display();
    }

    /**
     * 编辑活动。
     * Edit an activity.
     *
     * @param  int    $activityID
     * @access public
     * @return void
     */
    public function edit($activityID)
    {
        if($_POST)
        {
            $formData = form::data($this->config->activity->form->edit)->add('id', $activityID)->get();
            $formData = $this->loadModel('file')->processImgURL($formData, $this->config->activity->editor->edit['id'], $this->post->uid);
            $this->activity->update($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $activity = $this->activity->getById($activityID);

        if($activity->optional == 'no') $noTrimDeliverables = $this->activity->getDeliverables($activityID, 'noTrim');

        $this->view->title       = $this->lang->activity->edit;
        $this->view->activity    = $activity;
        $this->view->process     = $this->activity->getProcessPairs($activity->workflowGroup);
        $this->view->needConfirm = !empty($noTrimDeliverables);
        $this->display();
    }

    /**
     * 删除活动。
     * Delete an activity.
     *
     * @param  int    $activityID
     * @access public
     * @return void
     */
    public function delete($activityID)
    {
        $deliverable = $this->dao->select('id')->from(TABLE_DELIVERABLE)->where('activity')->eq($activityID)->andWhere('deleted')->eq('0')->limit(1)->fetch('id');
        if($deliverable) return $this->send(array('result' => 'fail', 'message' => $this->lang->activity->deleteFail));

        $this->activity->delete(TABLE_ACTIVITY, $activityID);
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * Output List.
     *
     * @param  int    $activityID
     * @access public
     * @return void
     */
    public function outputList($activityID = 0)
    {
        $this->view->outputList = $this->activity->getOutputPairs($activityID);
        $this->display();
    }

    /**
     * Update order.
     *
     * @access public
     * @return void
     */
    public function ajaxUpdateOrder()
    {
        $idList  = json_decode($this->post->orders, true);
        $orderBy = $this->post->orderBy;

        if(strpos($orderBy, 'order') === false) return false;

        $idList = array_flip($idList);
        ksort($idList);

        $data = $this->dao->select('id, `order`')->from(TABLE_ACTIVITY)->where('id')->in($idList)->orderBy($orderBy)->fetchPairs('order', 'id');
        foreach($data as $order => $id)
        {
            $newID = array_shift($idList);
            if($id == $newID) continue;
            $this->dao->update(TABLE_ACTIVITY)->set('`order`')->eq($order)->where('id')->eq($newID)->exec();
        }
    }
}

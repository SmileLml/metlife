<?php
/**
 * The control file of process module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Fangzhou Hu <hufangzhou@easycorp.ltd>
 * @package     process
 * @version     $Id$
 * @link        http://www.zentao.net
 */
class process extends control
{

    /**
     * 过程列表。
     * Get process list data.
     *
     * @param  int    groupID
     * @param  string $browseType bySearch|all
     * @param  int    param
     * @param  string orderBy
     * @param  int    recTotal
     * @param  int    recPerPage
     * @param  int    pageID
     * @access public
     * @return void
     */
    public function browse($groupID = 0, $browseType = 'all', $param = 0, $orderBy = 'order_asc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $browseType = strtolower($browseType);

        /* Load pager */
        $this->app->loadClass('pager', true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        $modules = $this->loadModel('tree')->getModulePairs($groupID, 'process');
        $this->config->process->search['params']['module']['values'] = $modules;

        /* Build the search form. */
        $queryID   = ($browseType == 'bysearch') ? (int)$param : 0;
        $moduleID  = ($browseType == 'bymodule') ? (int)$param : 0;
        $actionURL = $this->createLink('process', 'browse', "groupID=$groupID&browseType=bysearch&queryID=myQueryID");
        $this->process->buildSearchForm($actionURL, $queryID);

        $this->view->title       = $this->lang->process->common . $this->lang->hyphen . $this->lang->process->browse;
        $this->view->pager       = $pager;
        $this->view->param       = $param;
        $this->view->orderBy     = $orderBy;
        $this->view->browseType  = $browseType;
        $this->view->moduleID    = $moduleID;
        $this->view->groupID     = $groupID;
        $this->view->hasProcess  = $this->loadModel('workflowgroup')->hasFeature($groupID, 'process');
        $this->view->modules     = $modules;
        $this->view->processList = $this->process->getList($groupID, $browseType, $moduleID, $queryID, $orderBy, $pager);
        $this->view->moduleTree  = $this->loadModel('tree')->getTreeMenu((int)$groupID, 'process', 0, array('processModel', 'createProcessLink'), array());
        $this->view->users       = $this->loadModel('user')->getPairs('noletter|pofirst|nodeleted');
        $this->display();
    }

    /**
     * 创建过程。
     * Create a process.
     *
     * @param  int    $groupID
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function create($groupID, $moduleID = 0)
    {
        if($_POST)
        {
            $formData = form::data($this->config->process->form->create)->add('workflowGroup', $groupID)->get();
            $formData = $this->loadModel('file')->processImgURL($formData, $this->config->process->editor->create['id'], $this->post->uid);
            $this->process->create($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $loadURL = !empty($formData->module) ? inlink('browse', "groupID={$groupID}&browseType=bymodule&param={$formData->module}") : inlink('browse', "groupID={$groupID}");
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $loadURL, 'closeModal' => true));
        }

        $this->view->title    = $this->lang->process->create;
        $this->view->groupID  = $groupID;
        $this->view->moduleID = $moduleID;
        $this->view->modules  = $this->loadModel('tree')->getModulePairs($groupID, 'process');
        $this->display();
    }

   /**
    * 批量创建过程。
    * Batch create processes.
    *
    * @param  int    $groupID
    * @param  int    $moduleID
    * @access public
    * @return void
    */
    public function batchCreate($groupID, $moduleID = 0)
    {
        if($_POST)
        {
            $this->process->batchCreate($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $moduleID = current($this->post->module);
            $locate   = $moduleID ? inlink('browse', "groupID=$groupID&browseType=bymodule&param=$moduleID") : inlink('browse', "groupID=$groupID");
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $locate));
        }

        $this->view->title    = $this->lang->process->common . $this->lang->hyphen . $this->lang->process->batchCreate;
        $this->view->groupID  = $groupID;
        $this->view->moduleID = $moduleID;
        $this->view->modules  = $this->loadModel('tree')->getModulePairs($groupID, 'process');
        $this->display();
    }

   /**
    * 批量编辑过程。
    * Batch update processes.
    *
    * @param  int    $groupID
    * @access public
    * @return void
    */
    public function batchEdit($groupID = 0)
    {
        if($this->post->name)
        {
            $this->process->batchUpdate($groupID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "groupID=$groupID")));
        }

        $processIdList = $this->post->processIdList;
        if(empty($processIdList)) return $this->send(array('result' => 'success', 'load' => inlink('browse', "groupID=$groupID")));

        $this->view->title     = $this->lang->process->common . $this->lang->hyphen . $this->lang->process->batchEdit;
        $this->view->groupID   = $groupID;
        $this->view->modules   = $this->loadModel('tree')->getModulePairs($groupID, 'process');
        $this->view->processes = $this->process->getByList($processIdList);
        $this->display();
    }

    /**
     * 编辑过程。
     * Edit a process.
     *
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function edit($processID)
    {
        if($_POST)
        {
            $formData = form::data($this->config->process->form->edit)->add('id', $processID)->get();
            $formData = $this->loadModel('file')->processImgURL($formData, $this->config->process->editor->edit['id'], $this->post->uid);
            $this->process->update($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $process = $this->process->getByID($processID);

        $this->view->title   = $this->lang->process->edit;
        $this->view->process = $process;
        $this->view->modules = $this->loadModel('tree')->getModulePairs($process->workflowGroup, 'process');
        $this->display();
    }

    /**
     * 删除一个过程。
     * Delete a process.
     *
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function delete($processID)
    {
        $activities = $this->process->getActivityList($processID);
        if(!empty($activities)) return $this->send(array('result' => 'fail', 'message' => $this->lang->process->hasActivities));

        $process = $this->process->fetchByID($processID);
        $this->process->delete(TABLE_PROCESS, $processID);
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "groupID={$process->workflowGroup}")));
    }

    /**
     * 过程详情。
     * View a process.
     *
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function view($processID)
    {
        $process = $this->process->getByID($processID);

        $this->view->title   = $this->lang->process->common . $this->lang->hyphen . $process->name;
        $this->view->users   = $this->loadModel('user')->getPairs('noletter|pofirst|nodeleted');
        $this->view->process = $process;
        $this->view->actions = $this->loadModel('action')->getList('process', $processID);
        $this->view->groupID = $process->workflowGroup;
        $this->view->modules = $this->loadModel('tree')->getModulePairs($process->workflowGroup, 'process');
        $this->display();
    }

    /**
     * 维护分类。
     * Manage process module.
     *
     * @param  int    $rootID
     * @access public
     * @return void
     */
    public function manageModule($rootID = 0)
    {
        if($_POST)
        {
            $modules = form::batchData($this->config->process->form->manageModule)->get();
            $this->process->manageModule($rootID, $modules);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "groupID=$rootID"), 'closeModal' => true));
        }

        $this->view->rootID          = $rootID;
        $this->view->modules         = $this->dao->select('id,name')->from(TABLE_MODULE)->where('root')->eq($rootID)->andWhere('type')->eq('process')->andWhere('deleted')->eq('0')->orderBy('`order` asc')->fetchPairs();
        $this->view->moduleProcesses = $this->process->getModuleProcesses($rootID);
        $this->display();
    }

    /**
     * AJAX: Update order.
     *
     * @access public
     * @return void
     */
    public function ajaxUpdateOrder()
    {
        $idList  = json_decode($this->post->process, true);
        $orderBy = $this->post->orderBy;

        if(strpos($orderBy, 'order') === false) return false;

        $idList = array_flip($idList);
        ksort($idList);

        $data = $this->dao->select('id, `order`')->from(TABLE_PROCESS)->where('id')->in($idList)->orderBy($orderBy)->fetchPairs('order', 'id');
        foreach($data as $order => $id)
        {
            $newID = array_shift($idList);
            if($id == $newID) continue;
            $this->dao->update(TABLE_PROCESS)->set('`order`')->eq($order)->where('id')->eq($newID)->exec();
        }
    }
}

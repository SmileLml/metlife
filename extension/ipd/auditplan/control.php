<?php
/**
 * The control file of auditplan module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     auditplan
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class auditplan extends control
{
    public function commonAction($projectID)
    {
        $project = $this->auditplan->fetchByID($projectID, 'project');
        if($project->project)
        {
            $execution = clone $project;
            $project   = $this->auditplan->fetchByID($project->project, 'project');
        }
        $this->view->projectID = $projectID;
        if(!empty($execution))
        {
            $this->executions = $this->loadModel('execution')->getPairs(0, 'all', 'nocode');

            $this->view->project     = $project;
            $this->view->execution   = $execution;
            $this->view->executionID = $execution->id;
            $this->loadModel('execution')->setMenu($execution->id);
        }
        else
        {
            $this->loadModel('project')->setMenu($project->id);
        }
    }

    /**
     * 活动检查列表。
     * Browse auditplans.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $browseType = 'all', $param = 0, $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($projectID);
        $project = $this->auditplan->fetchByID(!empty($this->view->executionID) ? $this->view->project->id : $projectID, 'project');

        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        $browseType = strtolower($browseType);
        $auditplans = $this->auditplan->getList($projectID, $browseType, $param, $orderBy, $pager);

        $actionURL = $this->createLink('auditplan', 'browse', "projectID={$projectID}&browseType=bysearch&param=myQueryID&orderBy=$orderBy");
        $this->auditplan->buildSearchForm($projectID, $param, $actionURL);

        $this->view->title        = $this->lang->auditplan->common . $this->lang->hyphen . $this->lang->auditplan->browse;
        $this->view->browseType   = $browseType;
        $this->view->param        = $param;
        $this->view->orderBy      = $orderBy;
        $this->view->pager        = $pager;
        $this->view->users        = $this->loadModel('user')->getPairs('noletter|noclosed');
        $this->view->executions   = arrayUnion(array(0 => ''), $this->loadModel('execution')->getPairs($project->id, 'sprint,stage', 'noprefix'));
        $this->view->auditplans   = $auditplans;
        $this->view->project      = $project;
        $this->view->moduleTree   = $this->auditplan->getTree($projectID, $browseType);
        $this->view->moduleID     = $browseType != 'bysearch' ? $param : 0;
        $this->display();
    }

    /**
     * 活动检查详情页面。
     * Auditplan view.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function view($auditplanID)
    {
        $auditplan = $this->auditplan->fetchByID($auditplanID);
        $project   = $this->auditplan->fetchByID($auditplan->project, 'project');
        $projectID = (($project->model == 'scrum' || $project->model == 'agileplus') && !empty($project->multiple)) ? $auditplan->execution : $auditplan->project;
        $this->commonAction($projectID);

        $auditplan->name = $this->dao->select('name')->from($auditplan->objectType == 'activity' ? TABLE_ACTIVITY : TABLE_DELIVERABLE)->where('id')->eq($auditplan->objectID)->fetch('name');

        $this->view->title       = $this->lang->auditplan->view;
        $this->view->users       = $this->loadModel('user')->getPairs('noletter');
        $this->view->actions     = $this->loadModel('action')->getList('auditplan', $auditplanID);
        $this->view->processList = $this->loadModel('process')->getPairs($project->workflowGroup);
        $this->view->executions  = $this->loadModel('execution')->getPairs($project->id, 'sprint,stage', 'all');
        $this->view->results     = $this->auditplan->getResults($auditplanID, 'normal');
        $this->view->ncs         = $this->auditplan->getNcList($auditplanID);
        $this->view->auditplan   = $auditplan;
        $this->display();
    }

    /**
     * 创建活动检查。
     * Create an auditplan.
     *
     * @param  int    $projectID
     * @param  int    $processID
     * @param  int    $isCycle
     * @param  string $cycleType
     * @access public
     * @return void
     */
    public function create($projectID = 0, $processID = 0, $isCycle = 0, $cycleType = 'day')
    {
        $this->commonAction($projectID);

        $project = $this->auditplan->fetchByID(!empty($this->view->executionID) ? $this->view->project->id : $projectID, 'project');
        if($_POST)
        {
            /* 周期性活动检查和正常活动检查的表单内容不一致。 */
            if(!empty($_POST['isCycle']))
            {
                $this->config->auditplan->form->create['cycleType']   = array('required' => false, 'type' => 'string', 'default' => 'day');
                $this->config->auditplan->form->create['cycleConfig'] = array('required' => true,  'type' => 'array',  'default' => array());
                $this->config->auditplan->form->create['cyclePlan']   = array('required' => true,  'type' => 'int',    'default' => 0);
                $this->config->auditplan->form->create['deadline']    = array('required' => false, 'type' => 'date',   'default' => NULL);
                $this->config->auditplan->form->create['assignedTo']  = array('required' => true,  'type' => 'string', 'default' => '');
            }
            else
            {

                $this->config->auditplan->form->create['checkDateList']  = array('required' => true,  'type' => 'array', 'default' => array());
                $this->config->auditplan->form->create['assignedToList'] = array('required' => false, 'type' => 'array', 'default' => array());
            }

            $formData = form::data($this->config->auditplan->form->create)->add('project', $project->id)->get();

            /* 周期性活动检查的过期时间不能小于周期设置的开始时间。 */
            if(!empty($formData->deadline) && !empty($formData->cycleConfig['fromDate']) && $formData->deadline < $formData->cycleConfig['fromDate']) dao::$errors['deadline'] = sprintf($this->lang->auditplan->checkDeadline, $formData->cycleConfig['fromDate']);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if(!empty($formData->cycleConfig)) $formData->cycleConfig = json_encode($formData->cycleConfig);
            $this->auditplan->create($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if(!empty($_POST['isCycle']))
            {
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "projectID=$projectID&browseType=iscycle"), 'closeModal' => true));
            }
            else
            {
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
            }
        }

        $this->view->title        = $this->lang->auditplan->create;
        $this->view->executions   = $this->loadModel('execution')->getPairs($project->id, 'sprint,stage', 'all');
        $this->view->processList  = $this->loadModel('process')->getPairs($project->workflowGroup);
        $this->view->activityList = $processID ? $this->auditplan->getActivityPairs($projectID, $processID) : array();
        $this->view->users        = $this->loadModel('project')->getTeamMemberPairs($projectID);
        $this->view->isUpgrade    = $this->dao->select('id')->from(TABLE_AUDITPLAN)->where('objectType')->eq('zoutput')->andWhere('project')->eq($project->id)->fetch('id');
        $this->view->isCycle      = $isCycle;
        $this->view->cycleType    = $cycleType ? $cycleType : 'day';
        $this->display();
    }

    /**
     * 编辑检查计划。
     * Edit an auditplan.
     *
     * @param  int    $auditplanID
     * @param  int    $processID
     * @param  string $cycleType
     * @access public
     * @return void
     */
    public function edit($auditplanID = 0, $processID = 0, $cycleType = '')
    {
        $auditplan = $this->auditplan->fetchByID($auditplanID);
        $project   = $this->auditplan->fetchByID($auditplan->project, 'project');
        $projectID = (($project->model == 'scrum' || $project->model == 'agileplus') && !empty($project->multiple)) ? $auditplan->execution : $auditplan->project;
        $processID = $processID ? $processID : $auditplan->process;

        if($_POST)
        {
            if(!empty($_POST['isCycle']))
            {
                $this->config->auditplan->form->edit['cycleType']   = array('required' => false, 'type' => 'string', 'default' => 'day');
                $this->config->auditplan->form->edit['cycleConfig'] = array('required' => true,  'type' => 'array',  'default' => array());
                $this->config->auditplan->form->edit['cyclePlan']   = array('required' => true,  'type' => 'int',    'default' => 0);
                $this->config->auditplan->form->edit['deadline']    = array('required' => false, 'type' => 'date',   'default' => NULL);
                $this->config->auditplan->form->edit['assignedTo']  = array('required' => true,  'type' => 'string', 'default' => '');
            }
            else
            {

                $this->config->auditplan->form->edit['checkDate'] = array('required' => true, 'type' => 'date', 'default' => NULL);
            }

            $formData = form::data($this->config->auditplan->form->edit)->add('id', $auditplanID)->get();
            if(!empty($formData->deadline) && !empty($formData->cycleConfig['fromDate']) && $formData->deadline < $formData->cycleConfig['fromDate']) dao::$errors['deadline'] = sprintf($this->lang->auditplan->checkDeadline, $formData->cycleConfig['fromDate']);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if(!empty($formData->cycleConfig)) $formData->cycleConfig = json_encode($formData->cycleConfig);
            $this->auditplan->update($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title        = $this->lang->auditplan->edit;
        $this->view->auditplan    = $auditplan;
        $this->view->auditplanID  = $auditplanID;
        $this->view->executions   = $this->loadModel('execution')->getPairs($auditplan->project, 'sprint,stage', 'all');
        $this->view->processList  = $this->loadModel('process')->getPairs($project->workflowGroup);
        $this->view->activityList = $processID ? $this->auditplan->getActivityPairs($projectID, $processID) : array();
        $this->view->users        = $this->loadModel('project')->getTeamMemberPairs($auditplan->project);
        $this->view->processID    = $processID;
        $this->view->cycleType    = $cycleType ? $cycleType : $auditplan->cycleType;
        $this->display();
    }

    /**
     * 批量创建活动检查计划。
     * Batch create auditplans.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function batchCreate($projectID)
    {
        $this->commonAction($projectID);
        $project = $this->auditplan->fetchByID(!empty($this->view->executionID) ? $this->view->project->id : $projectID, 'project');

        if(!empty($_POST))
        {
            $formData = form::batchData($this->config->auditplan->form->batchCreate)->get();
            foreach($formData as $auditplan)
            {
                $auditplan->project = $project->id;
                $this->auditplan->create($auditplan);
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->createLink('auditplan', 'browse', "projectID={$projectID}")));
        }

        $auditplans = array();
        $activityList = $this->loadModel('pssp')->getActivityPairsGroupByProcess($projectID, 'yes');
        foreach($activityList as $processID => $activityGroup)
        {
            foreach($activityGroup as $activity) $auditplans[] = array('process' => $processID, 'activity' => $activity['value']);
        }

        $this->view->title        = $this->lang->auditplan->batchCreate;
        $this->view->executions   = $this->loadModel('execution')->getPairs($project->id, 'sprint,stage', 'all');
        $this->view->processList  = $this->loadModel('process')->getPairs($project->workflowGroup);
        $this->view->activityList = $activityList;
        $this->view->users        = $this->loadModel('project')->getTeamMemberPairs($projectID);
        $this->view->isUpgrade    = $this->dao->select('id')->from(TABLE_AUDITPLAN)->where('objectType')->eq('zoutput')->andWhere('project')->eq($project->id)->fetch('id');
        $this->view->auditplans   = $auditplans;
        $this->display();
    }

    /**
     * 删除活动检查机会。
     * Delete an auditplan.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function delete($auditplanID = 0)
    {
        $this->auditplan->delete(TABLE_AUDITPLAN, $auditplanID);
        return $this->send(array('result' => 'success', 'load' => true));
    }

    /**
     * 批量编辑活动检查计划。
     * Batch edit.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function batchEdit($projectID = 0)
    {
        $this->commonAction($projectID);
        $project = $this->auditplan->fetchByID(!empty($this->view->executionID) ? $this->view->project->id : $projectID, 'project');

        if($this->post->process)
        {
            if(!isset($_POST['checkDate']))
            {
                unset($this->config->auditplan->form->batchEdit['checkDate']);
                $this->config->auditplan->form->batchEdit['assignedTo']['required'] = true;
            }
            $formData = form::batchData($this->config->auditplan->form->batchEdit)->get();
            foreach($formData as $auditplan) $this->auditplan->update($auditplan);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->createLink('auditplan', 'browse', "projectID={$projectID}")));
        }

        if(empty($_POST['auditplanIdList'])) $this->locate(inlink('browse', "projectID={$projectID}"));

        $auditIdList = $this->post->auditplanIdList;
        $auditplans  = $this->dao->select('*')->from(TABLE_AUDITPLAN)->where('id')->in($auditIdList)->fetchAll('id');

        $this->view->title        = $this->lang->auditplan->batchEdit;
        $this->view->executions   = $this->loadModel('execution')->getPairs($project->id, 'sprint,stage', 'all');
        $this->view->processList  = $this->loadModel('process')->getPairs($project->workflowGroup);
        $this->view->activityList = $this->loadModel('pssp')->getActivityPairsGroupByProcess($projectID, 'yes');
        $this->view->users        = $this->loadModel('project')->getTeamMemberPairs($projectID);
        $this->view->auditplans   = $auditplans;
        $this->display();
    }

    /**
     * 批量验证活动检查计划。
     * Batch check auditplans.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function batchCheck($projectID)
    {
        $this->commonAction($projectID);
        $project = $this->auditplan->fetchByID(!empty($this->view->executionID) ? $this->view->project->id : $projectID, 'project');

        $this->loadModel('nc');
        if(!empty($_POST['result']))
        {
            $formData            = form::batchData($this->config->auditplan->form->check)->get();
            $auditplanExecutions = $this->auditplan->getExecutionByList($this->post->auditplan ? $this->post->auditplan : array());
            foreach($formData as $index => $checkInfo)
            {
                $checkInfo->project   = $project->id;
                $checkInfo->execution = zget($auditplanExecutions, $checkInfo->auditplan, 0);
                if($checkInfo->result == 'fail' && $checkInfo->status == 'normal')
                {
                    if(empty($checkInfo->comment))  dao::$errors["comment[{$index}]"][]  = sprintf($this->lang->error->notempty, $this->lang->auditplan->comment);
                    if(empty($checkInfo->severity)) dao::$errors["severity[{$index}]"][] = sprintf($this->lang->error->notempty, $this->lang->auditplan->severity);
                }
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->auditplan->batchCheck($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        if(empty($_POST['auditplanIdList'])) $this->locate(inlink('browse', "projectID=$projectID"));

        $auditIdList = $this->post->auditplanIdList;

        $this->view->title        = $this->lang->auditplan->batchCheck;
        $this->view->checkList    = $this->auditplan->getCheckListByList($projectID, $auditIdList);
        $this->view->activityList = $this->auditplan->getActivityPairs($projectID);
        $this->view->isChecked    = $this->dao->select('id')->from(TABLE_AUDITPLAN)->where('status')->eq('checked')->andWhere('id')->in($auditIdList)->fetch('id');
        $this->display();
    }

    /**
     * 验证活动检查计划。
     * Check auditplan.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function check($auditplanID)
    {
        $this->loadModel('nc');
        $auditplan = $this->auditplan->fetchByID($auditplanID);
        if($_POST)
        {
            $formData = form::batchData($this->config->auditplan->form->check)->get();
            foreach($formData as $index => $checkInfo)
            {
                $checkInfo->auditplan = $auditplanID;
                $checkInfo->project   = $auditplan->project;
                $checkInfo->execution = $auditplan->execution;
                if($checkInfo->result == 'fail' && $checkInfo->status == 'normal')
                {
                    if(empty($checkInfo->comment))  dao::$errors["comment[{$index}]"][]  = sprintf($this->lang->error->notempty, $this->lang->auditplan->comment);
                    if(empty($checkInfo->severity)) dao::$errors["severity[{$index}]"][] = sprintf($this->lang->error->notempty, $this->lang->auditplan->severity);
                }
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->auditplan->batchCheck($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title     = $this->lang->auditplan->check;
        $this->view->auditplan = $auditplan;
        $this->view->checkList = $this->auditplan->getCheckList($auditplan->project, $auditplan->id, $auditplan->objectType, $auditplan->objectID);
        $this->display();
    }

    /**
     * 指派活动检查计划。
     * Update assign of auditplan.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function assignTo($auditplanID)
    {
        $auditplan = $this->auditplan->fetchByID($auditplanID);

        if($_POST)
        {
            if($auditplan->cycleType != 'noCycle')
            {
                unset($this->config->auditplan->form->assignTo['checkDate']);
                $this->config->auditplan->form->assignTo['assignedTo']['required'] = true;
            }
            $formData = form::data($this->config->auditplan->form->assignTo)->add('id', $auditplanID)->get();
            $this->auditplan->assign($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title     = $this->lang->auditplan->assignTo;
        $this->view->auditplan = $auditplan;
        $this->view->users     = $this->loadModel('project')->getTeamMemberPairs($auditplan->project);
        $this->display();
    }

    /**
     * 活动检查计划的检查结果中的不符合项。
     * Auditplan checked non-conformity.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function nc($auditplanID)
    {
        $this->view->title = $this->lang->auditplan->nc;
        $this->view->users = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->ncs   = $this->auditplan->getNcList($auditplanID);
        $this->display();
    }

    /**
     * 活动检查计划的检查结果。
     * Auditplan checked Result.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function result($auditplanID)
    {
        $this->view->title   = $this->lang->auditplan->result;
        $this->view->users   = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->results = $this->auditplan->getResults($auditplanID, 'normal');
        $this->display();
    }

    /**
     * 根据周期性检查计划生成活动检查。
     * Ajax create cycle auditplan.
     *
     * @access public
     * @return void
     */
    public function ajaxCreateCycleAuditplan()
    {
        $today     = helper::today();
        $now       = helper::now();
        $cycleList = $this->dao->select('t1.*')->from(TABLE_AUDITPLAN)->alias('t1')
            ->leftJoin(TABLE_PROJECT)->alias('t2')->on('t1.project=t2.id')
            ->where('t1.cycleType')->ne('noCycle')
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t2.deleted')->eq('0')
            ->andWhere('t2.status')->ne('closed')
            ->andWhere('t1.deadline', true)->ge($today)
            ->orWhere('t1.deadline')->isNULL()
            ->markRight(1)
            ->fetchAll('id');

        $cyclePlanGroup = $this->dao->select('id,templateID,checkDate')->from(TABLE_AUDITPLAN)->where('templateID')->ne(0)->orderBy('id_asc')->fetchGroup('templateID', 'checkDate');
        foreach($cycleList as $cycle)
        {
            $auditplan = new stdclass();
            $auditplan->templateID   = $cycle->id;
            $auditplan->objectID     = $cycle->objectID;
            $auditplan->objectType   = $cycle->objectType;
            $auditplan->execution    = $cycle->execution;
            $auditplan->project      = $cycle->project;
            $auditplan->process      = $cycle->process;
            $auditplan->assignedTo   = $cycle->assignedTo;
            $auditplan->assignedBy   = $cycle->createdBy;
            $auditplan->assignedDate = helper::now();
            $auditplan->status       = $cycle->status;
            $auditplan->createdBy    = $cycle->createdBy;
            $auditplan->createdDate  = helper::now();

            $cycleConfig = json_decode($cycle->cycleConfig);
            $cyclePlans  = !empty($cyclePlanGroup[$cycle->id]) ? $cyclePlanGroup[$cycle->id] : array();

            $startDate = zget($cycleConfig, 'fromDate', $today); // 生成计划开始日期。
            $interval  = zget($cycleConfig, 'interval', 1);      // 生成间隔天数。
            $monthDay  = zget($cycleConfig, 'month', array(1));  // 每月几生成检查计划。
            $weekDay   = zget($cycleConfig, 'week', array(1));   // 每周几生成检查计划。
            $planDay   = zget($cycle, 'cyclePlan', 0);           // 生成计划提前天数。

            if($interval < 1) $interval = 1; // 小于1天的生成间隔天数无效，按1天来执行。
            if($planDay < 0)  $planDay  = 0; // 小于0天的提前天数无效，按0天来执行。

            $endDate = date('Y-m-d', strtotime("{$today} +{$planDay} days")); // 生成计划循环范围。

            /* 按照开始日期和提前天数循环生成检查清单。 */
            foreach(range(strtotime($startDate), strtotime($endDate), 86400) as $day)
            {
                $currentDay = date('Y-m-d', $day);

                if($currentDay < $today)                                                                                             continue; // 不生成当天时间之前的检查计划。
                if(!empty($cycle->deadline) && $currentDay >= $cycle->deadline)                                                      continue; // 不生成过期日期之后的检查计划。
                if(!empty($cyclePlans) && in_array($currentDay, array_keys($cyclePlans)))                                            continue; // 不生成之前已生成过的检查计划。
                if($cycle->cycleType == 'day'   && ((strtotime($currentDay) - strtotime($startDate)) / 3600 / 24) % $interval !== 0) continue; // 不生成不在间隔周期的检查计划。
                if($cycle->cycleType == 'week'  && !in_array(date('w', $day), $weekDay))                                             continue; // 不生成设置的每周几范围外的检查计划。
                if($cycle->cycleType == 'month' && !in_array(date('d', $day), $monthDay))                                            continue; // 不生成设置的每月几范围外的检查计划。

                $auditplan->checkDate = $currentDay;
                $this->auditplan->create($auditplan);
            }
        }

        return $this->send(array('result' => 'success', 'message' => 'ok'));
    }
}

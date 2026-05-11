<?php
/**
 * The model file of auditplan module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     auditplan
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class auditplanModel extends model
{
    /**
     * 创建活动检查。
     * Create a auditplan.
     *
     * @param  object $projectID
     * @access public
     * @return bool
     */
    public function create($formData)
    {
        if(!empty($formData->checkDateList))
        {
            foreach($formData->checkDateList as $index => $checkDate)
            {
                $formData->checkDate  = $checkDate;
                $formData->assignedTo = !empty($formData->assignedToList[$index]) ? $formData->assignedToList[$index] : '';
                $this->dao->insert(TABLE_AUDITPLAN)->data($formData, 'checkDateList,assignedToList')->autoCheck()->exec();

                $auditplanID = $this->dao->lastInsertID();
                $this->loadModel('action')->create('auditplan', $auditplanID, 'created');
            }
        }
        else
        {
            $this->dao->insert(TABLE_AUDITPLAN)->data($formData)->autoCheck()->exec();
            $auditplanID = $this->dao->lastInsertID();
            $this->loadModel('action')->create('auditplan', $auditplanID, 'created', '', '', !empty($formData->createdBy) ? $formData->createdBy : '');
        }

        return !dao::isError();
    }

    /**
     * 更新活动检查单。
     * Update a auditplan.
     *
     * @param  object $formData
     * @access public
     * @return array
     */
    public function update($formData)
    {
        $oldAuditplan = $this->fetchByID($formData->id);
        if(!empty($formData->assignedTo) && $formData->assignedTo != $oldAuditplan->assignedTo)
        {
            $formData->assignedBy   = $this->app->user->account;
            $formData->assignedDate = helper::now();
        }

        $this->dao->update(TABLE_AUDITPLAN)->data($formData, 'uid,comment')->where('id')->eq($formData->id)->autoCheck()->exec();

        if(!empty($formData->uid)) $this->loadModel('file')->updateObjectID($formData->uid, $formData->id, 'auditplan');

        $changes = common::createChanges($oldAuditplan, $formData);
        if($changes || !empty($formData->comment))
        {
            $actionID = $this->loadModel('action')->create('auditplan', $formData->id, 'Edited', !empty($formData->comment) ? $formData->comment : '');
            $this->action->logHistory($actionID, $changes);
        }

        return !dao::isError();
    }

    /**
     * 验证活动检查计划。
     * Check auditplan.
     *
     * @param  array  $formData
     * @access public
     * @return bool
     */
    public function batchCheck($formData)
    {
        $auditplanIdList = array();
        foreach($formData as $checkInfo)
        {
            if(!empty($checkInfo->resultID))
            {
                $this->dao->update(TABLE_AUDITRESULT)->data($checkInfo, 'project,resultID,execution')->where('id')->eq($checkInfo->resultID)->exec();
            }
            else
            {
                $this->dao->insert(TABLE_AUDITRESULT)->data($checkInfo, 'project,resultID,execution')->exec();
            }

            if($checkInfo->result == 'fail' && $checkInfo->status == 'normal')
            {
                /* 创建不符合项。 */
                $inserNc = new stdClass();
                $inserNc->project     = $checkInfo->project;
                $inserNc->execution   = $checkInfo->execution;
                $inserNc->auditplan   = $checkInfo->auditplan;
                $inserNc->listID      = $checkInfo->listID;
                $inserNc->status      = 'active';
                $inserNc->severity    = $checkInfo->severity;
                $inserNc->title       = $checkInfo->comment;
                $inserNc->createdBy   = $this->app->user->account;
                $inserNc->createdDate = helper::now();
                $this->createNc($inserNc);
            }

            if(empty($auditplanIdList[$checkInfo->auditplan]))
            {
                $auditplan = new stdclass();
                $auditplan->status = $checkInfo->status == 'draft' ? 'checking' : 'checked';
                if($auditplan->status == 'checked')
                {
                    $auditplan->realCheckDate = helper::today();
                    $auditplan->checkedBy     = $this->app->user->account;
                }
                $this->dao->update(TABLE_AUDITPLAN)->data($auditplan)->where('id')->eq($checkInfo->auditplan)->exec();
                $this->loadModel('action')->create('auditplan', $checkInfo->auditplan, 'Checked');
                $auditplanIdList[$checkInfo->auditplan] = $checkInfo->auditplan;
            }
        }

        return !dao::isError();
    }

    /**
     * 指派活动检查计划。
     * Assign an auditplan.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function assign($formData)
    {
        $oldAuditplan = $this->fetchByID($formData->id);
        if(!empty($formData->assignedTo) && $formData->assignedTo != $oldAuditplan->assignedTo)
        {
            $formData->assignedBy   = $this->app->user->account;
            $formData->assignedDate = helper::now();
        }

        $this->dao->update(TABLE_AUDITPLAN)->data($formData, 'uid,comment')->where('id')->eq($formData->id)->autoCheck()->exec();

        $changes = common::createChanges($oldAuditplan, $formData);
        if($changes || !empty($formData->comment))
        {
            $actionID = $this->loadModel('action')->create('auditplan', $formData->id, 'Assigned', !empty($formData->comment) ? $formData->comment : '', $formData->assignedTo);
            $this->action->logHistory($actionID, $changes);
        }

        return !dao::isError();
    }

    /**
     * 获取活动检查计划。
     * Get auditplan list.
     *
     * @param  int    $projectID
     * @param  string $from project|execution
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $pager
     * @param  int    $processID
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $browseType = 'all', $param = 0, $orderBy = 'id_desc', $pager = null)
    {
        $queryName = 'auditplanQuery';
        $formName  = 'auditplanForm';
        if($browseType == 'bysearch' && $param)
        {
            $query = $this->loadModel('search')->getQuery($param);
            if($query)
            {
                $this->session->set($queryName, $query->sql);
                $this->session->set($formName,  $query->form);
            }
        }

        if($this->session->{$queryName} === false) $this->session->set($queryName, ' 1 = 1');
        $auditplanQuery = $this->session->{$queryName};
        $auditplanQuery = str_replace(array('`id`', '`status`'), array('t1.`id`', 't1.`status`'), $auditplanQuery);

        $hasDeliverable = true;
        if($projectID)
        {
            $project = $this->loadModel('project')->fetchByID($projectID);
            if($project->type != 'project')
            {
                $project = $this->project->fetchByID((int)$project->project);
            }

            $hasDeliverable = $this->loadModel('workflowGroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        }

        $browseType  = strtolower($browseType);
        $existStatus = array('wait', 'checked', 'checking');
        $auditplans  = $this->dao->select('t1.*')->from(TABLE_AUDITPLAN)->alias('t1')
            ->leftJoin(TABLE_PROJECT)->alias('t2')->on('t1.project=t2.id')
            ->where('t1.deleted')->eq(0)
            ->beginIF($browseType == 'bysearch')->andWhere($auditplanQuery)->fi()
            ->andWhere('t2.deleted')->eq(0)
            ->andWhere('t1.result')->ne('no')
            ->beginIF($this->app->tab == 'project' && $projectID)->andWhere('t1.project')->eq($projectID)->fi()
            ->beginIF($this->app->tab == 'execution' && $projectID)->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF($browseType != 'bysearch' && $param)->andWhere('t1.process')->eq($param)->fi()
            ->beginIF(in_array($browseType, $existStatus))->andWhere('t1.status')->eq($browseType)->fi()
            ->beginIF($browseType == 'execution')->andWhere('t1.execution')->eq($param)->fi()
            ->beginIF($browseType == 'assignto')->andWhere('t1.assignedTo')->eq($this->app->user->account)->fi()
            ->beginIF($browseType == 'delay')->andWhere('t1.status')->eq('wait')->andWhere('checkDate')->lt(helper::today())->fi()
            ->beginIF($browseType == 'mychecking')->andWhere('t1.status')->in('wait,checking')->andWhere('assignedTo')->eq($this->app->user->account)->fi()
            ->beginIF($browseType == 'today')->andWhere('t1.checkDate')->eq(helper::today())->fi()
            ->beginIF($browseType == 'yesterday')->andWhere('t1.checkDate')->eq(date("Y-m-d",strtotime("-1 day")))->fi()
            ->beginIF($browseType == 'lastmonth')->andWhere('t1.checkDate')->between(date('Y-m-01',strtotime('-1 month')), date("Y-m-d", strtotime(-date('d').'day')))->fi()
            ->beginIF($browseType == 'month')->andWhere('t1.checkDate')->between(date('Y-m-01'), date('Y-m-d'))->fi()
            ->beginIF($browseType == 'nextmonth')->andWhere('t1.checkDate')->between(date('Y-m-01',strtotime('next month')), date('Y-m-d',strtotime(date('Y-m-1',strtotime('next month')).'+1 month -1 day')))->fi()
            ->beginIF($browseType != 'iscycle')->andWhere('t1.cycleType')->eq('noCycle')->fi()
            ->beginIF($browseType == 'iscycle')->andWhere('t1.cycleType')->ne('noCycle')->fi()
            ->beginIF(!$hasDeliverable)->andWhere('t1.objectType')->ne('zoutput')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');

        $activityIdList = [];
        $outputIdList   = [];
        $processIdList  = [];
        foreach($auditplans as $auditplan)
        {
            if($auditplan->objectType == 'activity')
            {
                $activityIdList[] = $auditplan->objectID;
            }
            elseif($auditplan->objectType == 'zoutput')
            {
                $outputIdList[] = $auditplan->objectID;
            }

            $processIdList[] = $auditplan->process;
        }

        $ncGroup       = $this->dao->select('auditplan')->from(TABLE_NC)->where('auditplan')->in(array_keys($auditplans))->andWhere('deleted')->eq(0)->fetchGroup('auditplan');
        $passGroup     = $this->dao->select('auditplan')->from(TABLE_AUDITRESULT)->where('auditplan')->in(array_keys($auditplans))->andWhere('deleted')->eq(0)->andWhere('status')->eq('normal')->andWhere('result')->eq('pass')->fetchGroup('auditplan');
        $processPairs  = $this->dao->select('id,name')->from(TABLE_PROCESS)->where('id')->in($processIdList)->fetchPairs();
        $activityPairs = $this->dao->select('id,name')->from(TABLE_ACTIVITY)->where('id')->in($activityIdList)->fetchPairs();
        $outputPairs   = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('id')->in($outputIdList)->fetchPairs();
        foreach($auditplans as $auditplan)
        {
            $auditplan->nc    = !empty($ncGroup[$auditplan->id]) ? count($ncGroup[$auditplan->id]) : '';
            $auditplan->pass  = !empty($passGroup[$auditplan->id]) ? count($passGroup[$auditplan->id]) : '';
            $auditplan->delay = !empty($auditplan->checkDate) && $auditplan->checkDate < helper::today();

            if($auditplan->objectType == 'zoutput')
            {
                $auditplan->objectID = zget($outputPairs, $auditplan->objectID, '');
            }
            elseif($auditplan->objectType == 'activity')
            {
                $auditplan->objectID = zget($activityPairs, $auditplan->objectID, '');
            }

            $auditplan->process  = zget($processPairs, $auditplan->process, '');
        }

        return $auditplans;
    }

    /**
     * 获取检查计划选项列表。
     * Get auditplan pairs.
     *
     * @param  int    $projectID
     * @param  int    $executionID
     * @param  string $status
     * @access public
     * @return array
     */
    public function getPairs($projectID = 0, $executionID = 0, $status = 'wait')
    {
        $auditplans = $this->dao->select('id')->from(TABLE_AUDITPLAN)
            ->where('deleted')->eq(0)
            ->beginIf($projectID)->andWhere('project')->eq($projectID)->fi()
            ->beginIf($executionID)->andWhere('execution')->eq($executionID)->fi()
            ->beginIf($status == 'wait')->andWhere('status')->eq('wait')->fi()
            ->andWhere('cycleType')->eq('noCycle')
            ->andWhere('objectType')->ne('zoutput')
            ->fetchPairs();

        $pairs = array();
        foreach($auditplans as $id)
        {
            if(empty($pairs[$id])) $pairs[$id] = $this->lang->auditplan->common .' - ' . $id;
        }
        return $pairs;
    }

    /**
     * 获取允许创建活动检查的活动列表。
     * Get activity pairs.
     *
     * @param  int    $projectID
     * @param  int    $processID
     * @access public
     * @return array
     */
    public function getActivityPairs($projectID, $processID = 0)
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        /* 当前项目下已裁剪的活动。 */
        $trimmedActivity = $this->dao->select('t2.id,t2.name')->from(TABLE_PROGRAMACTIVITY)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.activity=t2.id')
            ->where('t1.deleted')->eq('0')
            ->beginIF($projectID)->andWhere('t1.project')->eq(!empty($project->id) ? $project->id : $projectID)->fi()
            ->beginIF($projectID && !empty($execution))->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF($projectID && empty($execution))->andWhere('t1.execution')->eq(0)->fi()
            ->beginIF($processID)->andWhere('t1.process')->eq($processID)->fi()
            ->andWhere('t1.result')->eq('yes')
            ->fetchPairs();

        /* 当前项目流程下待裁剪的活动。 */
        $waitActivity = $this->dao->select('t1.id,t1.name')->from(TABLE_ACTIVITY)->alias('t1')
            ->leftJoin(TABLE_PROGRAMACTIVITY)->alias('t2')->on('t1.id=t2.activity')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
            ->beginIF($processID)->andWhere('t1.process')->eq($processID)->fi()
            ->andWhere('t2.id')->isNull()
            ->fetchPairs();

        return arrayUnion($trimmedActivity, $waitActivity);
    }

    /**
     * 获取检查结果列表。
     * Get result list.
     *
     * @param  int    $auditplanID
     * @param  string $status
     * @access public
     * @return array
     */
    public function getResults($auditplanID, $status = '')
    {
        return $this->dao->select('t1.*,t1.comment,t2.title AS content')->from(TABLE_AUDITRESULT)->alias('t1')
            ->leftJoin(TABLE_AUDITCL)->alias('t2')->on('t1.listID=t2.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.auditplan')->in($auditplanID)
            ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            ->beginIF($status == 'draft')->andWhere('t1.checkedBy')->eq($this->app->user->account)->fi()
            ->fetchAll();
    }

    /**
     * 获取不符合项列表。
     * Get nc list.
     *
     * @param  int    $auditplanID
     * @access public
     * @return array
     */
    public function getNcList($auditplanID)
    {
        return $this->dao->select('t1.*,t2.title AS content')->from(TABLE_NC)->alias('t1')
            ->leftJoin(TABLE_AUDITCL)->alias('t2')->on('t1.listID=t2.id')
            ->where('t1.auditplan')->eq($auditplanID)
            ->andWhere('t1.deleted')->eq(0)
            ->fetchAll('id');
    }

    /**
     * 获取检查清单列表。
     * Get check list.
     *
     * @param  int    $projectID
     * @param  int    $auditplanID
     * @param  string $objectType
     * @param  int    $objectID
     * @access public
     * @return array
     */
    public function getCheckList($projectID, $auditplanID, $objectType, $objectID)
    {
        $project = $this->fetchByID($projectID, 'project');
        $checkList = $this->dao->select('*')->from(TABLE_AUDITCL)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($project->workflowGroup)
            ->andWhere('objectType')->eq($objectType)
            ->andWhere('objectID')->eq($objectID)
            ->fetchAll();

        $checkResult = $this->dao->select('id,listID,result,comment,severity')->from(TABLE_AUDITRESULT)->where('deleted')->eq('0')->andWhere('auditplan')->eq($auditplanID)->fetchAll('listID');
        foreach($checkList as $checkInfo)
        {
            $checkInfo->listID = $checkInfo->id;
            $checkInfo->result = 'pass';

            if(empty($checkResult[$checkInfo->id])) continue;
            $result = $checkResult[$checkInfo->id];
            $checkInfo->resultID = $result->id;
            $checkInfo->result   = $result->result;
            $checkInfo->comment  = $result->comment;
            $checkInfo->severity = $result->severity;
        }

        return $checkList;
    }

    /**
     * 获取多个检查计划的检查清单列表。
     * Get check list by auditplan id list
     *
     * @param  int    $projectID
     * @param  array  $auditIdList
     * @access public
     * @return array
     */
    public function getCheckListByList($projectID, $auditIdList)
    {
        $project = $this->fetchByID($projectID, 'project');
        if($project->type != 'project')
        {
            $project = $this->loadModel('project')->fetchByID((int)$project->project);
        }

        $checkList = $this->dao->select("t1.*,t2.id AS auditplan,t2.checkDate")->from(TABLE_AUDITCL)->alias('t1')
            ->leftJoin(TABLE_AUDITPLAN)->alias('t2')->on('t1.objectID=t2.objectID and t1.objectType=t2.objectType')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t2.id')->in($auditIdList)
            ->andWhere('t2.status')->ne('checked')
            ->andWhere('t2.cycleType')->eq('noCycle')
            ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
            ->fetchAll();

        $index = 1;
        $checkResult = $this->dao->select('id,listID,result,comment,severity')->from(TABLE_AUDITRESULT)->where('deleted')->eq('0')->andWhere('auditplan')->in($auditIdList)->fetchAll('listID');
        foreach($checkList as $checkInfo)
        {
            $checkInfo->id     = $index;
            $checkInfo->listID = $checkInfo->id;
            $checkInfo->result = 'pass';

            $index ++;
            if(empty($checkResult[$checkInfo->id])) continue;
            $result = $checkResult[$checkInfo->id];
            $checkInfo->resultID = $result->id;
            $checkInfo->result   = $result->result;
            $checkInfo->comment  = $result->comment;
            $checkInfo->severity = $result->severity;
        }

        return $checkList;
    }

    /**
     * 创建不符合项。
     * Create NC.
     *
     * @param  object    $data
     * @access public
     * @return int
     */
    public function createNc($data)
    {
        $this->app->loadConfig('nc');
        $this->dao->insert(TABLE_NC)->data($data)->batchCheck($this->config->nc->create->requiredFields, 'notempty')->exec();

        if(dao::isError()) return false;

        $ncID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('nc', $ncID, 'Opened');

        return $ncID;
    }

    /**
     * 检查操作按钮是否可点击。
     * Adjust the action is clickable.
     *
     * @param  object  $auditplan
     * @param  string  $action
     *
     * @access public
     * @return bool
     */
    public static function isClickable($auditplan, $action)
    {
        $action = strtolower($action);

        if($auditplan->deleted == '1') return false;

        if($action == 'check')  return $auditplan->cycleType == 'noCycle' && ($auditplan->status == 'wait' || $auditplan->status == 'checking');
        if($action == 'result') return $auditplan->cycleType == 'noCycle' && $auditplan->status == 'checked';
        return true;
    }

    /**
     * 获取活动检查左侧的过程树。
     * Get process tree.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @access public
     * @return void
     */
    public function getTree($projectID, $browseType = '')
    {
        if($browseType == 'bysearch') $browseType = 'all';

        $processList = $this->loadModel('pssp')->getProcessPairs($projectID, 'yes');
        if(empty($processList)) return array();

        $items = array();
        foreach($processList as $id => $name)
        {
            if(empty($id)) continue;

            $item         = new stdclass();
            $item->id     = $id;
            $item->parent = 0;
            $item->name   = $name;
            $item->url    = helper::createLink('auditplan', 'browse', "projectID={$projectID}&browseType={$browseType}&param={$id}");
            $items[$id]   = $item;
        }
        return $items;
    }

    /**
     * 构建搜索表单。
     * Build search form.
     *
     * @param  int    $projectID
     * @param  int    $queryID
     * @param  string $actionURL
     * @access public
     * @return bool
     */
    public function buildSearchForm($projectID, $queryID, $actionURL)
    {
        $this->loadModel('pssp');

        unset($this->lang->auditplan->statusList['all'], $this->lang->auditplan->statusList['assignTo'], $this->lang->auditplan->statusList['delay'], $this->lang->auditplan->statusList['today']);
        $this->config->auditplan->search['queryID']   = $queryID;
        $this->config->auditplan->search['actionURL'] = $actionURL;
        $this->config->auditplan->search['params']['status']['values']   = $this->lang->auditplan->statusList;
        $this->config->auditplan->search['params']['process']['values']  = $this->pssp->getProcessPairs($projectID, 'yes');
        $this->config->auditplan->search['params']['objectID']['values'] = $this->pssp->getActivityPairs($projectID, 0, 'yes');

        $project = $this->loadModel('project')->fetchByID($projectID);
        if(empty($project->multiple)) unset($this->config->auditplan->search['fields']['execution'], $this->config->auditplan->search['params']['execution']);
        if(!empty($project->multiple)) $this->config->auditplan->search['params']['execution']['values'] = arrayUnion(array('' => ''), $this->loadModel('execution')->fetchPairs($projectID, 'all', false));

        $this->loadModel('search')->setSearchParams($this->config->auditplan->search);

        return true;
    }

    /**
     * Get toList and ccList.
     *
     * @param  object    $auditplan
     * @access public
     * @return bool|array
     */
    public function getToAndCcList($auditplan)
    {
        return array($auditplan->assignedTo, '');
    }

    /**
     * 获取指定的活动检查单的执行ID。
     * Get execution id by auditplan id.
     *
     * @param  array|int $auditplanIdList
     * @access public
     * @return array
     */
    public function getExecutionByList($auditplanIdList)
    {
        if(empty($auditplanIdList)) return array();
        return $this->dao->select('id,execution')->from(TABLE_AUDITPLAN)->where('id')->in($auditplanIdList)->fetchPairs();
    }
}

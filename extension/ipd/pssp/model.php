<?php
/**
 * The model file of pssp module of ChanzhiEPS.
 *
 * @copyright   Copyright 2009-2010 QingDao Nature Easy Soft Network Technology Co,LTD (www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv11.html)
 * @author      Xiying Guan <guanxiying@xirangit.com>
 * @package     pssp
 * @version     $Id$
 * @link        http://www.chanzhi.org
 */
class psspModel extends model
{
    /**
     * 获取过程裁剪数据。
     * Get process data.
     *
     * @param  int    $projectID
     * @param  int    $browseType
     * @param  int    $moduleID
     * @access public
     * @return array
     */
    public function getProcessData($projectID, $browseType = '', $moduleID = 0)
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        $excludeActivities = array();
        if($moduleID) $excludeActivities = $this->dao->select('id')->from(TABLE_ACTIVITY)->where('process')->eq($moduleID)->fetchPairs();

        $tailorActivities = $this->dao->select('id,activity,result,process,createdBy,createdDate')->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($project->id)
            ->beginIF(!empty($execution->id))->andWhere('execution')->eq($projectID)->fi()
            ->beginIF(empty($execution->id))->andWhere('execution')->eq('0')->fi()
            ->fetchAll('activity');

        $tailorActivitiesByResult = $this->dao->select('activity')->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($project->id)
            ->beginIF(!empty($execution->id))->andWhere('execution')->eq($projectID)->fi()
            ->beginIF(empty($execution->id))->andWhere('execution')->eq('0')->fi()
            ->beginIF($browseType != 'wait')->andWhere('result')->eq($browseType)->fi()
            ->fetchPairs();

        $tailorOutputs = $this->dao->select('id,output,result,activity,createdBy,createdDate')->from(TABLE_PROGRAMOUTPUT)
            ->where('project')->eq($project->id)
            ->beginIF(!empty($execution->id))->andWhere('execution')->eq($projectID)->fi()
            ->beginIF(empty($execution->id))->andWhere('execution')->eq('0')->fi()
            ->beginIF($browseType != 'wait')->andWhere('result')->eq($browseType)->fi()
            ->fetchAll('output');

        $deliverables = $this->dao->select("id AS rawID,id,name,trimmable,trimRule AS tailorNorm,activity,CONCAT('activity_', activity) AS parent,status")->from(TABLE_DELIVERABLE)
            ->where("(deleted = '0' OR (builtin = 1 AND deleted = '1'))") // 升级上来的文档交付物，deleted=1，但是builtin=1
            ->andWhere('status')->eq('enabled')
            ->beginIF($browseType == 'wait')
            ->andWhere('workflowGroup')->eq($project->workflowGroup)
            ->beginIF($tailorOutputs)->andWhere('id')->notIN(array_keys($tailorOutputs))->fi()
            ->fi()
            ->beginIF($browseType != 'wait')->andWhere('id')->in(array_keys($tailorOutputs))->fi()
            ->beginIF($excludeActivities)->andWhere('activity')->in($excludeActivities)->fi()
            ->fetchAll();

        $activitieIdList = array();
        foreach($deliverables as $id => $deliverable)
        {
            /* 没有剪裁过文档的项目不展示文档。 */
            if($deliverable->status == 'hidden' && empty($tailorOutputs[$deliverable->rawID]))
            {
                unset($deliverables[$id]);
                continue;
            }

            $deliverable->id          = "deliverable_{$deliverable->id}";
            $deliverable->type        = 'deliverable';
            $deliverable->activity    = !empty($tailorOutputs[$deliverable->rawID]->activity)    ? $tailorOutputs[$deliverable->rawID]->activity              : $deliverable->activity;
            $deliverable->parent      = !empty($tailorOutputs[$deliverable->rawID]->activity)    ? "activity_{$tailorOutputs[$deliverable->rawID]->activity}" : $deliverable->parent;
            $deliverable->result      = !empty($tailorOutputs[$deliverable->rawID]->result)      ? $tailorOutputs[$deliverable->rawID]->result                : '';
            $deliverable->createdBy   = !empty($tailorOutputs[$deliverable->rawID]->createdBy)   ? $tailorOutputs[$deliverable->rawID]->createdBy             : '';
            $deliverable->createdDate = !empty($tailorOutputs[$deliverable->rawID]->createdDate) ? $tailorOutputs[$deliverable->rawID]->createdDate           : '';
            if(empty($deliverable->trimmable))
            {
                $deliverable->noTrim     = $deliverable->result != 'no';
                $deliverable->tailorNorm = $this->lang->pssp->canNotTailor;
            }
            if($browseType == 'wait')
            {
                if($deliverable->result)
                {
                    $deliverable->applicable = $deliverable->result == 'yes';
                    $deliverable->noTrim     = true;
                }
            }
            else
            {
                $deliverable->applicable = $deliverable->result == 'yes';
                if($browseType !== $deliverable->result) $deliverable->noTrim = true;
            }
            $activitieIdList[$deliverable->activity] = $deliverable->activity;
        }

        $activities = $this->dao->select("id AS rawID,id,name,optional,tailorNorm,process,CONCAT('process_', process) AS parent")->from(TABLE_ACTIVITY)
            ->where('1=1')
            ->beginIF($browseType == 'wait')
            ->andWhere('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($project->workflowGroup)
            ->beginIF($tailorActivitiesByResult)->andWhere('id')->notIN($tailorActivitiesByResult)->fi()
            ->fi()
            ->beginIF($browseType != 'wait')->andWhere('id')->in($tailorActivitiesByResult)->fi()
            ->beginIF($excludeActivities)->andWhere('id')->in($excludeActivities)->fi()
            ->orWhere('id')->in($activitieIdList)
            ->orderBy('`order` asc')
            ->fetchAll();

        $processIdList = array();
        foreach($activities as $activity)
        {
            $activity->id          = "activity_{$activity->id}";
            $activity->type        = 'activity';
            $activity->process     = !empty($tailorActivities[$activity->rawID]->process)     ? $tailorActivities[$activity->rawID]->process             : $activity->process;
            $activity->parent      = !empty($tailorActivities[$activity->rawID]->process)     ? "process_{$tailorActivities[$activity->rawID]->process}" : $activity->parent;
            $activity->result      = !empty($tailorActivities[$activity->rawID]->result)      ? $tailorActivities[$activity->rawID]->result              : '';
            $activity->createdBy   = !empty($tailorActivities[$activity->rawID]->createdBy)   ? $tailorActivities[$activity->rawID]->createdBy           : '';
            $activity->createdDate = !empty($tailorActivities[$activity->rawID]->createdDate) ? $tailorActivities[$activity->rawID]->createdDate         : '';
            if($activity->optional == 'no')
            {
                $activity->noTrim     = $activity->result != 'no';
                $activity->tailorNorm = $this->lang->pssp->canNotTailor;
            }
            if($browseType == 'wait')
            {
                if($activity->result)
                {
                    $activity->applicable = $activity->result == 'yes';
                    $activity->noTrim     = true;
                }
            }
            else
            {
                $activity->applicable = $activity->result == 'yes';
                if($browseType != $activity->result) $activity->noTrim = true;
            }
            $processIdList[$activity->process] = $activity->process;
        }

        $deliverables = array_merge($deliverables, $activities);

        $processList = $this->dao->select("id AS rawID,CONCAT('process_', id) AS id,name,'0' AS parent,'process' AS type")->from(TABLE_PROCESS)->where('id')->in($processIdList)->fetchAll();

        $deliverables = array_merge($deliverables, $processList);

        return $deliverables;
    }

    /**
     * 获取裁剪结果的过程键值对。
     * Get process pairs.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @access public
     * @return array
     */
    public function getProcessPairs($projectID = 0, $browseType = 'yes')
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        return $this->dao->select('t2.id,t2.name')->from(TABLE_PROGRAMACTIVITY)->alias('t1')
            ->leftJoin(TABLE_PROCESS)->alias('t2')->on('t1.process=t2.id')
            ->beginIF($projectID)->andWhere('t1.project')->eq(!empty($project->id) ? $project->id : $projectID)->fi()
            ->beginIF($projectID && !empty($execution))->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF($projectID && empty($execution))->andWhere('t1.execution')->eq(0)->fi()
            ->beginIF($browseType != 'wait')->andWhere('t1.result')->eq($browseType)->fi()
            ->fetchPairs();
    }

    /**
     * 获取裁剪结果的活动键值对。
     * Get activity pairs.
     *
     * @param  int    $projectID
     * @param  int    $processID
     * @param  string $browseType
     * @access public
     * @return array
     */
    public function getActivityPairs($projectID = 0, $processID = 0, $browseType = 'yes')
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        return $this->dao->select('t2.id,t2.name')->from(TABLE_PROGRAMACTIVITY)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.activity=t2.id')
            ->where('t1.deleted')->eq('0')
            ->beginIF($projectID)->andWhere('t1.project')->eq(!empty($project->id) ? $project->id : $projectID)->fi()
            ->beginIF($projectID && !empty($execution))->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF($projectID && empty($execution))->andWhere('t1.execution')->eq(0)->fi()
            ->beginIF($processID)->andWhere('t1.process')->eq($processID)->fi()
            ->beginIF($browseType != 'wait')->andWhere('t1.result')->eq($browseType)->fi()
            ->fetchPairs();
    }

    /**
     * 按照过程分组获取裁剪结果的活动下拉选项。
     * Get activity pairs group by process.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @access public
     * @return array
     */
    public function getActivityPairsGroupByProcess($projectID, $browseType = 'yes')
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        $group = array();

        /* 当前项目下已裁剪的活动。 */
        $activityList = $this->dao->select('t2.id,t2.name,t1.process')->from(TABLE_PROGRAMACTIVITY)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.activity=t2.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.project')->eq($project->id)
            ->beginIF(!empty($execution))->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF(empty($execution))->andWhere('t1.execution')->eq(0)->fi()
            ->beginIF($browseType != 'wait')->andWhere('t1.result')->eq($browseType)->fi()
            ->fetchAll('id');

        /* 当前项目流程下待裁剪的活动。 */
        $waitActivity = $this->dao->select('t1.id,t1.name,t1.process')->from(TABLE_ACTIVITY)->alias('t1')
            ->leftJoin(TABLE_PROGRAMACTIVITY)->alias('t2')->on('t1.id=t2.activity')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
            ->andWhere('t2.id')->isNull()
            ->fetchAll('id');

        $activityList = arrayUnion($activityList, $waitActivity);

        foreach($activityList as $activity) $group[$activity->process][] = array('text' => $activity->name, 'value' => $activity->id);
        return $group;
    }

    /**
     * 获取裁剪结果的交付物键值对。
     * Get output pairs
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @access public
     * @return array
     */
    public function getOutputPairs($projectID = 0, $browseType = 'yes')
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }
        return $this->dao->select('t2.id,t2.name')->from(TABLE_PROGRAMOUTPUT)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.output=t2.id')
            ->where('t1.deleted')->eq('0')
            ->beginIF($projectID)->andWhere('t1.project')->eq(!empty($project->id) ? $project->id : $projectID)->fi()
            ->beginIF($projectID && !empty($execution))->andWhere('t1.execution')->eq($projectID)->fi()
            ->beginIF($projectID && empty($execution))->andWhere('t1.execution')->eq(0)->fi()
            ->beginIF($browseType != 'wait')->andWhere('t1.result')->eq($browseType)->fi()
            ->fetchPairs();
    }

    /**
     * 初始化项目裁剪记录。
     * Create project default data.
     *
     * @param  int    $projectID
     * @access public
     * @return bool
     */
    public function createProjectDefaultData($projectID)
    {
        $project = $this->fetchByID($projectID, 'project');
        if(!empty($project->project))
        {
            $execution = clone $project;
            $project = $this->fetchByID($project->project, 'project');
        }

        $deliverables = $this->dao->select('t1.id,t1.activity,t2.process')->from(TABLE_DELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.activity=t2.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
            ->andWhere('t1.trimmable')->eq('0')
            ->fetchAll('id');

        foreach($deliverables as $deliverable)
        {
            $data = new stdclass();
            $data->output      = $deliverable->id;
            $data->project     = $project->id;
            $data->execution   = !empty($execution->id) ? $execution->id : 0;
            $data->process     = $deliverable->process ?: 0;
            $data->activity    = $deliverable->activity;
            $data->result      = 'yes';
            $data->linkedBy    = $this->app->user->account;
            $data->createdBy   = $this->app->user->account;
            $data->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMOUTPUT)->data($data)->exec();
        }

        $activities = $this->dao->select('id,process')->from(TABLE_ACTIVITY)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($project->workflowGroup)
            ->andWhere('optional')->eq('no')
            ->fetchAll('id');

        foreach($activities as $activity)
        {
            $data = new stdclass();
            $data->activity    = $activity->id;
            $data->project     = $project->id;
            $data->execution   = !empty($execution->id) ? $execution->id : 0;
            $data->process     = $activity->process;
            $data->result      = 'yes';
            $data->linkedBy    = $this->app->user->account;
            $data->createdBy   = $this->app->user->account;
            $data->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMACTIVITY)->data($data)->exec();
        }

        return !dao::isError();
    }

    /**
     * 初始化迭代过程裁剪记录。
     * Create execution default data.
     *
     * @param  int    $executionID
     * @access public
     * @return bool
     */
    public function createExecutionDefaultData($executionID)
    {
        $execution = $this->fetchByID($executionID, 'project');
        if(empty($execution->project)) return false;

        $tailorActivities = $this->dao->select('*')->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($execution->project)
            ->andWhere('execution')->eq('0')
            ->fetchAll('id');

        $tailorOutputs = $this->dao->select('*')->from(TABLE_PROGRAMOUTPUT)
            ->where('project')->eq($execution->project)
            ->andWhere('execution')->eq('0')
            ->fetchAll('id');

        foreach($tailorActivities as $activity)
        {
            unset($activity->id);
            $activity->execution   = $executionID;
            $activity->linkedBy    = $this->app->user->account;
            $activity->createdBy   = $this->app->user->account;
            $activity->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMACTIVITY)->data($activity)->exec();
        }

        foreach($tailorOutputs as $output)
        {
            unset($output->id);
            $output->execution   = $executionID;
            $output->linkedBy    = $this->app->user->account;
            $output->createdBy   = $this->app->user->account;
            $output->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMOUTPUT)->data($output)->exec();
        }

        return !dao::isError();
    }

    /**
     * 复制项目或迭代的过程裁剪数据。
     * Copy project data.
     *
     * @param  int    $sourceProjectID
     * @param  int    $targetProjectID
     * @access public
     * @return bool
     */
    public function copyProjectData($sourceProjectID, $targetProjectID)
    {
        $sourceProject = $this->fetchByID($sourceProjectID, 'project');
        $targetProject = $this->fetchByID($targetProjectID, 'project');
        if($sourceProject->project)
        {
            $sourceExecution = clone $sourceProject;
            $sourceProject   = $this->fetchByID($sourceProject->project, 'project');
        }
        if($targetProject->project)
        {
            $targetExecution = clone $targetProject;
            $targetProject   = $this->fetchByID($targetProject->project, 'project');
        }

        $this->dao->delete()->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($targetProject->id)
            ->beginIF(!empty($targetExecution))->andWhere('execution')->eq($targetProjectID)->fi()
            ->exec();

        $this->dao->delete()->from(TABLE_PROGRAMOUTPUT)
            ->where('project')->eq($targetProject->id)
            ->beginIF(!empty($targetExecution))->andWhere('execution')->eq($targetProjectID)->fi()
            ->exec();

        $tailorActivities = $this->dao->select('*')->from(TABLE_PROGRAMACTIVITY)
            ->where('project')->eq($sourceProject->id)
            ->beginIF(!empty($sourceExecution))->andWhere('execution')->eq($sourceProjectID)->fi()
            ->beginIF(empty($sourceExecution))->andWhere('execution')->eq(0)->fi()
            ->fetchAll('id');

        $tailorOutputs = $this->dao->select('*')->from(TABLE_PROGRAMOUTPUT)
            ->where('project')->eq($sourceProject->id)
            ->beginIF(!empty($sourceExecution))->andWhere('execution')->eq($sourceProjectID)->fi()
            ->beginIF(empty($sourceExecution))->andWhere('execution')->eq(0)->fi()
            ->fetchAll('id');

        foreach($tailorActivities as $activity)
        {
            unset($activity->id);
            $activity->project     = $targetProject->id;
            $activity->execution   = !empty($targetExecution) ? $targetExecution->id : '0';
            $activity->linkedBy    = $this->app->user->account;
            $activity->createdBy   = $this->app->user->account;
            $activity->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMACTIVITY)->data($activity)->exec();
        }

        foreach($tailorOutputs as $output)
        {
            unset($output->id);
            $output->project     = $targetProject->id;
            $output->execution   = !empty($targetExecution) ? $targetExecution->id : '0';
            $output->linkedBy    = $this->app->user->account;
            $output->createdBy   = $this->app->user->account;
            $output->createdDate = helper::now();
            $this->dao->insert(TABLE_PROGRAMOUTPUT)->data($output)->exec();
        }

        return !dao::isError();
    }
}

<?php
/**
 * The control file of pssp of ChanzhiEPS.
 *
 * @copyright   Copyright 2009-2010 QingDao Nature Easy Soft Network Technology Co,LTD (www.cnezsoft.com)
 * @license     ZPL (http://zpl.pub/page/zplv11.html)
 * @author      Xiying Guan <guanxiying@xirangit.com>
 * @package     pssp
 * @version     $Id$
 * @link        http://www.chanzhi.org
 */
class pssp extends control
{
    public function commonAction($projectID)
    {
        $project = $this->pssp->fetchByID($projectID, 'project');
        if($project->project)
        {
            $execution = clone $project;
            $project   = $this->pssp->fetchByID($project->project, 'project');
        }
        $this->view->projectID = $projectID;
        if(!empty($execution))
        {
            $this->executions = $this->loadModel('execution')->getPairs(0, 'all', 'nocode');
            if(!$this->executions && $this->app->getViewType() != 'mhtml') $this->locate($this->createLink('execution', 'create'));
            if($execution->attribute != 'dev' && !empty($execution->attribute)) $this->locate($this->createLink('execution', 'task', "taskID={$execution->id}"));

            $this->view->executionID = $execution->id;
            $this->loadModel('execution')->setMenu($execution->id);
        }
        else
        {
            $this->loadModel('project')->setMenu($project->id);
        }
    }

    /**
     * Browse pssp.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $browseType = '', $moduleID = 0)
    {
        $this->loadModel('process');
        $this->loadModel('activity');
        $this->commonAction($projectID);

        $type        = $browseType ? $browseType : 'wait';
        $processList = $this->pssp->getProcessData($projectID, $type, $moduleID);
        if(empty($processList) && empty($browseType))
        {
            $type        = 'yes';
            $processList = $this->pssp->getProcessData($projectID, $type, $moduleID);
        }

        $moduleTree = array();
        $modules    = $this->pssp->getProcessData($projectID, $type);
        foreach($modules as $module)
        {
            if($module->type != 'process') continue;

            $item = new stdclass();
            $item->id     = $module->rawID;
            $item->parent = 0;
            $item->name   = $module->name;
            $item->url    = helper::createLink('pssp', 'browse', "projectID={$projectID}&browseType={$browseType}&moduleID={$module->rawID}");
            $moduleTree[$module->rawID] = $item;
        }

        if($moduleID && empty($moduleTree[$moduleID])) $this->locate(helper::createLink('pssp', 'browse', "projectID={$projectID}&browseType={$browseType}"));

        $this->view->title       = $this->lang->pssp->browse;
        $this->view->browseType  = $type;
        $this->view->moduleID    = $moduleID;
        $this->view->moduleTree  = $moduleTree;
        $this->view->users       = $this->loadModel('user')->getPairs('noletter');
        $this->view->processList = $processList;
        $this->display();
    }

    /**
     * Update pssp.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function update($projectID, $browseType = '', $moduleID = 0)
    {
        $this->loadModel('process');
        $this->loadModel('activity');
        $this->commonAction($projectID);

        if($_POST)
        {
            $project = $this->pssp->fetchByID($projectID, 'project');
            if($project->project)
            {
                $execution = clone $project;
                $project   = $this->pssp->fetchByID($project->project, 'project');
            }

            $deliverables = $this->dao->select('id,activity')->from(TABLE_DELIVERABLE)
                ->where('deleted')->eq('0')
                ->andWhere('workflowGroup')->eq($project->workflowGroup)
                ->fetchPairs();

            $activities = $this->dao->select('id,process')->from(TABLE_ACTIVITY)
                ->where('deleted')->eq('0')
                ->andWhere('workflowGroup')->eq($project->workflowGroup)
                ->fetchPairs();

            $checkedList = !empty($_POST['checkedList']) ? $_POST['checkedList'] : array();
            foreach($checkedList as $checkedID => $result)
            {
                if(strpos($checkedID, 'activity_') !== false)
                {
                    if($browseType == 'wait')
                    {
                        $data = new stdclass();
                        $data->activity    = str_replace('activity_', '', $checkedID);
                        $data->project     = $project->id;
                        $data->execution   = !empty($execution->id) ? $execution->id : 0;
                        $data->process     = !empty($activities[$data->activity]) ? $activities[$data->activity] : 0;
                        $data->result      = $result;
                        $data->linkedBy    = $this->app->user->account;
                        $data->createdBy   = $this->app->user->account;
                        $data->createdDate = helper::now();
                        $this->dao->insert(TABLE_PROGRAMACTIVITY)->data($data)->exec();
                    }
                    else
                    {
                        $data = new stdclass();
                        $data->result      = $result;
                        $data->createdBy   = $this->app->user->account;
                        $data->createdDate = helper::now();
                        $data->reason      = '';
                        $this->dao->update(TABLE_PROGRAMACTIVITY)->data($data)
                            ->where('activity')->eq(str_replace('activity_', '', $checkedID))
                            ->andWhere('project')->eq($project->id)
                            ->andWhere('result')->ne($result)
                            ->beginIF(!empty($execution->id))->andWhere('execution')->eq($projectID)
                            ->beginIF(empty($execution->id))->andWhere('execution')->eq('0')
                            ->exec();
                    }
                }

                if(strpos($checkedID, 'deliverable_') !== false)
                {
                    if($browseType == 'wait')
                    {
                        $data = new stdclass();
                        $data->output      = str_replace('deliverable_', '', $checkedID);
                        $data->project     = $project->id;
                        $data->execution   = !empty($execution->id) ? $execution->id : 0;
                        $data->activity    = !empty($deliverables[$data->output]) ? $deliverables[$data->output] : 0;
                        $data->process     = !empty($activities[$data->activity]) ? $activities[$data->activity] : 0;
                        $data->result      = $result;
                        $data->linkedBy    = $this->app->user->account;
                        $data->createdBy   = $this->app->user->account;
                        $data->createdDate = helper::now();
                        $this->dao->insert(TABLE_PROGRAMOUTPUT)->data($data)->exec();
                    }
                    else
                    {
                        $data = new stdclass();
                        $data->result      = $result;
                        $data->createdBy   = $this->app->user->account;
                        $data->createdDate = helper::now();
                        $data->reason      = '';
                        $this->dao->update(TABLE_PROGRAMOUTPUT)->data($data)
                            ->where('output')->eq(str_replace('deliverable_', '', $checkedID))
                            ->andWhere('project')->eq($project->id)
                            ->andWhere('result')->ne($result)
                            ->beginIF(!empty($execution->id))->andWhere('execution')->eq($projectID)
                            ->beginIF(empty($execution->id))->andWhere('execution')->eq('0')
                            ->exec();
                    }
                }
            }

            /* 裁剪完成后自动将不可裁剪的数据生成为裁剪结果。 */
            $deliverables = $this->dao->select('t1.id,t1.activity,t2.process')->from(TABLE_DELIVERABLE)->alias('t1')
                ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.activity=t2.id')
                ->leftJoin(TABLE_PROGRAMOUTPUT)->alias('t3')->on('t1.id=t3.output')
                ->where('t1.deleted')->eq('0')
                ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
                ->andWhere('t1.trimmable')->eq('0')
                ->andWhere('(t3.project')->ne($project->id)
                ->beginIF(!empty($execution->id))->orWhere('t3.execution')->ne($projectID)->fi()
                ->beginIF(empty($execution->id))->orWhere('t3.execution')->ne('0')->fi()
                ->orWhere('t3.id')->isNUll()
                ->markRight(1)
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

            $activities = $this->dao->select('t1.id,t1.process')->from(TABLE_ACTIVITY)->alias('t1')
                ->leftJoin(TABLE_PROGRAMACTIVITY)->alias('t2')->on('t1.id=t2.activity')
                ->where('t1.deleted')->eq('0')
                ->andWhere('t1.workflowGroup')->eq($project->workflowGroup)
                ->andWhere('t1.optional')->eq('no')
                ->andWhere('(t2.project')->ne($project->id)
                ->beginIF(!empty($execution->id))->orWhere('t2.execution')->ne($projectID)->fi()
                ->beginIF(empty($execution->id))->orWhere('t2.execution')->ne('0')->fi()
                ->orWhere('t2.id')->isNUll()
                ->markRight(1)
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

            $this->loadModel('action')->create('pssp', $project->id, 'Opened', '', !empty($execution->id) ? $execution->id : 0);
            $link = inlink('browse', "projectID={$projectID}");
            return $this->send(array('result' => 'success', 'message' => $this->lang->pssp->updateSucess, 'load' => true));
        }

        $this->view->title       = $this->lang->pssp->browse;
        $this->view->browseType  = $browseType;
        $this->view->moduleID    = $moduleID;
        $this->view->moduleTree  = array();
        $this->view->users       = $this->loadModel('user')->getPairs('noletter');
        $this->view->processList = $this->pssp->getProcessData($projectID, $browseType, $moduleID);
        $this->display();
    }
}

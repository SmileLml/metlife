<?php
/**
 * The model file of workflowgroup module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2024 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Gang Liu <liugang@chandao.com>
 * @package     workflowgroup
 * @link        https://www.zentao.net
 */
class workflowgroupModel extends model
{
    /**
     * 获取一个流程组。
     * Get a workflow group.
     *
     * @param  int    $groupID
     * @access public
     * @return object|false
     */
    public function getByID($groupID)
    {
        return $this->dao->select('*')->from(TABLE_WORKFLOWGROUP)->where('id')->eq($groupID)->fetch();
    }

    /**
     * 根据流程组ID列表获取流程组。
     * Get workflow groups by id list.
     *
     * @param  array    $groupIdList
     * @access public
     * @return object|false
     */
    public function getByIdList($groupIdList)
    {
        return $this->dao->select('*')->from(TABLE_WORKFLOWGROUP)->where('id')->in($groupIdList)->andWhere('deleted')->eq('0')->fetchAll('id', false);
    }

    /**
     * 获取流程组列表数据。
     * Get workflow group list.
     *
     * @param  string $type
     * @param  string $orderBy
     * @param  object $pager
     * @param  string $status
     * @access public
     * @return array
     */
    public function getList($type = 'product', $orderBy = 'id_desc', $pager = null, $status = 'all')
    {
        $hasWaterfall     = helper::hasFeature('waterfall');
        $hasWaterfallPlus = helper::hasFeature('waterfallplus');
        return $this->dao->select('*')->from(TABLE_WORKFLOWGROUP)
             ->where('type')->eq($type)
             ->andWhere('deleted')->eq('0')
             ->andWhere('objectID')->eq('0')
             ->beginIF($type == 'project' && !$hasWaterfall)->andWhere('projectModel')->ne('waterfall')->fi()
             ->beginIF($type == 'project' && !$hasWaterfallPlus)->andWhere('projectModel')->ne('waterfallplus')->fi()
             ->beginIF($this->config->edition != 'ipd')->andWhere('projectModel')->ne('ipd')->fi()
             ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
             ->orderBy($orderBy)
             ->page($pager)
             ->fetchAll('id', false);
    }

    /**
     * 获取流程规则列表数据。
     * Get workflow group list.
     *
     * @param  int    $groupID
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getRuleList($groupID, $orderBy = 'id_desc', $pager = null)
    {
        return $this->dao->select('*')->from(TABLE_RULE)
            ->where('type')->eq('group')
            ->andWhere("FIND_IN_SET('{$groupID}', workflowGroup)")
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');
    }

    /**
     * 获取流程组键值对。
     * Get workflow group pairs.
     *
     * @param  string $type
     * @param  string $projectModel
     * @param  int    $hasProduct
     * @param  string $status
     * @param  string $exclusive
     * @param  string $category
     * @param  string $excludeModel
     * @param  int    $appendFlow
     * @access public
     * @return array
     */
    public function getPairs($type = 'product', $projectModel = 'scrum', $hasProduct = 1, $status = 'normal', $exclusive = 'all', $category = 'all', $deleted = '', $excludeModel = '', $appendFlow = 0)
    {
        $category    = strtolower($category);
        $projectType = $category != 'all' ? ($hasProduct == 1 ? 'product' : 'project') : 'all';
        if($projectModel == 'ipd')
        {
            $projectType = $category == 'cpd' ? $category . $projectType : $category;
            if(empty($projectType)) $projectType = $hasProduct ? 'ipd,tpd,cbb,cpdproduct' : 'cpdproject';
        }
        if($this->config->edition != 'ipd')      $excludeModel .= ',ipd';
        if(!helper::hasFeature('waterfall'))     $excludeModel .= ',waterfall';
        if(!helper::hasFeature('waterfallplus')) $excludeModel .= ',waterfallplus';
        $excludeModel = trim($excludeModel, ',');

        return $this->dao->select('id, name')->from(TABLE_WORKFLOWGROUP)
             ->where('type')->eq($type)
             ->andWhere('objectID')->eq('0')
             ->beginIF($status != 'all' || $deleted === '0')->andWhere('deleted')->eq('0')->fi()
             ->beginIF($status != 'all')->andWhere('status')->eq($status)->fi()
             ->beginIF($type == 'project' && $projectModel != 'all')
             ->andWhere('projectModel')->eq($projectModel)
             ->beginIF($projectType != 'all')->andWhere('projectType')->in($projectType)->fi()
             ->fi()
             ->beginIF($exclusive != 'all')->andWhere('exclusive')->eq($exclusive)->fi()
             ->beginIF($excludeModel != '')->andWhere('projectModel')->notin($excludeModel)->fi()
             ->beginIF(!empty($appendFlow))->orWhere('id')->eq($appendFlow)->fi()
             ->orderBy('main_desc, id_asc')
             ->fetchPairs();
    }

    /**
     * 获取所有流程组键值对。
     * Get all workflow group pairs.
     *
     * @param  string $exclusive
     * @access public
     * @return array
     */
    public function getAllPairs($exclusive = '0')
    {
        return $this->dao->select('id, name')->from(TABLE_WORKFLOWGROUP)
             ->where('deleted')->eq('0')
             ->beginIF($exclusive != 'all')->andWhere('exclusive')->eq($exclusive)->fi()
             ->orderBy('main_desc, id_asc')
             ->fetchPairs();

    }

    /**
     * 获取流程组的流程。
     * Get flows by group.
     *
     * @param  object $group
     * @param  string $orderBy
     * @param  bool   $excludeDisabled
     * @access public
     * @return array
     */
    public function getFlows($group, $orderBy = 'id', $excludeDisabled = false)
    {
        $modules = array();
        if($group->type == 'product') $modules = $this->config->workflowgroup->modules['product'];
        if($group->type == 'project') $modules = $this->config->workflowgroup->modules['project'][$group->projectType];

        if($group->type == 'project' && !in_array($group->projectModel, array('scrum', 'agileplus'))) $modules = array_merge($modules, array('cm', 'projectchange'));

        $typeList = $group->type;
        if($group->type == 'project') $typeList .= ',execution';

        $excludeApp = '';
        if(in_array($group->projectModel, array('waterfall', 'waterfallplus', 'ipd')))
        {
            $excludeApp = 'scrum,kanban,kanbanProject';
            $modules    = array_filter($modules, function($module) {return $module != 'productplan';}); // 瀑布没有产品计划
        }
        elseif(in_array($group->projectModel, array('scrum', 'agileplus')))
        {
            $excludeApp = 'waterfall,kanban,kanbanProject';
        }
        else
        {
            $excludeApp = 'waterfall,scrum';
        }

        $flows = $this->dao->select('*')->from(TABLE_WORKFLOW)->where('status')->eq("normal")
            ->andWhere('vision')->eq($this->config->vision)
            ->andWhere('module', true)->in($modules)
            ->orWhere('belong')->in($typeList)
            ->markRight(1)
            ->beginIF($excludeDisabled)->andWhere('module')->notin($group->disabledModules)->fi()
            ->beginIF($group->type == 'project')->andWhere('app')->notin($excludeApp)->fi()
            ->beginIF(!in_array($this->config->edition, array('max', 'ipd')))->andWhere('module')->notin('cm,projectchange,risk,issue,opportunity')->fi()
            ->beginIF(!$this->config->URAndSR)->andWhere('module')->ne('requirement')->fi()
            ->beginIF(!$this->config->enableER)->andWhere('module')->ne('epic')->fi()
            ->beginIF(!helper::hasFeature('project_cm'))->andWhere('module')->ne('cm')->fi()
            ->beginIF(!helper::hasFeature('project_change'))->andWhere('module')->ne('projectchange')->fi()
            ->beginIF(!helper::hasFeature('project_risk'))->andWhere('module')->ne('risk')->fi()
            ->beginIF(!helper::hasFeature('project_issue'))->andWhere('module')->ne('issue')->fi()
            ->beginIF(!helper::hasFeature('project_opportunity'))->andWhere('module')->ne('opportunity')->fi()
            ->andWhere('group')->in("0,{$group->id}")
            ->orderBy($orderBy)
            ->fetchAll('id', false);

        $uniqueFlows = array();
        foreach($flows as $flow)
        {
            $flow->defaultStatus = 'normal';
            if(!isset($uniqueFlows[$flow->module])) $uniqueFlows[$flow->module] = $flow;
            if(isset($uniqueFlows[$flow->module]))
            {
                if($flow->group == $group->id)
                {
                    if($flow->group == $uniqueFlows[$flow->module]->group) $flow->defaultStatus = 'pause'; // 如果没有重复流程，说明默认流程被停用了。
                    $uniqueFlows[$flow->module] = $flow;
                }
            }
        }

        return $uniqueFlows;
    }

    /**
     * 创建一个流程组。
     * Create a workflow group.
     *
     * @param  object $group
     * @access public
     * @return int|false
     */
    public function create($group)
    {
        $this->dao->insert(TABLE_WORKFLOWGROUP)->data($group)
            ->check('name', 'notempty')
            ->checkIF($group->name != '', 'name', 'unique', "type='{$group->type}'")
            ->checkIF($group->type == 'project', 'projectModel', 'notempty')
            ->checkIF($group->type == 'project', 'projectType', 'notempty')
            ->autoCheck()
            ->exec();
        if(dao::isError()) return false;

        $groupID = $this->dao->lastInsertId();
        if($group->type == 'project')
        {
            if(in_array($this->config->edition, array('max', 'ipd'))) $this->addBuildinData($groupID);
            $this->loadModel('stage')->addBuiltinPoint($groupID);
        }

        return $groupID;
    }

    /**
     * 复制一个流程组。
     * Copy a workflow group.
     *
     * @param  object $group
     * @param  int    $id
     * @param  object $group
     * @access public
     * @return int|false
     */
    public function copy($oldID, $group)
    {
        $this->dao->insert(TABLE_WORKFLOWGROUP)->data($group)
            ->batchCheck('name,projectModel,projectType', 'notempty')
            ->checkIF($group->name != '', 'name', 'unique', "type='{$group->type}'")
            ->autoCheck()
            ->exec();

        if(dao::isError()) return false;

        $newID = $this->dao->lastInsertId();
        $this->loadModel('action')->create('workflowgroup', $newID, 'created');
        $this->copyFlows($oldID, $newID, $group);
        $this->copyOthers($oldID, $newID);

        return !dao::isError();
    }

    /**
     * 初始化所有流程组。
     * Initialize all workflow groups.
     *
     * @access public
     * @return void
     */
    public function initAllWorkflowGroup()
    {
        $this->loadModel('stage');
        $workflowGroupPairs = $this->dao->select('id')->from(TABLE_WORKFLOWGROUP)->where('deleted')->eq('0')->andWhere('type')->eq('project')->andWhere('projectModel')->ne('kanban')->fetchPairs();
        foreach($workflowGroupPairs as $groupID)
        {
            $this->addBuildinData($groupID);
            $this->stage->addBuiltinPoint($groupID);
        }
    }

    /**
     * 新增流程后，向流程内置过程、活动、交付物等数据。
     * After a new process is created, add built-in process, activity, deliverable, etc. data to the process.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function addBuildinData($groupID)
    {
        $this->app->loadLang('upgrade');
        $group = $this->fetchByID($groupID);

        $projectModel = $group->projectModel;
        if($projectModel == 'agileplus')     $projectModel = 'scrum';
        if($projectModel == 'waterfallplus') $projectModel = 'waterfall';

        /* 插入基线评审流程。*/
        if(in_array($projectModel, array('waterfall', 'ipd')))
        {
            $approvalflowObject = new stdClass();
            $approvalflowObject->relatedBy   = 'system';
            $approvalflowObject->relatedDate = helper::now();
            $approvalflowObject->extra       = 'baseline';
            $approvalflowObject->root        = $groupID;
            $approvalflowObject->flow        = 1;
            $approvalflowObject->objectID    = 0;
            foreach(array('baseline', 'change') as $objectType)
            {
                $approvalflowObject->objectType = $objectType;
                $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($approvalflowObject)->exec();
            }
        }

        $otherActivity = $this->addProcessAndActivity($group, $projectModel);

        /* 交付物模块。 */
        $deliverableModuleMap  = array();
        $deliverableModuleList = $this->lang->workflowgroup->deliverableModule;
        foreach($deliverableModuleList as $key => $name)
        {
            $module = new stdclass();
            $module->root  = $groupID;
            $module->name  = $name;
            $module->grade = '1';
            $module->type  = 'deliverable';
            $module->extra = $key;
            $this->dao->insert(TABLE_MODULE)->data($module)->exec();

            $moduleID = $this->dao->lastInsertID();
            $this->dao->update(TABLE_MODULE)->set('path')->eq(",$moduleID,")->where('id')->eq($moduleID)->exec();
            $deliverableModuleMap[$key] = $moduleID;
        }

        /* 设计交付物，只有瀑布模型和IPD模型需要创建设计交付物。*/
        if(in_array($group->projectModel, array('waterfall', 'waterfallplus', 'ipd')))
        {
            $designTypeList = $this->lang->workflowgroup->designList;
            foreach($designTypeList as $key => $name)
            {
                $activityName = isset($this->lang->workflowgroup->deliverableActivityList[$projectModel][$key]) ? $this->lang->workflowgroup->deliverableActivityList[$projectModel][$key] : '';
                $activityID   = $this->dao->select('id')->from(TABLE_ACTIVITY)->where('name')->eq($activityName)->andWhere('workflowGroup')->eq($groupID)->fetch('id');

                $deliverable = new stdClass();
                $deliverable->status        = 'enabled';
                $deliverable->createdBy     = 'system';
                $deliverable->createdDate   = helper::now();
                $deliverable->systemList    = 1;
                $deliverable->trimmable     = '1';
                $deliverable->template      = '[]';
                $deliverable->name          = $name;
                $deliverable->category      = $key;
                $deliverable->activity      = $activityID ? $activityID : $otherActivity;
                $deliverable->workflowGroup = $groupID;
                $deliverable->module        = $deliverableModuleMap['design'];

                $this->dao->insert(TABLE_DELIVERABLE)->data($deliverable)->exec();
                $deliverableID = $this->dao->lastInsertID();

                $deliverableStage = new stdClass();
                $deliverableStage->required    = '0';
                $deliverableStage->deliverable = $deliverableID;
                $deliverableStage->stage       = $group->projectModel == 'ipd' ? 'develop' : 'design';

                $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
            }
        }

        /* 评审对象。*/
        $reviewObjectList  = $this->lang->workflowgroup->reviewObjectList;
        $categoryModuleMap = array('PP' => 'plan', 'SRS' => 'story', 'ITTC' => 'test', 'STTC' => 'test');
        $waterfallStageMap = array('PP' => 'request', 'SRS' => 'request', 'QAP' => 'request', 'CMP' => 'request', 'ERS' => 'request', 'URS' => 'request', 'Code' => 'dev', 'ITP' => 'dev', 'STP' => 'dev', 'ITTC' => 'qa', 'STTC' => 'qa', 'UM' => 'release');
        $ipdStageMap       = array('PP' => 'plan', 'SRS' => 'plan', 'QAP' => 'plan', 'CMP' => 'plan', 'ERS' => 'concept', 'URS' => 'concept', 'Code' => 'develop', 'ITP' => 'plan', 'STP' => 'plan', 'ITTC' => 'qualify', 'STTC' => 'qualify', 'UM' => 'launch');
        foreach($reviewObjectList as $key => $name)
        {
            if(in_array($group->projectModel, array('scrum', 'agileplus')) && $key == 'PP') continue; // 敏捷、融合敏捷没有项目计划
            $activityName = isset($this->lang->workflowgroup->deliverableActivityList[$projectModel][$key]) ? $this->lang->workflowgroup->deliverableActivityList[$projectModel][$key] : '';
            $activityID   = $this->dao->select('id')->from(TABLE_ACTIVITY)->where('name')->eq($activityName)->andWhere('workflowGroup')->eq($groupID)->fetch('id');

            $category = isset($categoryModuleMap[$key]) ? $categoryModuleMap[$key] : '';

            $deliverable = new stdClass();
            $deliverable->status        = 'enabled';
            $deliverable->createdBy     = 'system';
            $deliverable->createdDate   = helper::now();
            $deliverable->trimmable     = '1';
            $deliverable->template      = '[]';
            $deliverable->name          = $name;
            $deliverable->category      = $key;
            $deliverable->activity      = $activityID ? $activityID : $otherActivity;
            $deliverable->workflowGroup = $groupID;
            $deliverable->module        = isset($deliverableModuleMap[$category]) ? $deliverableModuleMap[$category] : $deliverableModuleMap['other'];

            if(in_array($key, array('PP', 'SRS'))) $deliverable->systemList = 1;

            $this->dao->insert(TABLE_DELIVERABLE)->data($deliverable)->exec();
            $deliverableID = $this->dao->lastInsertID();

            $deliverableStage = new stdClass();
            $deliverableStage->required    = '0';
            $deliverableStage->deliverable = $deliverableID;

            if(in_array($group->projectModel, array('waterfall', 'waterfallplus')))
            {
                $deliverableStage->stage = isset($waterfallStageMap[$key]) ? $waterfallStageMap[$key] : 'project';
            }
            elseif(in_array($group->projectModel, array('scrum', 'agileplus')))
            {
                $deliverableStage->stage = 'sprint';
            }
            elseif($group->projectModel == 'ipd')
            {
                $deliverableStage->stage = isset($ipdStageMap[$key]) ? $ipdStageMap[$key] : 'project';
                if(in_array($group->projectType, array('tpd', 'cbb')) && $deliverableStage->stage == 'launch') $deliverableStage->stage = 'project';
                if(in_array($group->projectType, array('cpdproduct', 'cpdproject')) && $deliverableStage->stage == 'concept') $deliverableStage->stage = 'plan';
            }

            $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
        }

        /* 用例阶段。*/
        $this->app->loadLang('testcase');
        $testStageList = $this->lang->testcase->stageList;
        foreach($testStageList as $key => $name)
        {
            if(!$key) continue;
            $activityName = isset($this->lang->workflowgroup->deliverableActivityList[$projectModel][$key]) ? $this->lang->workflowgroup->deliverableActivityList[$projectModel][$key] : '';
            $activityID   = $this->dao->select('id')->from(TABLE_ACTIVITY)->where('name')->eq($activityName)->andWhere('workflowGroup')->eq($groupID)->fetch('id');

            $deliverable = new stdClass();
            $deliverable->status        = 'enabled';
            $deliverable->createdBy     = 'system';
            $deliverable->createdDate   = helper::now();
            $deliverable->systemList    = 1;
            $deliverable->trimmable     = '1';
            $deliverable->template      = '[]';
            $deliverable->name          = $name . $this->lang->upgrade->list;
            $deliverable->category      = $key;
            $deliverable->activity      = $activityID ? $activityID : $otherActivity;
            $deliverable->workflowGroup = $groupID;
            $deliverable->module        = $deliverableModuleMap['test'];

            $this->dao->insert(TABLE_DELIVERABLE)->data($deliverable)->exec();
            $deliverableID = $this->dao->lastInsertID();

            $deliverableStage = new stdClass();
            $deliverableStage->required    = '0';
            $deliverableStage->deliverable = $deliverableID;

            if(in_array($group->projectModel, array('waterfall', 'waterfallplus')))
            {
                $deliverableStage->stage = 'qa';
            }
            elseif(in_array($group->projectModel, array('scrum', 'agileplus')))
            {
                $deliverableStage->stage = 'sprint';
            }
            elseif($group->projectModel == 'ipd')
            {
                $deliverableStage->stage = 'qualify';
            }

            $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
        }

        $this->loadModel('upgrade')->createOtherDeliverable($groupID);
    }

    /**
     * 新增流程后，向流程内置过程、活动。
     * After a new process is created, add built-in process and activity to the process.
     *
     * @param  object $group
     * @param  string $projectModel
     * @access public
     * @return int
     */
    public function addProcessAndActivity($group, $projectModel)
    {
        /* 过程模块。*/
        $order      = 0;
        $moduleList = $this->lang->workflowgroup->processModule;
        $moduleMap  = array();
        foreach($moduleList as $key => $name)
        {
            if(in_array($group->projectModel, array('scrum', 'agileplus')) && $key == 'support') continue; // 敏捷没有支持过程
            $order += 10;

            $module = new stdclass();
            $module->root   = $group->id;
            $module->branch = '0';
            $module->name   = $name;
            $module->grade  = '1';
            $module->order  = $order;
            $module->type   = 'process';
            $module->extra  = $key;

            $this->dao->insert(TABLE_MODULE)->data($module)->exec();
            $moduleID = $this->dao->lastInsertID();
            $this->dao->update(TABLE_MODULE)->set('path')->eq(",$moduleID,")->where('id')->eq($moduleID)->exec();

            $moduleMap[$key] = $moduleID;
        }

        /* 过程。*/
        $order        = 0;
        $processMap   = array();
        $processGroup = $this->lang->workflowgroup->processGroup[$projectModel];
        foreach($processGroup as $moduleKey => $processList)
        {
            foreach($processList as $abbr => $processName)
            {
                $order += 10;

                $process = new stdclass();
                $process->name          = $processName;
                $process->workflowGroup = $group->id;
                $process->module        = isset($moduleMap[$moduleKey]) ? $moduleMap[$moduleKey] : 0;
                $process->abbr          = $abbr;
                $process->order         = $order;
                $process->createdBy     = 'admin';
                $process->createdDate   = helper::now();

                $this->dao->insert(TABLE_PROCESS)->data($process, 'id,extra')->exec();
                $processMap[$abbr] = $this->dao->lastInsertID();
            }
        }

        /* 活动。*/
        $activityGroup = $this->lang->workflowgroup->activityGroup[$projectModel];
        $otherActivity = 0;
        foreach($activityGroup as $processKey => $activityList)
        {
            foreach($activityList as $optional => $activities)
            {
                foreach($activities as $activityName)
                {
                    $order += 10;

                    $activity = new stdclass();
                    $activity->process       = $processMap[$processKey];
                    $activity->name          = $activityName;
                    $activity->workflowGroup = $group->id;
                    $activity->optional      = $optional;
                    $activity->order         = $order;
                    $activity->createdBy     = 'admin';
                    $activity->createdDate   = helper::now();

                    $this->dao->insert(TABLE_ACTIVITY)->data($activity)->exec();
                    if($processKey == 'OTHER') $otherActivity = $this->dao->lastInsertID();
                }
            }
        }

        return $otherActivity;
    }

    /**
     * 复制工作流。
     * Copy workflows.
     *
     * @param  int    $oldID
     * @param  int    $newID
     * @param  object $group
     * @return bool
     */
    public function copyFlows($oldID, $newID, $group)
    {
        $modules   = $this->config->workflowgroup->modules['project'][$group->projectType];
        $tableList = array(
            TABLE_WORKFLOW,
            TABLE_WORKFLOWFIELD,
            TABLE_WORKFLOWACTION,
            TABLE_WORKFLOWLABEL,
            TABLE_WORKFLOWLAYOUT,
            TABLE_WORKFLOWUI
        );

        foreach($tableList as $table)
        {
            $dataList = $this->dao->select('*')->from($table)->where('group')->eq($oldID)->andWhere('module')->in($modules)->fetchAll('id', false);
            foreach($dataList as $data)
            {
                unset($data->id);
                $data->group = $newID;

                if(isset($data->editedDate))     unset($data->editedDate);
                if(isset($data->lastEditedDate)) unset($data->lastEditedDate);

                if($table == TABLE_WORKFLOWFIELD && $data->role == 'custom') $data->role = 'quote';

                $this->dao->insert($table)->data($data)->exec();
            }
        }

        return !dao::isError();
    }

    /**
     * 复制过程、活动、交付物、检查单。
     * Copy others
     *
     * @param  int   $workflowGroupID
     * @param  int   $newWorkflowGroupID
     * @return array
    */
    public function copyOthers($workflowGroupID, $newWorkflowGroupID)
    {
        $now = helper::now();
        $oldWorkflowgroup = $this->fetchByID($workflowGroupID);
        $newWorkflowgroup = $this->fetchByID($newWorkflowGroupID);

        /* 复制过程模块。 */
        $processModules   = $this->dao->select('*')->from(TABLE_MODULE)->where('root')->eq($workflowGroupID)->andWhere('type')->eq('process')->fetchAll('id', false);
        $processModuleMap = array();
        foreach($processModules as $processModule)
        {
            $oldID = $processModule->id;
            unset($processModule->id);
            $processModule->root = $newWorkflowGroupID;
            $this->dao->insert(TABLE_MODULE)->data($processModule)->exec();

            $newModuleID = $this->dao->lastInsertId();
            $this->dao->update(TABLE_MODULE)->set('path')->eq(",$newModuleID,")->where('id')->eq($newModuleID)->exec();
            $processModuleMap[$oldID] = $newModuleID;
        }

        /* 复制过程。 */
        $processes  = $this->dao->select('*')->from(TABLE_PROCESS)->where('workflowGroup')->eq($workflowGroupID)->fetchAll('id', false);
        $processMap = array();
        foreach($processes as $process)
        {
            $oldID = $process->id;
            unset($process->id);
            unset($process->editedDate);
            unset($process->assignedDate);
            $process->workflowGroup = $newWorkflowGroupID;
            $process->module        = $processModuleMap[$process->module];
            $this->dao->insert(TABLE_PROCESS)->data($process)->exec();

            $processMap[$oldID] = $this->dao->lastInsertId();
        }

        /* 复制活动。 */
        $activities  = $this->dao->select('*')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($workflowGroupID)->fetchAll('id', false);
        $activityMap = array();
        foreach($activities as $activity)
        {
            $oldID = $activity->id;
            unset($activity->id);
            unset($activity->editedDate);
            unset($activity->assignedDate);
            $activity->workflowGroup = $newWorkflowGroupID;
            $activity->process       = $processMap[$activity->process];
            $this->dao->insert(TABLE_ACTIVITY)->data($activity)->exec();

            $activityMap[$oldID] = $this->dao->lastInsertId();
        }

        /* 复制交付物模块。 */
        $deliverableModules   = $this->dao->select('*')->from(TABLE_MODULE)->where('root')->eq($workflowGroupID)->andWhere('type')->eq('deliverable')->fetchAll('id', false);
        $deliverableModuleMap = array();
        foreach($deliverableModules as $deliverableModule)
        {
            $oldID = $deliverableModule->id;
            unset($deliverableModule->id);
            $deliverableModule->root = $newWorkflowGroupID;
            $this->dao->insert(TABLE_MODULE)->data($deliverableModule)->exec();
            $newModuleID = $this->dao->lastInsertId();
            $this->dao->update(TABLE_MODULE)->set('path')->eq(",$newModuleID,")->where('id')->eq($newModuleID)->exec();

            $deliverableModuleMap[$oldID] = $newModuleID;
        }

        /* 复制交付物。 */
        $deliverables   = $this->dao->select('*')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($workflowGroupID)->andWhere('category')->ne('other')->fetchAll('id', false);
        $deliverableMap = array();
        foreach($deliverables as $deliverable)
        {
            $oldID = $deliverable->id;
            unset($deliverable->id);
            unset($deliverable->lastEditedDate);
            if(helper::isZeroDate($deliverable->createdDate)) $deliverable->createdDate = $now;
            $deliverable->workflowGroup = $newWorkflowGroupID;
            $deliverable->module        = isset($deliverableModuleMap[$deliverable->module]) ? $deliverableModuleMap[$deliverable->module] : 0;
            $deliverable->activity      = isset($activityMap[$deliverable->activity]) ? $activityMap[$deliverable->activity] : 0;
            $this->dao->insert(TABLE_DELIVERABLE)->data($deliverable)->exec();

            $deliverableMap[$oldID] = $this->dao->lastInsertId();
        }

        /* 复制交付物检查环节。 */
        if($oldWorkflowgroup->projectModel == $newWorkflowgroup->projectModel)
        {
            $deliverableStages = $this->dao->select('*')->from(TABLE_DELIVERABLESTAGE)->where('deliverable')->in(array_keys($deliverableMap))->fetchAll('id', false);
            foreach($deliverableStages as $deliverableStage)
            {
                unset($deliverableStage->id);
                $deliverableStage->deliverable = $deliverableMap[$deliverableStage->deliverable];
                $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
            }
        }
        else
        {
            $deliverableStage = new stdclass();
            $deliverableStage->stage = 'project';
            foreach($deliverableMap as $newDeliverableID)
            {
                $deliverableStage->deliverable = $newDeliverableID;
                $this->dao->insert(TABLE_DELIVERABLESTAGE)->data($deliverableStage)->exec();
            }
        }

        $this->loadModel('upgrade')->createOtherDeliverable($newWorkflowGroupID);

        /* 复制质量保证检查单。 */
        $auditcls = $this->dao->select('*')->from(TABLE_AUDITCL)->where('workflowGroup')->eq($workflowGroupID)->andWhere('objectType')->eq('activity')->fetchAll('id', false);
        foreach($auditcls as $auditcl)
        {
            unset($auditcl->id);
            unset($auditcl->editedDate);
            unset($auditcl->assignedDate);
            $auditcl->objectID      = $activityMap[$auditcl->objectID];
            $auditcl->workflowGroup = $newWorkflowGroupID;
            $this->dao->insert(TABLE_AUDITCL)->data($auditcl)->exec();
        }

        $decisionMap = array();
        $stageMap    = array();
        $isSameModel = str_contains($oldWorkflowgroup->projectModel, $newWorkflowgroup->projectModel) || str_contains($newWorkflowgroup->projectModel, $oldWorkflowgroup->projectModel);
        if(!in_array($newWorkflowgroup->projectModel, array('agileplus', 'scrum')) && $isSameModel)
        {
            /* 复制阶段。*/
            $stages = $this->dao->select('*')->from(TABLE_STAGE)->where('workflowGroup')->eq($workflowGroupID)->fetchAll('id', false);
            foreach($stages as $stage)
            {
                $oldID = $stage->id;
                unset($stage->id);
                unset($stage->editedDate);
                $stage->workflowGroup = $newWorkflowGroupID;
                $this->dao->insert(TABLE_STAGE)->data($stage)->exec();
                $stageMap[$oldID] = $this->dao->lastInsertId();
            }

            /* 复制技术与决策。 */
            $decisions = $this->dao->select('*')->from(TABLE_DECISION)->where('workflowGroup')->eq($workflowGroupID)->fetchAll('id', false);
            foreach($decisions as $decision)
            {
                $oldID = $decision->id;
                unset($decision->id);
                unset($decision->editedDate);
                $decision->stage         = $stageMap[$decision->stage];
                $decision->workflowGroup = $newWorkflowGroupID;
                $this->dao->insert(TABLE_DECISION)->data($decision)->exec();
                $decisionMap[$oldID] = $this->dao->lastInsertId();
            }
        }
        if($oldWorkflowgroup->projectModel != 'ipd' && $newWorkflowgroup->projectModel == 'ipd') $this->loadModel('stage')->addBuiltinPoint($newWorkflowGroupID);

        if(in_array($oldWorkflowgroup->projectModel, array('scrum', 'agileplus')) && !in_array($newWorkflowgroup->projectModel, array('scrum', 'agileplus')))
        {
            $this->loadModel('stage')->addBuiltinPoint($newWorkflowGroupID);

            /* 插入基线评审流程。*/
            $approvalflowObject = new stdClass();
            $approvalflowObject->relatedBy   = 'system';
            $approvalflowObject->relatedDate = helper::now();
            $approvalflowObject->extra       = 'baseline';
            $approvalflowObject->root        = $newWorkflowGroupID;
            $approvalflowObject->flow        = 1;
            $approvalflowObject->objectID    = 0;
            foreach(array('baseline', 'change') as $objectType)
            {
                $approvalflowObject->objectType = $objectType;
                $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($approvalflowObject)->exec();
            }
        }

        /* 复制审批流程对象。 */
        $approvalFlowObjects   = $this->dao->select('*')->from(TABLE_APPROVALFLOWOBJECT)->where('root')->eq($workflowGroupID)->andWhere('extra')->ne('project')->fetchAll('id', false);
        $approvalFlowObjectMap = array();
        foreach($approvalFlowObjects as $approvalFlowObject)
        {
            if(in_array($newWorkflowgroup->projectModel, array('agileplus', 'scrum')) && $approvalFlowObject->extra == 'baseline') continue;
            if($newWorkflowgroup->projectModel != 'ipd' && $approvalFlowObject->objectType == 'decision') continue;
            if($approvalFlowObject->objectType == 'deliverable' && !isset($deliverableMap[$approvalFlowObject->objectID])) continue;
            if($approvalFlowObject->objectType == 'decision' && !isset($decisionMap[$approvalFlowObject->objectID])) continue;

            $oldID = $approvalFlowObject->id;
            unset($approvalFlowObject->id);
            $approvalFlowObject->root        = $newWorkflowGroupID;
            $approvalFlowObject->relatedDate = $now;

            if($approvalFlowObject->objectType == 'deliverable')
            {
                $approvalFlowObject->objectID = $deliverableMap[$approvalFlowObject->objectID];
            }
            elseif($approvalFlowObject->objectType == 'decision')
            {
                $approvalFlowObject->objectID = $decisionMap[$approvalFlowObject->objectID];
            }

            $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($approvalFlowObject)->exec();
            $approvalFlowObjectMap[$oldID] = $this->dao->lastInsertId();
        }

        /* 复制评审检查单。 */
        $reviewcls = $this->dao->select('*')->from(TABLE_REVIEWCL)->where('workflowGroup')->eq($workflowGroupID)->fetchAll('id', false);
        foreach($reviewcls as $reviewcl)
        {
            if(!isset($approvalFlowObjectMap[$reviewcl->object])) continue;

            unset($reviewcl->id);
            unset($reviewcl->editedDate);
            unset($reviewcl->assignedDate);
            $reviewcl->workflowGroup = $newWorkflowGroupID;
            $reviewcl->object        = $approvalFlowObjectMap[$reviewcl->object];
            $this->dao->insert(TABLE_REVIEWCL)->data($reviewcl)->exec();
        }

        /* 复制检查分类。 */
        $section    = $workflowGroupID . 'CategoryList';
        $categories = $this->dao->select('*')->from(TABLE_LANG)->where('section')->eq($section)->fetchAll('id', false);
        foreach($categories as $category)
        {
            unset($category->id);
            $category->section = $newWorkflowGroupID . 'CategoryList';
            $this->dao->insert(TABLE_LANG)->data($category)->exec();
        }

        return array($processMap, $activityMap, $deliverableMap);
    }

    /**
     * 更新一个流程组。
     * Update a workflow group.
     *
     * @param  object $group
     * @param  object $oldGroup
     * @access public
     * @return array|false
     */
    public function update($group, $oldGroup)
    {
        $this->dao->update(TABLE_WORKFLOWGROUP)->data($group)
            ->check('name', 'notempty')
            ->checkIF($group->name != '', 'name', 'unique', "type = '{$oldGroup->type}' AND id != '{$oldGroup->id}'")
            ->autoCheck()
            ->where('id')->eq($oldGroup->id)
            ->exec();
        if(dao::isError()) return false;

        return common::createChanges($oldGroup, $group);
    }

    /**
     * 判断操作按钮是否可点击。
     * Determine if the operation button is clickable.
     *
     * @param  int    $groupID
     * @param  string $status    wait|pause|normal
     * @access public
     * @return bool
     */
    public function changeStatus($groupID, $status)
    {
        if(!isset($this->lang->workflowgroup->statusList[$status])) return false;
        $this->dao->update(TABLE_WORKFLOWGROUP)->set('status')->eq($status)->where('id')->eq((int)$groupID)->exec();
        return true;
    }

    /**
     * 判断操作按钮是否可点击。
     * Determine if the operation button is clickable.
     *
     * @param  object  $data
     * @param  string  $action
     * @access public
     * @return bool
     */
    public static function isClickable($data, $action)
    {
        $action = strtolower($action);

        if(isset($data->projectModel) && $data->projectModel == 'kanban' && in_array($action, array('design', 'report', 'copy'))) return false;

        if($action == 'release')    return $data->status == 'wait' || $data->status == 'pause';
        if($action == 'deactivate') return $data->status == 'normal';

        return true;
    }

    /**
     * 将一个流程设置分组专属。
     * Set a flow as exclusive for a group.
     *
     * @param  int    $flowID
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function setExclusive($flowID, $groupID)
    {
        $this->unsetExclusive($flowID, $groupID);

        $flow = $this->dao->select('*')->from(TABLE_WORKFLOW)->where('id')->eq($flowID)->andWhere('group')->eq(0)->fetch();
        if(empty($flow)) return;

        $this->insertGroupObject($flow, 'flow', $groupID);

        $fieldModules = array($flow->module);
        $subTables    = $this->dao->select('*')->from(TABLE_WORKFLOW)->where('parent')->eq($flow->module)->andWhere('group')->eq(0)->andWhere('type')->eq('table')->andWhere('vision')->eq($this->config->vision)->fetchAll('id', false);
        foreach($subTables as $table)
        {
            $fieldModules[] = $table->module;
            $this->insertGroupObject($table, 'subtable', $groupID);
        }

        $fields = $this->dao->select('*')->from(TABLE_WORKFLOWFIELD)->where('module')->in($fieldModules)->andWhere('group')->eq(0)->fetchAll('id', false);
        foreach($fields as $field) $this->insertGroupObject($field, 'flowfield', $groupID);

        $actions = $this->dao->select('*')->from(TABLE_WORKFLOWACTION)->where('module')->eq($flow->module)->andWhere('group')->eq(0)->andWhere('vision')->eq($this->config->vision)->fetchAll('id', false);
        foreach($actions as $action) $this->insertGroupObject($action, 'flowaction', $groupID);

        $labels     = $this->dao->select('*')->from(TABLE_WORKFLOWLABEL)->where('module')->eq($flow->module)->andWhere('group')->eq(0)->fetchAll('id', false);
        $labelPrivs = $this->dao->select('*')->from(TABLE_GROUPPRIV)->where('module')->eq($flow->module)->andWhere('method')->in(array_keys($labels))->fetchGroup('method', 'group');
        foreach($labels as $labelID => $label)
        {
            $newLabelID = $this->insertGroupObject($label, 'flowlabel', $groupID);
            if(isset($labelPrivs[$labelID]))
            {
                foreach($labelPrivs[$labelID] as $priv)
                {
                    $priv->method = $newLabelID;
                    $this->dao->replace(TABLE_GROUPPRIV)->data($priv, 'id')->exec();
                }
            }
        }

        $layouts = $this->dao->select('*')->from(TABLE_WORKFLOWLAYOUT)->where('module')->eq($flow->module)->andWhere('group')->eq(0)->andWhere('vision')->eq($this->config->vision)->fetchAll('id', false);
        foreach($layouts as $layout)$this->insertGroupObject($layout, 'flowlayout', $groupID);
    }

    /**
     * 删除分组专属流程。
     * Unset a flow as exclusive for a group.
     *
     * @param  int    $flowID
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function unsetExclusive($flowID, $groupID)
    {
        $flow = $this->dao->select('*')->from(TABLE_WORKFLOW)->where('id')->eq($flowID)->fetch();
        $this->dao->delete()->from(TABLE_WORKFLOW)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOW)->where('parent')->eq($flow->module)->andWhere('type')->eq('table')->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOWFIELD)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOWACTION)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOWLABEL)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOWLAYOUT)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
        $this->dao->delete()->from(TABLE_WORKFLOWUI)->where('module')->eq($flow->module)->andWhere('group')->eq($groupID)->exec();
    }

    /**
     * 插入所属分组的数据。
     * Insert data belonging to the group.
     *
     * @param  object $object
     * @param  string $objectType
     * @param  int    $groupID
     * @access public
     * @return int|false
     */
    public function insertGroupObject($object, $objectType, $groupID)
    {
        $table = '';
        if($objectType == 'flow')       $table = TABLE_WORKFLOW;
        if($objectType == 'subtable')   $table = TABLE_WORKFLOW;
        if($objectType == 'flowfield')  $table = TABLE_WORKFLOWFIELD;
        if($objectType == 'flowaction') $table = TABLE_WORKFLOWACTION;
        if($objectType == 'flowlabel')  $table = TABLE_WORKFLOWLABEL;
        if($objectType == 'flowlayout') $table = TABLE_WORKFLOWLAYOUT;
        if(empty($table)) return false;

        unset($object->id);
        if(isset($object->editedBy)) unset($object->editedBy, $object->editedDate);

        $object->group = $groupID;
        if(isset($object->createdBy))   $object->createdBy = $this->app->user->account;
        if(isset($object->createdDate)) $object->createdDate = helper::now();
        if($objectType == 'subtable'  && $object->role == 'custom') $object->role = 'quote';
        if($objectType == 'flowfield' && $object->role == 'custom') $object->role = 'quote';

        $this->dao->insert($table)->data($object)->exec();
        return $this->dao->lastInsertId();
    }

    /**
     * 根据对象获取对象绑定的工作流模板ID.
     * Get the workflow group ID of the object.
     *
     * @param  string $moduleName
     * @param  object $object
     * @access public
     * @return int
     */
    public function getGroupIDByData($moduleName, $object)
    {
        if(empty($object) || !isset($object->id)) return $this->getGroupIDBySession($moduleName);

        $flow    = $this->loadModel('workflow')->getByModule($moduleName);
        $belong  = $flow ? $flow->belong : '';
        $groupID = 0;
        if($moduleName == 'product')
        {
            $groupID = $object->workflowGroup;
        }
        elseif($moduleName == 'project')
        {
            $groupID = $object->workflowGroup;
        }
        elseif(in_array($moduleName, $this->config->workflowgroup->modules['product']) || $belong == 'product')
        {
            $product = $this->dao->select('id,shadow,workflowGroup')->from(TABLE_PRODUCT)->where('id')->eq($object->product)->fetch();
            if($product)
            {
                $groupID = $product->workflowGroup;
                if($product->shadow && in_array($moduleName, $this->config->workflowgroup->modules['project']['project']))
                {
                    $projectID = $this->dao->select('t1.project')->from(TABLE_PROJECTPRODUCT)->alias('t1')
                        ->leftJoin(TABLE_PROJECT)->alias('t2')->on('t1.project=t2.id')
                        ->where('t1.product')->eq($product->id)
                        ->andWhere('t2.type')->eq('project')
                        ->fetch('project');
                    $groupID = $this->dao->select('workflowGroup')->from(TABLE_PROJECT)->where('id')->eq($projectID)->fetch('workflowGroup');
                }
            }
        }
        elseif(in_array($moduleName, $this->config->workflowgroup->modules['project']['product']) || $belong == 'project' || strpos(',cm,projectchange,', ",{$moduleName},") !== false)
        {
            $groupID = isset($object->project) ? $this->dao->select('workflowGroup')->from(TABLE_PROJECT)->where('id')->eq($object->project)->fetch('workflowGroup') : 0;
        }
        elseif($belong == 'execution')
        {
            $projectID = $this->dao->select('project')->from(TABLE_EXECUTION)->where('id')->eq($object->execution)->fetch('project');
            $groupID   = $this->dao->select('workflowGroup')->from(TABLE_PROJECT)->where('id')->eq($projectID)->fetch('workflowGroup');
        }

        if(empty($groupID)) return 0;

        $group = $this->getByID((int)$groupID);
        return (empty($group) || $group->main) ? 0 : $groupID;
    }

    /**
     * 根据Session获取对象绑定的工作流模板ID.
     * Get the workflow group ID of the object by session.
     *
     * @param  string $moduleName
     * @param  bool   $convertMain
     * @access public
     * @return int
     */
    public function getGroupIDBySession($moduleName = '', $convertMain = true)
    {
        $result = $this->getObjectAndTypeBySession($moduleName);
        if(empty($result)) return 0;

        $object  = $result['data'];
        $groupID = $object ? (int)zget($object, 'workflowGroup', 0) : 0;
        if(empty($groupID)) return 0;

        $group = $this->getByID($groupID);

        /* 如果模板停用了，则取默认模板ID。*/
        if($group && $group->status != 'normal')
        {
            if($result['type'] == 'product')
            {
                $groupID = $this->dao->select('id')->from(TABLE_WORKFLOWGROUP)->where('code')->eq('productproject')->andWhere('main')->eq('1')->fetch('id');
            }
            elseif($result['type'] == 'project')
            {
                $projectType = $object->hasProduct ? 'product' : 'project';
                if($object->model == 'ipd')
                {
                    $code = strtolower($object->category) . $projectType; // ipdproduct|tpdproduct|cbbproduct|cpdproduct|cpdproject
                }
                else
                {
                    $code = $object->type . $projectType; // waterfallproduct|waterfallproject|scrumproduct|scrumproject|agileplusproduct|agileplusproject|kanbanproduct|kanbanproject
                }

                $groupID = $this->dao->select('id')->from(TABLE_WORKFLOWGROUP)->where('code')->eq($code)->andWhere('main')->eq('1')->fetch('id');
            }
        }

        if(empty($group)) return 0;
        if($convertMain && $group->main) return 0;
        return $groupID;
    }

    /**
     * 根据Session获取对象.
     * Get object and type by session.
     *
     * @param  string $moduleName
     * @access public
     * @return array
     */
    public function getObjectAndTypeBySession($moduleName = '')
    {
        $tab       = $this->app->tab;
        $productID = 0;
        $projectID = 0;
        if(empty($moduleName)) $moduleName = $this->app->rawModule;
        if($moduleName == 'projectrelease') $moduleName = 'release';

        $objectType = '';
        if($tab == 'product')   $objectType = 'product';
        if($tab == 'project')   $objectType = 'project';
        if($tab == 'qa')        $objectType = 'product';
        if($tab == 'execution') $objectType = 'execution';
        if($tab == 'feedback')
        {
            $objectType = 'product';
            if($moduleName == 'feedback') $objectType = 'feedbackProduct';
            if($moduleName == 'ticket')   $objectType = 'ticketProduct';
        }

        $navGroup = zget($this->lang->navGroup, $moduleName);
        if(($navGroup == 'product' || $navGroup == 'qa') && empty($productID)) $objectType = 'product';
        if($tab == 'project' && $moduleName == 'release')                      $objectType = 'product';
        if($tab == 'feedback' && $moduleName == 'task')                        $objectType = 'execution';
        if($moduleName == 'execution' && $this->app->methodName == 'create')   $objectType = 'project';

        $flow = $this->loadModel('workflow')->getByModule($moduleName);
        if($flow && $flow->buildin == '0' && !empty($flow->belong))
        {
            if($flow->belong == 'product')   $objectType = 'product';
            if($flow->belong == 'project')   $objectType = 'project';
            if($flow->belong == 'execution') $objectType = 'execution';
        }

        if(empty($objectType)) return array();
        if($tab == 'execution' && $moduleName == 'execution' && $this->app->methodName == 'batchedit') return array();

        $objectID = (int)$this->session->{$objectType};
        if(in_array($objectType, array('feedbackProduct', 'ticketProduct'))) $objectType = 'product';
        if($objectType == 'execution')
        {
            $objectType = 'project';
            $execution  = $this->loadModel('execution')->fetchByID($objectID);
            if($execution) $objectID = $execution->project;
        }

        $object = null;
        if($objectType == 'product' && $objectID)
        {
            $object = $this->loadModel('product')->fetchById($objectID);
            if($object && $object->shadow && in_array($moduleName, $this->config->workflowgroup->modules['project']['project']))
            {
                $object     = null;
                $objectType = 'project';
                $objectID   = $this->dao->select('t1.project')->from(TABLE_PROJECTPRODUCT)->alias('t1')
                    ->leftJoin(TABLE_PROJECT)->alias('t2')->on('t1.project=t2.id')
                    ->where('t1.product')->eq($objectID)
                    ->andWhere('t2.type')->eq('project')
                    ->fetch('project');
            }
        }
        if($objectType == 'project' && $objectID) $object = $this->loadModel('project')->fetchById($objectID);

        if(empty($object)) return array();
        return array('data' => $object, 'type' => $projectID ? 'project' : 'product');
    }

    /**
     * 根据对象ID获取对象绑定的工作流模板ID.
     * Get the workflow group ID of the object.
     *
     * @param  string $moduleName
     * @param  object $object
     * @access public
     * @return int
     */
    public function getGroupIDByDataID($module, $dataID = 0)
    {
        if(empty($dataID)) return $this->getGroupIDBySession($module);
        $flow = $this->loadModel('workflow')->getByModule($module);
        if(empty($flow)) return 0;

        $data = $this->loadModel('flow')->getDataByID($flow, $dataID);
        return $this->getGroupIDByData($module, $data);
    }

    /**
     * 更新 disabledModules 字段
     * Update disabledModules field.
     *
     * @param  string $module
     * @param  string $action  add|remove
     * @param  string $type    single|custom|all
     * @access public
     * @return void
     */
    public function updateDisabledModules($module, $action = 'add', $type = 'all')
    {
        $set       = "disabledModules = CONCAT(disabledModules, ',', '{$module}')";
        $condition = "CONCAT(',', disabledModules, ',') NOT LIKE '%,{$module},%'";
        if($action == 'remove')
        {
            $set       = "disabledModules = REPLACE(disabledModules, ',{$module}', '')";
            $condition = "CONCAT(',', disabledModules, ',') LIKE '%,{$module},%'";
        }

        $this->dao->update(TABLE_WORKFLOWGROUP)->set($set)->where($condition)
             ->beginIF($type == 'single')->andWhere('code')->ne('')->fi()
             ->beginIF($type == 'custom')->andWhere('code')->eq('')->fi()
             ->exec();
        if($action == 'add') $this->dao->update(TABLE_WORKFLOWGROUP)->set("disabledModules")->eq(",{$module}")->where("disabledModules is null")->exec();
    }

    /**
     * 追加内置标签
     * Append buildin label
     *
     * @param  array  $pairs
     * @access public
     * @return array
     */
    public function appendBuildinLabel($pairs)
    {
        $groupItems = array();
        $pinyins    = common::convert2Pinyin($pairs);
        $buildins   = $this->dao->select('id')->from(TABLE_WORKFLOWGROUP)->where('main')->eq('1')->andWhere('id')->in(array_keys($pairs))->fetchPairs('id', 'id');
        foreach($pairs as $groupID => $groupName)
        {
            $groupItems[$groupID] = array('value' => $groupID, 'text' => $groupName, 'keys' => $groupID . $groupName . zget($pinyins, $groupID, ''));
            if(isset($buildins[$groupID])) $groupItems[$groupID]['content'] = array('html' => "<div class='flex clip'>{$groupName}</div><label class='label bg-primary-50 text-primary ml-1 flex-none'>{$this->lang->workflowgroup->workflow->buildin}</label>", 'class' => 'w-full flex nowrap');
        }

        return array_values($groupItems);
    }

    /**
     * 检查流程否启用某个功能
     * Check if the workflow group has a feature
     *
     * @param  int         $groupID
     * @param  string      $feature
     * @param  object|null $group
     * @access public
     * @return bool
     */
    public function hasFeature($groupID, $feature, $group = null)
    {
        if(!helper::hasFeature("project_{$feature}")) return false; // 如果总开关关闭，直接返回false。

        if(!$group) $group = $this->fetchByID($groupID);
        if(!isset($group->disabledFeatures)) return false;

        return strpos(",$group->disabledFeatures,", ",{$feature},") === false;
    }
}

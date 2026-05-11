<?php
/**
 * Get the task kanban's datas by conditions.
 *
 * @param  string  $type
 * @param  int     $objectID
 * @param  string  $subStatus
 * @param  string  $begin
 * @param  string  $end
 * @param  strign  $taskName
 * @access public
 * @return void
 */
public function getTaskKanbanData($type, $objectID, $subStatus, $begin, $end, $taskName)
{
    $kanbanData = array();
    list($tasks, $users, $multiTasks) = $this->getTasks($type, $objectID, $subStatus, $begin, $end, false, $taskName);
    if(empty($users) or empty($tasks)) return $kanbanData;

    $taskTeams = $this->dao->select('*')->from(TABLE_TASKTEAM)
        ->where('task')->in(array_keys($multiTasks))
        ->andWhere('account')->in(array_keys($users))
        ->fetchGroup('task', 'account');

    if(!isset($taskTeams)) $taskTeams = array();

    $taskGroup            = array();
    $today                = helper::today();
    $cardOrder            = 1;
    $hasTaskSubStatusList = array();
    foreach($tasks as $task)
    {
        if(empty($task->assignedTo) and $task->mode != 'multi') continue;

        $members = zget($taskTeams, $task->id, array());
        if($task->mode and empty($members)) continue;

        /* Compute task progress. */
        $task->progress = 0;
        if($task->mode != 'multi')
        {
            if($task->consumed == 0 and $task->left == 0)
            {
                $task->progress = 0;
            }
            elseif($task->consumed != 0 and $task->left == 0)
            {
                $task->progress = 100;
            }
            else
            {
                $task->progress = round($task->consumed / ($task->consumed + $task->left), 2) * 100;
            }
        }

        /* Compute task delay. */
        $delay = $task->status != 'done' ? helper::diffDate($today, $task->deadline) : helper::diffDate(substr($task->finishedDate, 0, 10), $task->deadline);

        $cardData = array();
        $cardData['id']             = $task->id;
        $cardData['name']           = $task->name;
        $cardData['order']          = $cardOrder;
        $cardData['pri']            = $task->pri;
        $cardData['date']           = $task->status != 'done' ? $task->deadline : $task->finishedDate;
        $cardData['hours']          = $task->status != 'wait' ? number_format($task->left, 2) : number_format($task->estimate, 2);
        $cardData['delay']          = $delay > 0 ? true : false;
        $cardData['assignedTo']     = $task->assignedTo;
        $cardData['assignedToName'] = zget($users, $task->assignedTo);
        $cardData['progress']       = (string)$task->progress;
        $cardData['status']         = $task->status;
        $cardData['subStatus']      = $task->subStatus;
        $cardData['neddDiscuss']    = isset($task->NeddDiscuss) ? $task->NeddDiscuss : '';

        $colType = $this->getColTypeByTaskID($task->id);
        if(!empty($members))
        {
            foreach($members as $member)
            {
                if($task->mode == 'linear' and $member->account != $task->assignedTo) continue;
                if($task->mode == 'multi')
                {
                    if($member->consumed == 0 and $member->left == 0)
                    {
                        $member->progress = 0;
                    }
                    elseif($member->consumed != 0 and $member->left == 0)
                    {
                        $member->progress = 100;
                    }
                    else
                    {
                        $member->progress = round($member->consumed / ($member->consumed + $member->left), 2) * 100;
                    }
                    $cardData['progress']       = $member->progress;
                    $cardData['hours']          = $member->status != 'wait' ? number_format($member->left, 2) : number_format($member->estimate, 2);
                    $cardData['assignedTo']     = $member->account;
                    $cardData['assignedToName'] = zget($users, $member->account);
                    $cardData['status']         = $member->status;

                    $colType = $this->getColTypeByTaskID($member->task);
                }

                $taskGroup[$member->account][$colType][$task->id] = $cardData;

                $cardData['order'] = $cardOrder;
                $cardOrder ++;
            }
        }
        else
        {
            $taskGroup[$task->assignedTo][$colType][$task->id] = $cardData;
            $cardOrder ++;
        }

        /* Mark sub status those have task. */
        $hasTaskSubStatusList[$colType] = 1;
    }

    /* Set lane. */
    $laneColor      = 0;
    $order          = 1;
    $statusRelation = $this->getTaskStatusRelation();
    $allTaskStatus  = $this->getAllTaskStatus();
    foreach($users as $account => $realname)
    {
        if(empty($account)) continue;
        $laneData['id']              = $account;
        $laneData['name']            = $realname;
        $laneData['order']           = $order;
        $laneData['color']           = $this->config->kanban->laneColorList[$laneColor];
        $laneData['type']            = $type;
        $laneData['defaultCardType'] = 'task';

        $order     += 1;
        $laneColor += 1;
        if($laneColor == count($this->config->kanban->laneColorList)) $laneColor = 0;

        /* Set column. */
        $colID       = 1;
        $cardGroup   = zget($taskGroup, $account, array());
        $isValidLane = false;
        foreach($allTaskStatus as $colType => $name)
        {
            if($colType == 'closed') continue;
            if(strpos($colType, 'noSubStatus') !== false and !isset($hasTaskSubStatusList[$colType])) continue;
            if(!$this->config->kanban->showHiddenCol)
            {
                if(in_array($colType, array('pause', 'canceled')) or (isset($statusRelation[$colType]['parent']) and in_array($statusRelation[$colType]['parent'], array('pause', 'canceled')))) continue;
            }

            $columnData[$colType]['id']         = $colID;
            $columnData[$colType]['type']       = $colType;
            $columnData[$colType]['color']      = '#333';
            $columnData[$colType]['name']       = $name;
            $columnData[$colType]['limit']      = '-1';
            $columnData[$colType]['laneType']   = $type;
            $columnData[$colType]['asParent']   = isset($statusRelation['hasSubStatus'][$colType]) ? true : false;

            if($colType == 'develop') $columnData[$colType]['asParent'] = true;

            $parentColumn = '';
            if(isset($statusRelation[$colType]))
            {
                $parentColumn = $statusRelation[$colType]['parent'];
            }
            else
            {
                if(in_array($colType, array('developing', 'developed'))) $parentColumn = 'develop';
                if(in_array($colType, array('testing', 'tested')))       $parentColumn = 'test';
            }
            $columnData[$colType]['parentType'] = $parentColumn;

            $cards = zget($cardGroup, $colType, array());
            $laneData['cards'][$colType] = array_values($cards);
            if(array_values($cards)) $isValidLane = true;

            $colID ++;
        }
        unset($columnData['hasSubStatus']);

        $kanbanData['id']              = $type;
        $kanbanData['columns']         = array_values($columnData);
        $kanbanData['defaultCardType'] = 'task';

        if($isValidLane) $kanbanData['lanes'][] = $laneData;
    }

    return $kanbanData;
}

/**
 * Get tasks by conditions.
 *
 * @param  string  $type
 * @param  int     $objectID
 * @param  string  $subStatus
 * @param  string  $begin
 * @param  string  $end
 * @param  bool    $isExport
 * @param  string  $taskName
 * @access public
 * @return array
 */
public function getTasks($type, $objectID, $subStatus, $begin, $end, $isExport, $taskName)
{
    $accounts      = array();
    $projectIdList = array();
    $channel       = array();

    /* Get user data. */
    if(in_array($type, array('program', 'project')))
    {
        $objectID     = explode(',', $objectID);
        $parentIdList = $objectID;
        $isAll        = in_array('all', $objectID);
        if($type == 'program' and empty($objectID)) $parentIdList = $this->app->user->view->programs;

        if($type == 'program' and count($objectID) == 1 and $objectID[0] == 'null')
        {
            $projectIdList = array();
        }
        else
        {
            $projectIdList = $this->dao->select('id')->from(TABLE_PROJECT)
                ->where('deleted')->eq(0)
                ->andWhere('status')->ne('closed')
                ->andWhere('type')->eq('project')
                ->andWhere('id')->in($this->app->user->view->projects)
                ->beginIF($type == 'program' and !$isAll)->andWhere('parent')->in($parentIdList)->fi()
                ->beginIF($type == 'project' and !empty($objectID) and !$isAll)->andWhere('id')->in($objectID)->fi()
                ->fetchPairs();
        }

        $accounts = $this->dao->select('account')->from(TABLE_TEAM)
            ->where('type')->eq('project')
            ->andWhere('root')->in($projectIdList)
            ->fetchPairs();

        if(empty($accounts)) return array(array(), array(), array());
        $users = $this->loadModel('user')->getPairs('noclosed|noletter', '', 0, $accounts);
    }
    elseif($type == 'dept')
    {
        /* Set $objectID for default to avoid the 0 be filtered. */
        $objectID = (!empty($objectID)) ? explode(',', $objectID) : array($objectID);
        $users    = $this->loadModel('dept')->getAllDeptUserPairs($objectID);
    }
    elseif($type == 'user')
    {
        $accounts = !empty($objectID) ? explode(',', $objectID) : array();
        $users    = array();
        if(strpos($objectID, "allMetlifeUser") !== false)
        {
            $users = $this->loadModel('user')->getPairs('noclosed|noletter');
        }
        else
        {
            $users    = $this->loadModel('user')->getPairs('noclosed|noletter', '', 0, $accounts);
        }
    }
    elseif($type == 'channel')
    {
        $channel = explode(',', $objectID);
        $users   = $this->loadModel('user')->getPairs('noclosed|noletter', '', 0);
    }

    if(empty($users)) return !$isExport ? array(array(), array(), array()) : array();
    $users = $this->filterNoActiveUser($users);
    /* Get normal task data. */
    $normalTasks = $this->dao->select('*')->from(TABLE_TASK)
        ->where('deleted')->eq('0')
        ->andWhere('status')->ne('closed')
        ->andWhere('assignedTo')->in(array_keys($users))
        ->andWhere('assignedTo')->ne('')
        ->andWhere('parent')->ne('-1')
        ->andWhere('mode')->eq('')
        ->beginIF(!empty($taskName))->andWhere('name')->like("%$taskName%")
        ->beginIF(!empty($subStatus))->andWhere('subStatus')->in($subStatus)
        ->beginIF(in_array($type, array('program', 'project')))->andWhere('project')->in($projectIdList)->fi()
        ->beginIF(!$this->config->kanban->showHiddenCol)->andWhere('status')->notIN('pause,cancel')->fi()
        ->beginIF($type == 'channel' and !in_array('all', $channel))->andWhere('channel')->in($channel)->fi()
        ->andWhere('((estStarted')->between($begin, $end)
        ->markRight(1)
        ->orWhere('(deadline')->between($begin, $end)
        ->markRight(1)
        ->orWhere('(status')->in('wait,doing,pause')
        ->andWhere('deadline')->lt($begin)
        ->andWhere('deadline')->ge('1970-01-01')
        ->markRight(1)
        ->orWhere('(estStarted')->lt($begin)
        ->andWhere('deadline')->gt($end)
        ->andWhere('estStarted')->ge('1970-01-01')
        ->markRight(2)
        ->fetchAll('id');

    $accountMulitiTaskIdList = $this->dao->select('task')->from(TABLE_TASKTEAM)->where('account')->in(array_keys($users))->fetchPairs();

    /* Get multiple task data. */
    $multiTasks = $this->dao->select('*')->from(TABLE_TASK)
        ->where('deleted')->eq('0')
        ->andWhere('status')->ne('closed')
        ->andWhere('id')->in($accountMulitiTaskIdList)
        ->beginIF(in_array($type, array('program', 'project')))->andWhere('project')->in($projectIdList)->fi()
        ->beginIF($type == 'channel' and !in_array('all', $channel))->andWhere('channel')->in($channel)->fi()
        ->beginIF(!empty($subStatus))->andWhere('subStatus')->in($subStatus)
        ->andWhere('(mode')->eq('multi')
        ->orwhere('(mode')->eq('linear')
        ->andWhere('assignedTo')->in(array_keys($users))
        ->markRight(2)
        ->beginIF(!$this->config->kanban->showHiddenCol)->andWhere('status')->notIN('pause,cancel')->fi()
        ->andWhere('((estStarted')->between($begin, $end)
        ->markRight(1)
        ->orWhere('(deadline')->between($begin, $end)
        ->markRight(1)
        ->orWhere('(status')->in('wait,doing,pause')
        ->andWhere('deadline')->lt($begin)
        ->andWhere('deadline')->ge('1970-01-01')
        ->markRight(1)
        ->orWhere('(estStarted')->lt($begin)
        ->andWhere('deadline')->gt($end)
        ->andWhere('estStarted')->ge('1970-01-01')
        ->markRight(2)
        ->fetchAll('id');

    $tasks = $normalTasks + $multiTasks;

    return !$isExport ? array($tasks, $users, $multiTasks) : $tasks;
}

/**
 * Set the task that need discuss.
 *
 * @param  int    $taskId
 * @access public
 * @return array
 */
public function changeTaskNeedDiscuss($taskId)
{
    $task = $this->dao->select('NeddDiscuss')->from(TABLE_TASK)
        ->where('deleted')->eq('0')
        ->andWhere('id')->eq($taskId)
        ->fetch();
    if($task->NeddDiscuss == 2) $changeNeddDiscuss = 1;
    if($task->NeddDiscuss == 1) $changeNeddDiscuss = 2;
    $this->dao->update(TABLE_TASK)->set('neddDiscuss')->eq($changeNeddDiscuss)->where('id')->eq($taskId)->exec();
    return $changeNeddDiscuss;
}

/**
 * Get the workflow field name.
 *
 * @param  string  $moduelName
 * @param  string  $field
 * @access public
 * @return object
 */
public function getWorkFlowFieldName($moduelName, $field)
{
    return $this->dao->select('name')->from(TABLE_WORKFLOWFIELD)
        ->where('module')->eq($moduelName)
        ->andWhere('field')->eq($field)
        ->fetch('name');
}

/**
 * Get the workflow field options.
 *
 * @param  string  $module
 * @param  string  $field
 * @param  string  $controllerType
 * @access public
 * @return void
 */
public function getWorkFlowFieldOptions($module, $field, $controllerType)
{
    $field = $this->dao->select('*')->from(TABLE_WORKFLOWFIELD)
        ->where('module')->eq($module)
        ->andWhere('field')->eq($field)
        ->fetch();

    switch ($controllerType)
    {
        case 'select':
            return json_decode($field->options, true);
        default:
            return array();
    }
}

/**
 * Get the workflow field value.
 *
 * @param  string  $moduleName
 * @param  string  $field
 * @param  object  $object
 * @access public
 * @return string
 */
public function getWorkFlowFieldValue($moduleName, $field, $object)
{
    $field = $this->dao->select('*')->from(TABLE_WORKFLOWFIELD)
        ->where('module')->eq($moduleName)
        ->andWhere('field')->eq($field)
        ->fetch();

    if($field->control == 'select') return zget(json_decode($field->options), $object->{$field->field}, $object->{$field->field});

    if($field->control == 'checkbox' or $field->control == 'multi-select')
    {
        $content = '';
        $values  = json_decode($object->{$field->field}, true);
        if(empty($values)) $values = explode(',', str_replace(' ', '', $object->{$field->field}));
        if(!is_array($values)) $values = array($values);
        foreach($values as $value) $content .= ' ' . zget($field->options, $value, $value);

        return $content;
    }

    return '';
}

/**
 * Get the task status and subStatus relation.
 *
 * @access public
 * @return array
 */
public function getTaskStatusRelation()
{
    $statusRelationMap = array();
    $statusRelationMap['hasSubStatus'] = array();

    $statusRelation = $this->dao->select('options')->from(TABLE_WORKFLOWFIELD)
        ->where('module')->eq('task')
        ->andWhere('field')->eq('subStatus')
        ->fetchAll();
    $statusRelation = json_decode($statusRelation[0]->options, true);
    foreach($statusRelation as $statusKey => $options)
    {
        if($statusKey == 'closed') continue;
        if($statusKey == 'cancel') $statusKey = 'canceled';
        if($statusKey == 'doing')  $statusKey = 'developing';
        if($statusKey == 'done')   $statusKey = 'developed';
        if(!empty($options)) $statusRelationMap['hasSubStatus'][$statusKey] = $statusKey;
        foreach($options['options'] as $subStatusKey => $subStatusName)
        {
            $statusRelationMap[$subStatusKey] = array();
            $statusRelationMap[$subStatusKey]['parent'] = $statusKey;
            $statusRelationMap[$subStatusKey]['name']   = $subStatusName;
        }

        /* Append the no subStatus column. */
        $statusRelationMap["$statusKey-noSubStatus"]['parent'] = $statusKey;
        $statusRelationMap["$statusKey-noSubStatus"]['name']   = $this->lang->taskkanban->noSubStatus;
    }

    return $statusRelationMap;
}

/**
 * Get the all status of task.
 *
 * @access public
 * @return string
 */
public function getAllTaskStatus()
{
    $status    = $this->lang->kanban->taskColumn;
    $subStatus = $this->getTaskStatusRelation();

    foreach($subStatus as $subStatusKey => $statusKey)
    {
        if($subStatusKey == 'hasSubStatus') continue;
        $status += array($subStatusKey => $statusKey['name']);
    }

    return $status;
}

/**
 * Get the column type by task id.
 *
 * @param  int    $taskID
 * @access public
 * @return string
 */
public function getColTypeByTaskID($taskID)
{
    $task               = $this->loadModel('task')->getByID($taskID);
    $taskStatusRelation = $this->getTaskStatusRelation();
    $taskStatus         = $task->status;

    if($taskStatus == 'cancel') $taskStatus = 'canceled';
    if($taskStatus == 'doing')  $taskStatus = 'developing';
    if($taskStatus == 'done')   $taskStatus = 'developed';
    if(!isset($taskStatusRelation['hasSubStatus'][$taskStatus])) return $taskStatus;
    if(isset($taskStatusRelation[$task->subStatus])) return $task->subStatus;

    return "$taskStatus-noSubStatus";
}

/**
 * Filter the no active user.
 *
 * @param  array    $users
 * @access public
 * @return array
 */
public function filterNoActiveUser($users)
{
    $activeUsers = $this->dao->select('account, visits')->from(TABLE_USER)
        ->where('account')->in(array_keys($users))
        ->andWhere('visits')->gt(0)
        ->fetchPairs();

    if(empty($activeUsers)) return array();
    foreach($users as $account => $realname)
    {
        if(!isset($activeUsers[$account])) unset($users[$account]);
    }

    return $users;
}

/**
 * Get all sub status.
 *
 * @access public
 * @return array
 */
public function getAllSubStatus()
{
    $allSubStatus = array();
    $subStatus    = $this->dao->select('options')->from(TABLE_WORKFLOWFIELD)
        ->where('module')->eq('task')
        ->andWhere('field')->eq('subStatus')
        ->fetch('options');

    $subStatus = json_decode($subStatus, true);
    foreach($subStatus as $statusKey => $options)
    {
        $allSubStatus = array_merge($allSubStatus, $options['options']);
    }

    return $allSubStatus;
}

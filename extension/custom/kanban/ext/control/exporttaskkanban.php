<?php
helper::importControl('kanban');
class myKanban extends kanban
{
    public function exportTaskKanban($type = 'program', $objectID = '', $begin = '', $end = '', $taskName = '')
    {
        $this->loadModel('task');
        $allExportFields = $this->config->task->exportFields;
        if($_POST)
        {
            $this->loadModel('file');
            $this->app->loadLang('user');
            $this->app->loadLang('project');
            $this->app->loadLang('execution');
            $taskLang    = $this->lang->task;
            $userLang    = $this->lang->user;
            $projectLang = $this->lang->project;

            /* Create field lists. */
            $fields       = $this->post->exportFields ? $this->post->exportFields : explode(',', $allExportFields);
            $appendFields = array();
            /* Append export Fields. */
            $appendFields[] = 'program';
            $appendFields[] = 'project';
            $appendFields[] = 'dept';
            $appendFields[] = 'assignedTo';
            $appendFields[] = 'channel';

            foreach($fields as $key => $fieldName)
            {
                if(in_array($fieldName, $appendFields)) continue;
                $fieldName = trim($fieldName);
                $fields[$fieldName] = isset($taskLang->$fieldName) ? $taskLang->$fieldName : $fieldName;
                if($fieldName == 'id' && !empty($appendFields))
                {
                    foreach($appendFields as $field)
                    {
                        $field = trim($field);
                        $fields[$field] = isset($taskLang->$field) ? $taskLang->$field : $field;
                        if($fields[$field] == $field && isset($userLang->$field))
                        {
                            $fields[$field] = $userLang->$field;
                            continue;
                        }
                        if($field == 'program')
                        {
                            $fields[$field] = $projectLang->parent;
                            continue;
                        }
                        if(in_array($field, array('channel'))) $fields[$field] = $this->kanban->getWorkFlowFieldName('task', $field);
                    }
                }
                unset($fields[$key]);
            }

            if($begin) $begin = date(DT_DATE1, strtotime($begin));
            if($end)   $end   = date(DT_DATE1, strtotime($end));

            /* Get tasks. */
            $tasks = $this->kanban->getTasks($type, $objectID, [],$begin, $end, true, $taskName);

            /* Get users. */
            $users = $this->loadModel('user')->getPairs('noletter');

            /* Get executions. */
            $executions = array();
            $executions = array_column($tasks, 'execution');
            $executions = array_unique($executions);
            $executions = $this->dao->select('id,name')->from(TABLE_EXECUTION)->where('id')->in($executions)->andWhere('type')->notin('project', 'program')->fetchPairs();

            /* Get projects. */
            $projects = array();
            $projects = array_column($tasks, 'project');
            $projects = array_unique($projects);
            $projects = $this->dao->select('id,name')->from(TABLE_PROJECT)->where('id')->in($projects)->andWhere('type')->eq('project')->fetchPairs();

            /* Get programs. */
            $projectPrograms = array();
            $programs        = array();
            $projectPrograms = $this->dao->select('id,parent')->from(TABLE_PROJECT)->where('id')->in(array_keys($projects))->andWhere('type')->eq('project')->fetchPairs();
            $programs        = $this->dao->select('id,name')->from(TABLE_PROJECT)->where('id')->in($projectPrograms)->andWhere('type')->eq('program')->fetchPairs();

            /* Get depts. */
            $userDepts = array();
            $depts     = array();
            $userDepts = $this->dao->select('account,dept')->from(TABLE_USER)->fetchPairs();
            $depts     = $this->loadModel('dept')->getOptionMenu();

            /* Get related objects id lists. */
            $relatedStoryIdList  = array();
            foreach($tasks as $task)
            {
                $relatedStoryIdList[$task->story] = $task->story;
                $relatedBugIdList[$task->fromBug] = $task->fromBug;

                /* Replace the workflow field key with value. */
                $task->channel = $this->kanban->getWorkFlowFieldValue('task', 'channel', $task);
            }

            /* Get team for multiple task. */
            $taskTeam  = $this->dao->select('*')->from(TABLE_TASKTEAM)->where('task')->in(array_keys($tasks))->fetchGroup('task');
            $teamUsers = $this->dao->select('*')->from(TABLE_TASKTEAM)->where('task')->in(array_keys($tasks))->fetchGroup('task', 'account');

            /* Process multiple task info. */
            if(!empty($taskTeam))
            {
                foreach($taskTeam as $taskID => $team)
                {
                    $consumed = 0;
                    $left     = 0;

                    $tasks[$taskID]->team     = $team;
                    $tasks[$taskID]->estimate = '';
                    $tasks[$taskID]->left     = '';
                    $tasks[$taskID]->consumed = '';
                    $tasks[$taskID]->dept     = '';
                    if($tasks[$taskID]->mode == 'multi') $tasks[$taskID]->assignedTo = '';

                    foreach($team as $userInfo)
                    {
                        $consumed += $userInfo->consumed;
                        $left     += $userInfo->left;

                        $tasks[$taskID]->estimate   .= zget($users, $userInfo->account) . ':' . $userInfo->estimate . "\n";
                        $tasks[$taskID]->left       .= zget($users, $userInfo->account) . ':' . $userInfo->left . "\n";
                        $tasks[$taskID]->consumed   .= zget($users, $userInfo->account) . ':' . $userInfo->consumed . "\n";


                        if($tasks[$taskID]->mode != 'multi') continue;;

                        if($type == 'program' || $type == 'project' || $objectID == 'all'
                            || ($type == 'dept' && isset($teamUsers[$taskID]) && isset($teamUsers[$taskID][$userInfo->account]) && $objectID == $userDepts[$userInfo->account])
                            || ($type == 'user' && $objectID == $userInfo->account))
                        {
                            $tasks[$taskID]->assignedTo .= ',' . zget($users, $userInfo->account);
                            $tasks[$taskID]->dept       .= ',' . zget($depts, zget($userDepts, $userInfo->account, ''));
                        }
                    }
                    $tasks[$taskID]->assignedTo = trim($tasks[$taskID]->assignedTo, ',');
                    $tasks[$taskID]->dept       = trim($tasks[$taskID]->dept, ',');

                    $tasks[$taskID]->progress = 0;
                    if($consumed == 0 and $left == 0)
                    {
                        $tasks[$taskID]->progress = 0;
                    }
                    elseif($consumed != 0 and $left == 0)
                    {
                        $tasks[$taskID]->progress = 100;
                    }
                    else
                    {
                        $tasks[$taskID]->progress = round($consumed / ($consumed + $left), 2) * 100;
                    }
                }
            }

            /* Get related objects title or names. */
            $relatedStories = $this->dao->select('id,title')->from(TABLE_STORY)->where('id')->in($relatedStoryIdList)->fetchPairs();
            $relatedFiles   = $this->dao->select('id, objectID, pathname, title')->from(TABLE_FILE)->where('objectType')->eq('task')->andWhere('objectID')->in(@array_keys($tasks))->andWhere('extra')->ne('editor')->fetchGroup('objectID');
            $relatedModules = $this->loadModel('tree')->getAllModulePairs('task');

            if($tasks)
            {
                $children = array();
                foreach($tasks as $task)
                {
                    if($task->parent > 0 and isset($tasks[$task->parent]))
                    {
                        $children[$task->parent][$task->id] = $task;
                        unset($tasks[$task->id]);
                    }
                }
                if(!empty($children))
                {
                    $position = 0;
                    foreach($tasks as $task)
                    {
                        $position ++;
                        if(isset($children[$task->id]))
                        {
                            array_splice($tasks, $position, 0, $children[$task->id]);
                            $position += count($children[$task->id]);
                        }
                    }
                }
            }

            $bugs = $this->loadModel('bug')->getByList($relatedBugIdList);
            foreach($tasks as $task)
            {
                if($this->post->fileType == 'csv')
                {
                    $task->desc = htmlspecialchars_decode($task->desc);
                    $task->desc = str_replace("<br />", "\n", $task->desc);
                    $task->desc = str_replace('"', '""', $task->desc);
                    $task->desc = str_replace('&nbsp;', ' ', $task->desc);
                }

                /* Compute task progress. */
                if(empty($task->mode))
                {
                    $task->progress = 0;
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
                $task->progress .= '%';

                /* fill some field with useful value. */
                $task->story = isset($relatedStories[$task->story]) ? $relatedStories[$task->story] . "(#$task->story)" : '';

                $task->fromBug = empty($task->fromBug) ? '' : "#$task->fromBug " . $bugs[$task->fromBug]->title;

                /* 设置所属项目集 所属项目 所属部门。 */
                if(isset($projectPrograms[$task->project]))           $task->program      = $programs[$projectPrograms[$task->project]];
                if(isset($projects[$task->project]))                  $task->project      = $projects[$task->project] . "(#$task->project)";
                if(isset($userDepts[$task->assignedTo]))              $task->dept         = $depts[$userDepts[$task->assignedTo]];

                if(isset($executions[$task->execution]))              $task->execution    = $executions[$task->execution] . "(#$task->execution)";
                if(isset($taskLang->typeList[$task->type]))           $task->type         = $taskLang->typeList[$task->type];
                if(isset($taskLang->priList[$task->pri]))             $task->pri          = $taskLang->priList[$task->pri];
                if(isset($taskLang->statusList[$task->status]))       $task->status       = $this->processStatus('task', $task);
                if(isset($taskLang->reasonList[$task->closedReason])) $task->closedReason = $taskLang->reasonList[$task->closedReason];
                if(isset($relatedModules[$task->module]))             $task->module       = $relatedModules[$task->module] . "(#$task->module)";
                if(isset($taskLang->modeList[$task->mode]))           $task->mode         = $taskLang->modeList[$task->mode];

                if(isset($users[$task->openedBy]))     $task->openedBy     = $users[$task->openedBy];
                if(isset($users[$task->assignedTo]))   $task->assignedTo   = $users[$task->assignedTo];
                if(isset($users[$task->finishedBy]))   $task->finishedBy   = $users[$task->finishedBy];
                if(isset($users[$task->canceledBy]))   $task->canceledBy   = $users[$task->canceledBy];
                if(isset($users[$task->closedBy]))     $task->closedBy     = $users[$task->closedBy];
                if(isset($users[$task->lastEditedBy])) $task->lastEditedBy = $users[$task->lastEditedBy];

                /* Convert username to real name. */
                if(!empty($task->mailto))
                {
                    $mailtoList = explode(',', $task->mailto);

                    $task->mailto = '';
                    foreach($mailtoList as $mailto)
                    {
                        if(!empty($mailto)) $task->mailto .= ',' . zget($users, $mailto);
                    }
                }

                if($task->parent > 0 && strpos($task->name, htmlentities('>')) !== 0) $task->name = '>' . $task->name;
                if(!empty($task->team))   $task->name = '[' . $taskLang->multipleAB . '] ' . $task->name;

                $task->openedDate     = helper::isZeroDate($task->openedDate)     ? '' : substr($task->openedDate,     0, 10);
                $task->assignedDate   = helper::isZeroDate($task->assignedDate)   ? '' : substr($task->assignedDate,   0, 10);
                $task->finishedDate   = helper::isZeroDate($task->finishedDate)   ? '' : substr($task->finishedDate,   0, 10);
                $task->canceledDate   = helper::isZeroDate($task->canceledDate)   ? '' : substr($task->canceledDate,   0, 10);
                $task->closedDate     = helper::isZeroDate($task->closedDate)     ? '' : substr($task->closedDate,     0, 10);
                $task->lastEditedDate = helper::isZeroDate($task->lastEditedDate) ? '' : substr($task->lastEditedDate, 0, 10);
                $task->estStarted     = helper::isZeroDate($task->estStarted)     ? '' : substr($task->estStarted,     0, 10);
                $task->deadline       = helper::isZeroDate($task->deadline)       ? '' : substr($task->deadline,       0, 10);
                $task->realStarted    = helper::isZeroDate($task->realStarted)    ? '' : substr($task->realStarted,    0, 10);
                $task->activatedDate  = helper::isZeroDate($task->activatedDate)  ? '' : substr($task->activatedDate,  0, 10);
                $task->estimate       = $task->estimate . $this->lang->execution->workHourUnit;
                $task->consumed       = $task->consumed . $this->lang->execution->workHourUnit;
                $task->left           = $task->left     . $this->lang->execution->workHourUnit;

                /* Set related files. */
                $task->files = '';
                if(isset($relatedFiles[$task->id]))
                {
                    foreach($relatedFiles[$task->id] as $file)
                    {
                        $fileURL = common::getSysURL() . $this->createLink('file', 'download', "fileID={$file->id}");
                        $task->files .= html::a($fileURL, $file->title, '_blank') . '<br />';
                    }
                }
            }
            if($this->config->edition != 'open') list($fields, $tasks) = $this->loadModel('workflowfield')->appendDataFromFlow($fields, $tasks);

            $this->post->set('fields', $fields);
            $this->post->set('rows', $tasks);
            $this->post->set('kind', 'task');
            $this->fetch('file', 'export2' . $this->post->fileType, $_POST);
        }

        $fileName = $this->lang->task->common;

        // $this->view->fileName        = $executionName . $this->lang->dash . $browseType . $fileName;
        $this->view->fileName        = $this->lang->export;
        $this->view->allExportFields = $allExportFields;
        $this->view->customExport    = false;
        $this->view->type            = $type;
        $this->view->objectID        = $objectID;
        $this->view->begin           = $begin;
        $this->view->end             = $end;
        $this->display();
    }
}

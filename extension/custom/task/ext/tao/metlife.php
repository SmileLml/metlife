<?php
/**
 * 根据填写的日志，记录历史记录、改变任务的状态、消耗工时等信息并返回。
 * According to the effort, record the history, change the status of the task, consumed hours and other information and return.
 *
 * @param  object    $record
 * @param  object    $task
 * @param  string    $lastDate
 * @param  bool      $isFinishTask
 * @access protected
 * @return array
 */
protected function buildTaskForEffort($record, $task, $lastDate, $isFinishTask)
{
    $this->loadModel('action');
    $now = helper::now();

    $actionID = 0;
    $newTask  = clone $task;
    $newTask->consumed      += $record->consumed;
    $newTask->lastEditedBy   = $this->app->user->account;
    $newTask->lastEditedDate = $now;
    if(!$task->realStarted) $newTask->realStarted = $now;

    if($lastDate <= $record->date) $newTask->left = $record->left;

    /* Finish task by effort. */
    if(!$newTask->left && $isFinishTask)
    {
        $newTask->status         = 'done';
        $newTask->assignedTo     = $this->app->user->account;
        $newTask->assignedDate   = $now;
        $newTask->finishedBy     = $this->app->user->account;
        $newTask->finishedDate   = $now;
        $actionID = $this->action->create('task', $task->id, 'Finished', $record->work);
    }
    /* Start task by effort. */
    elseif($newTask->status == 'wait')
    {
        $newTask->status       = 'doing';
        $newTask->assignedTo   = $this->app->user->account;
        $newTask->assignedDate = $now;
        $actionID = $this->action->create('task', $task->id, 'Started', $record->work);
    }
    /* Activate task by effort. */
    elseif($newTask->left != 0 && strpos('done,pause,cancel,closed,pause', $task->status) !== false)
    {
        $newTask->status         = 'doing';
        $newTask->assignedTo     = $this->app->user->account;
        $newTask->finishedBy     = '';
        $newTask->canceledBy     = '';
        $newTask->closedBy       = '';
        $newTask->closedReason   = '';
        $newTask->finishedDate   = null;
        $newTask->canceledDate   = null;
        $newTask->closedDate     = null;
        $actionID = $this->action->create('task', $task->id, 'Activated', $record->work);
    }
    else
    {
        $actionID = $this->action->create('task', $task->id, 'RecordWorkhour', $record->work, (float)$record->consumed);
    }

    return array($newTask, $actionID);
}
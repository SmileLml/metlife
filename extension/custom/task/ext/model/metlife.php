
<?php

 /**
 * Get task list.
 *
 * @param  int|array|string    $taskIDList
 * @access public
 * @return array
 */
public function getByList($taskIDList = 0)
{
    return $this->dao->select('*')->from(TABLE_TASK)
        ->where('deleted')->eq(0)
        ->beginIF($taskIDList)->andWhere('id')->in($taskIDList)->fi()
        ->fetchAll('id');
}
/**
 * 检查当前登录用户是否可以操作日志。
 * Check if the current user can operate effort.
 *
 * @param  object $task
 * @param  object $effort
 * @access public
 * @return bool
 */
public function canOperateEffort($task, $effort = null)
{
    $isTeam = false;
    if($task->mode == 'multi')
    {
        foreach($task->team as $tempTeam)
        {
            if($tempTeam->account == $this->app->user->account) $isTeam = true;
        }
        if(!$isTeam) return false;
    }
    else
    {
        if($task->assignedTo != $this->app->user->account) return false;
    }
    
    if(empty($task->team))
    {
        if($effort === null) $effort = new stdclass();
        return $this->loadModel('common')->canOperateEffort($effort);
    }

    /* Check for add effort. */
    if(empty($effort))
    {
        $members = array_column($task->team, 'account');
        if(!in_array($this->app->user->account, $members)) return false;
        if($task->mode == 'linear' && $this->app->user->account != $task->assignedTo) return false;
        return true;
    }

    /* Check for edit and delete effort. */
    if($task->mode == 'linear')
    {
        if(in_array($task->status, array('pause', 'cancel', 'closed'))) return false;
        if($task->status == 'doing') return $effort->account == $this->app->user->account;
    }
    return $this->loadModel('common')->canOperateEffort($effort);
}
<?php
/**
 * 构建并检查完成任务所需的数据。
 * Build and check the request data for the finish task.
 *
 * @param  object    $oldTask
 * @access protected
 * @return object
 */
protected function buildTaskForFinish($oldTask)
{
    $now = helper::now();
    $task = form::data($this->config->task->form->finish, $oldTask->id)
        ->setIF(!$this->post->realStarted && helper::isZeroDate($oldTask->realStarted), 'realStarted', $now)
        ->setDefault('assignedTo', $this->app->user->account)
        ->get();

    if(!$this->post->realStarted)
    {
        dao::$errors['realStarted'][] = sprintf($this->lang->error->notempty, $this->lang->task->realStarted);
    }
    else
    {
        $task->realStarted = date('Y-m-d H:i', strtotime($task->realStarted));
    }

    if(strpos(",{$this->config->task->finish->requiredFields},", ',comment,') !== false && empty($_POST['comment'])) dao::$errors['comment'] = sprintf($this->lang->error->notempty, $this->lang->comment);
    if(!$this->post->currentConsumed && $oldTask->consumed == '0') dao::$errors['currentConsumed'][] = $this->lang->task->error->consumedEmpty;
    if(!$this->post->finishedDate) dao::$errors['finishedDate'][] = sprintf($this->lang->error->notempty, $this->lang->task->finishedDate);
    if($task->realStarted > $task->finishedDate) dao::$errors['finishedDate'][] = $this->lang->task->error->finishedDateSmall;

    $task->consumed = $oldTask->consumed + (float)$this->post->currentConsumed;
    return $task;
}
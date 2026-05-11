<?php
class myWeekly extends weekly
{
    /**
     * 设置基本信息。
     * Set basic information.
     *
     * @param  int    $reportID
     * @access public
     * @return void
     */
    public function ajaxSetBasic($reportID = 0)
    {
        $report = $this->loadModel('doc')->fetchByID($reportID);
        if($_POST)
        {
            $data = form::data()
                ->setDefault('editedBy', $this->app->user->account)
                ->setDefault('editedDate', helper::now())
                ->setIF($this->post->acl == 'open', 'groups', '')
                ->setIF($this->post->acl == 'open', 'users', '')
                ->setIF($this->post->acl == 'open', 'readGroups', '')
                ->setIF($this->post->acl == 'open', 'readUsers', '')
                ->get();
            $this->doc->doUpdateDoc($reportID, $data);
            $changes = common::createChanges($report, $data);
            if($changes)
            {
                $actionID = $this->loadModel('action')->create('weekly', $reportID, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }

            return $this->send(array('result' => 'success', 'closeModal' => true));
        }
        $this->view->report  = $report;
        $this->view->groups  = $this->loadModel('group')->getPairs();
        $this->view->users   = $this->loadModel('user')->getPairs('nocode|noclosed');
        $this->view->module  = $report->module;
        $this->view->modules = $this->weekly->getModulePairs($report->project);
        $this->display();
    }
}

<?php
helper::importControl('leave');
class myLeave extends leave
{
    /**
     * Back to report.
     * 
     * @param  int    $leaveID 
     * @access public
     * @return void
     */
    public function back($leaveID = 0)
    {
        $leave = $this->leave->getByID($leaveID);
        $cancelleaveafterexpiration = isset($this->app->user->rights['rights']['leave']['cancelleaveafterexpiration']);
        $isAdmin = $this->app->user->admin;

        if($leave->createdBy != $this->app->user->account && !$cancelleaveafterexpiration && !$isAdmin) 
        {
            $locate     = helper::safe64Encode(helper::createLink('leave', 'personal'));
            $noticeLink = helper::createLink('notice', 'index', "type=accessLimited&locate={$locate}");
            die(js::locate($noticeLink));
        }

        if($_POST)
        {
            if($this->post->backDate < ($leave->begin . ' ' . $leave->start)) $this->send(array('result' => 'fail', 'message' => array('backDate' => $this->lang->leave->wrongBackDate)));

            $changes = $this->leave->back($leaveID);
            if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
            
            if($changes)
            {
                $actionID = $this->loadModel('action')->create('leave', $leaveID, 'reported');
                $this->action->logHistory($actionID, $changes);
                $this->sendmail($leaveID, $actionID);
            }
            $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => 'reload'));
        }

        $this->view->title = $this->lang->leave->back;
        $this->view->leave = $leave;
        $this->display();
    }
}

<?php
helper::importControl('leave');
class myLeave extends leave
{
    /**
     * review 
     * 
     * @param  int    $id 
     * @param  string $status 
     * @param  string $mode
     * @access public
     * @return void
     */
    public function rejectAfterClosing($id, $status, $mode = '')
    {
        /* Check privilage. */
        $canReview = false;
        if($this->app->user->admin == 'super') 
        {
            $canReview = true;
        }
        else
        {
            $reviewedBy = $this->leave->getReviewedBy();
            if($reviewedBy)
            { 
                if($reviewedBy == $this->app->user->account) $canReview = true;
            }
            else
            {
                if(isset($this->app->user->rights['rights']['leave']['rejectafterclosing']))
                {
                    $leave       = $this->leave->getById($id);
                    $createdUser = $this->loadModel('user')->getByAccount($leave->createdBy);
                    $deptIDs = $this->loadModel('dept')->getAllManagerDeptIDs($this->app->user->account);
                    if($createdUser == $this->app->user->account || in_array($createdUser->dept, $deptIDs)) $canReview = true; 
                }
            }
        }

        
        if($status == 'reject')
        {
            if($_POST)
            {
                if(!$canReview) $this->send(array('result' => 'fail', 'message' => $this->lang->leave->denied));

                if(!$this->post->comment) $this->send(array('result' => 'fail', 'message' => array('comment' => sprintf($this->lang->error->notempty, $this->lang->leave->rejectReason))));

                $this->leave->review($id, $status);
                if(dao::isError()) $this->send(array('result' => 'fail', 'message' => dao::getError()));
            
                $actionID = $this->loadModel('action')->create('leave', $id, 'reviewed', $this->post->comment, $this->lang->leave->statusList[$status]);
                $this->sendmail($id, $actionID);
                
                $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => 'reload'));
            }

            $this->view->title = $this->lang->leave->review;
            $this->view->id    = $id;
            $this->view->mode  = $mode;

            $this->display();
        }
    }

}
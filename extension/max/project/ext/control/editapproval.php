<?php
class project extends control
{
    /**
     * 编辑项目评审设置。
     * Edit approval.
     *
     * @param  int    $projectID
     * @param  int    $flowID
     * @access public
     * @return void
     */
    public function editApproval($projectID, $flowID)
    {
        $this->loadModel('review');
        if($_POST)
        {
            $formData = form::data($this->config->review->form->editFlow)->get();

            $flow = $this->review->fetchByID($flowID, 'approvalflowobject');
            if($flow->extra != 'project')
            {
                $flow->root        = $projectID;
                $flow->flow        = $formData->flow;
                $flow->relatedBy   = $formData->relatedBy;
                $flow->relatedDate = $formData->relatedDate;
                $flow->extra       = 'project';

                unset($flow->id);
                $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($flow)->exec();
            }
            else
            {
                $this->dao->update(TABLE_APPROVALFLOWOBJECT)->data($formData)->where('id')->eq($flowID)->exec();
            }

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }
        $project      = $this->project->fetchByID($projectID);
        $deliverables = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($project->workflowGroup)->fetchPairs();
        $deliverables = arrayUnion($deliverables, $this->lang->review->baselineReviews);

        $flow = $this->review->getReviewFlowByID($flowID);
        if($flow->objectType == 'decision') $flow->objectID = "decision{$flow->objectID}";
        $projectDecisions = $this->dao->select("CONCAT('decision', category),categoryTitle")->from(TABLE_OBJECT)->where('project')->eq($projectID)->fetchPairs();

        $workflow = $flow->objectType;
        if($workflow == 'change')   $workflow = 'projectchange';
        if($workflow == 'baseline') $workflow = 'cm';

        $this->view->title        = $this->lang->project->editApproval;
        $this->view->flow         = $flow;
        $this->view->flowID       = $flowID;
        $this->view->deliverables = $deliverables + $projectDecisions;
        $this->view->approvals    = $this->loadModel('approvalflow')->getPairs($workflow);
        $this->display();
    }
}

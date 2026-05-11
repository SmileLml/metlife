<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 项目交付物详情。
     * Project Deliverable Detail.
     *
     * @param  int    $deliverableID
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function viewDeliverable($deliverableID = 0, $reviewID = 0)
    {
        $deliverable = $this->project->getDeliverableByID((int)$deliverableID, $reviewID);
        $project     = $this->project->getById($deliverable->project);

        if($project->type != 'project') $project = $this->project->getById($project->project);

        $deliverable->workflowGroup = $project->workflowGroup;
        $this->project->setMenu($project->id);

        $this->view->title       = $this->lang->project->viewDeliverable;
        $this->view->actions     = $deliverable->actions;
        $this->view->review      = $deliverable->review;
        $this->view->doc         = $deliverable->docInfo;
        $this->view->projectID   = $project->id;
        $this->view->deliverable = $deliverable;
        $this->view->reviewID    = $reviewID;
        $this->view->users       = $this->loadModel('user')->getPairs('noletter|noclosed');
        $this->view->modules     = $this->loadModel('tree')->getOptionMenu($project->workflowGroup, 'deliverable');
        $this->view->activities  = $this->loadModel('activity')->getOptions($project->workflowGroup);
        $this->view->stageList   = $this->loadModel('deliverable')->buildStageList($project->workflowGroup);
        $this->display();
    }
}

<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 交付物检查列表。
     * Deliverable checklist.
     *
     * @param  int    $projectID
     * @param  string $browseType all|wait|normal
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function deliverableChecklist($projectID = 0, $browseType = 'all', $processID = 0)
    {
        $project = $this->loadModel('project')->getByID($projectID);
        if($project->project)
        {
            $execution = clone $project;
            $project   = $this->project->getByID($project->project);
            $this->loadModel('execution')->setMenu($execution->id);
        }
        else
        {
            $this->project->setMenu($projectID);
        }

        $deliverableChecklist = $this->project->getDeliverableChecklist($project->workflowGroup, $project->id, empty($execution) ? 0 : $execution->id, $browseType);
        extract($deliverableChecklist);

        $processTree  = array();
        $processPairs = $this->loadModel('process')->getPairs($project->workflowGroup);
        foreach(array_keys($processCountList) as $id)
        {
            $processItem = new stdClass();
            $processItem->id     = $id;
            $processItem->parent = 0;
            $processItem->name   = zget($processPairs, $id);
            $processItem->url    = inLink('deliverableChecklist', "projectID={$projectID}&browseType={$browseType}&processID={$id}");
            $processTree[] = $processItem;
        }

        $this->view->title                = $this->lang->project->deliverableChecklist;
        $this->view->projectID            = $projectID;
        $this->view->executionID          = empty($execution) ? 0 : $execution->id;
        $this->view->browseType           = $browseType;
        $this->view->checklist            = $checklist;
        $this->view->processPairs         = $processPairs;
        $this->view->activityPairs        = $this->loadModel('activity')->getPairs($project->workflowGroup);
        $this->view->deliverableTypePairs = $this->loadModel('deliverable')->getPairs($project->workflowGroup, '', 'all', 0, 0, true);
        $this->view->deliverablePairs     = $this->project->getDeliverablePairs($project->id);
        $this->view->submitFromPairs      = $this->project->getSubmitFromPairs($project->id);
        $this->view->users                = $this->loadModel('user')->getPairs('noclosed|nodeleted|noletter');
        $this->view->processTree          = $processTree;
        $this->view->processID            = $processID;
        $this->display();
    }
}

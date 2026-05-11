<?php
class project extends control
{
    public function approval($projectID)
    {
        $this->loadModel('review');
        $this->project->setMenu($projectID);
        $project = $this->project->fetchByID($projectID);

        $deliverables = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($project->workflowGroup)->fetchPairs();
        $deliverables = arrayUnion($deliverables, $this->lang->review->baselineReviews);

        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        $hasBaseline    = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'cm');
        $hasChange      = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'change');
        $reviewGroup    = $this->dao->select('id,root,flow,IF(objectID != 0, objectID, objectType) AS objectID,objectType,relatedBy,relatedDate,extra')->from(TABLE_APPROVALFLOWOBJECT)
                ->where('(root')->eq($project->workflowGroup)
                ->andWhere('objectType')->in('deliverable,decision,baseline,change')
                ->beginIF(!$hasDeliverable)->andWhere('objectType')->ne('deliverable')->fi()
                ->beginIF(!$hasBaseline)->andWhere('objectType')->ne('baseline')->fi()
                ->beginIF(!$hasChange)->andWhere('objectType')->ne('change')->fi()
                ->andWhere('extra')->ne('project')
                ->markRight(1)
                ->orWhere('(root')->eq($projectID)
                ->andWhere('extra')->eq('project')
                ->markRight(1)
                ->fetchGroup('objectType', 'objectID');

        $projectDecisions = $project->isTpl ? array() : $this->dao->select("CONCAT('decision', category), title")->from(TABLE_OBJECT)->where('project')->eq($projectID)->fetchPairs();

        $reviews = array();
        foreach($reviewGroup as $objectType => $objectList)
        {
            foreach($objectList as $object)
            {
                if($objectType == 'decision')
                {
                    $object->objectID = "decision{$object->objectID}";
                    if(!isset($projectDecisions[$object->objectID])) continue;
                }
                $reviews[] = $object;
            }
        }

        $this->view->title        = $this->lang->project->approval;
        $this->view->projectID    = $projectID;
        $this->view->flows        = $this->loadModel('approvalflow')->getPairs('project');
        $this->view->objectMap    = $deliverables + $projectDecisions;
        $this->view->reviews      = $reviews;
        $this->view->approvals    = $this->dao->select('id,name')->from(TABLE_APPROVALFLOW)->fetchPairs();
        $this->view->users        = $this->loadModel('user')->getPairs('noletter|nodeleted');
        $this->display();
    }
}

<?php
helper::importControl('review');
class myReview extends review
{
    public function create($projectID = 0, $deliverableID = 0, $reviewID = 0, $type = '', $objectID = 0, $from = '')
    {
        $reviewedPoints = '';
        $project        = $this->loadModel('project')->fetchByID($projectID);

        if($project->model == 'ipd')
        {
            $this->view->project    = $project;
            $this->view->objectList = $this->review->getReviewPointByProject($projectID);
        }

        return parent::create($projectID, $deliverableID, $reviewID, $type, $objectID, $from);
    }
}

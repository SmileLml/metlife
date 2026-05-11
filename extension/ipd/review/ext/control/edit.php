<?php
helper::importControl('review');
class myReview extends review
{
    public function edit($reviewID = 0)
    {
        $review  = $this->review->getByID($reviewID);
        $project = $this->loadModel('project')->fetchByID($review->project);
        if($project->model == 'ipd') $this->view->objectList = $this->review->getReviewPointByProject($review->project);

        return parent::edit($reviewID);
    }
}

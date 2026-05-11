<?php
helper::importControl('review');
class myReview extends review
{
    /**
     * Browse reviews.
     *
     * @param  int    $projectID
     * @param  string $type
     * @param  string $browseType
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $type = 'all', $browseType = 'default', $orderBy = 't1.id_desc', $param = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($projectID);
        $this->loadModel('datatable');
        $this->session->set('reviewList', $this->app->getURI(true), 'project');

        $originalBrowseType = $browseType;
        $browseType         = strtolower($browseType);
        $browseType         = $browseType == 'default' ? 'wait' : $browseType;

        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        /* Build the search form. */
        $queryID    = ($browseType == 'bysearch') ? (int)$param : 0;
        $actionURL  = $this->createLink('review', 'browse', "projectID=$projectID&type=$type&browseType=bysearch&orderBy=$orderBy&param=myQueryID");
        $this->review->buildSearchForm($actionURL, $queryID, $projectID);

        $reviewList = $this->review->getList($projectID, $type, $browseType, $orderBy, $pager, $queryID);
        if(empty($reviewList) && $originalBrowseType == 'default') $this->locate($this->createLink('review', 'browse', "projectID=$projectID&type=all&browseType=all"));

        $pointLatestReviews = $this->review->getPointLatestReviews($projectID);
        foreach($reviewList as $review) $review->latestReview = isset($pointLatestReviews[$review->category]) ? $pointLatestReviews[$review->category]->id : $review->id;

        $project = $this->view->project;
        $deliverableList  = $this->project->getDeliverables((int)$project->workflowGroup, '', $project->id, 'all');
        $deliverablePairs = array();
        foreach($deliverableList as $id =>$deliverable) $deliverablePairs[$id] = $deliverable['name'];

        $this->view->title = $this->lang->review->browse;

        $this->view->reviewList       = $reviewList;
        $this->view->users            = $this->loadModel('user')->getPairs('noclosed|noletter|all');
        $this->view->pager            = $pager;
        $this->view->param            = $param;
        $this->view->recTotal         = $recTotal;
        $this->view->recPerPage       = $recPerPage;
        $this->view->pageID           = $pageID;
        $this->view->orderBy          = $orderBy;
        $this->view->browseType       = $browseType;
        $this->view->type             = $type;
        $this->view->pendingReviews   = $this->loadModel('approval')->getPendingReviews('review');
        $this->view->deliverablePairs = $deliverablePairs;
        $this->view->pointPairs       = $this->review->getPointPairsByProjectID($projectID);
        $this->view->hasDeliverable   = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        $this->view->hasBaseline      = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'cm');
        $this->view->hasProjectchange = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'change');

        $this->display();
    }
}

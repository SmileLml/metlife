<?php
class myProduct extends product
{
    public function all($browseType = '', $orderBy = 'order_asc', $param = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1, $programID = 0)
    {
        if(empty($browseType)) $browseType = 'all';

        $this->view->roadmapGroup = $this->loadModel('roadmap')->getRoadmapCount();

        parent::all($browseType, $orderBy, $param, $recTotal, $recPerPage, $pageID, $programID);
    }
}

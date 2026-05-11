<?php
helper::importControl('programplan');
class myProgramplan extends programplan
{
    public function create($projectID = 0, $productID = 0, $planID = 0, $executionType = 'stage', $from = '', $syncData = 0)
    {
        $this->view->documentList = $this->programplan->getDocumentList();
        parent::create($projectID, $productID, $planID, $executionType, $from, $syncData);
    }
}

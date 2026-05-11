<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 项目交付物。
     * Project Deliverable.
     *
     * @param  int $projectID
     * @access public
     * @return void
     */
    public function deliverable($projectID = 0, $browseType = 'normal', $param = '', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 0, $pageID = 0)
    {
        $browseType = strtolower($browseType);

        $this->loadModel('deliverable');
        $this->project->setMenu($projectID);
        $project = $this->loadModel('project')->getByID($projectID);

        if($browseType == 'normal')   $this->project->addDefaultDeliverable($projectID, (int)$project->workflowGroup);
        if($browseType != 'bymodule') $this->session->set('deliverableBrowseType', $browseType);

        $moduleID = 0;
        helper::setCookie('deliverableModule', (int)$param);
        if($this->cookie->deliverableModule && $browseType != 'bysearch') $moduleID = (int)$this->cookie->deliverableModule;

        $this->app->loadClass('pager', true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $browseType = strtolower($browseType);
        $queryID    = ($browseType == 'bysearch') ? (int)$param : 0;
        $actionURL  = $this->createLink('project', 'deliverable', "projectID=$projectID&browseType=bySearch&queryID=myQueryID");
        $this->project->buildDeliverableSearchForm($actionURL, $queryID, $projectID);

        $this->view->title        = $this->lang->deliverable->common;
        $this->view->deliverables = $this->project->getDeliverableList($projectID, $browseType, $param, $orderBy, $pager);
        $this->view->moduleTree   = $this->loadModel('tree')->getTreeMenu((int)$project->workflowGroup, 'deliverable', 0, array('treeModel', 'createProjectDeliverableLink'), $projectID, 0);
        $this->view->projectID    = $projectID;
        $this->view->project      = $project;
        $this->view->moduleID     = $moduleID;
        $this->view->orderBy      = $orderBy;
        $this->view->pager        = $pager;
        $this->view->param        = $param;
        $this->view->browseType   = $browseType == 'bymodule' ? $this->session->deliverableBrowseType : $browseType;
        $this->view->users        = $this->loadModel('user')->getPairs('noclosed|nodeleted|noletter');

        if($browseType == 'wait' || $this->session->deliverableBrowseType == 'wait')
        {
            $this->view->activities = $this->loadModel('activity')->getOptions($project->workflowGroup);
            $this->view->stageList  = $this->deliverable->buildStageList($project->workflowGroup);
            $this->display('project', 'waitDeliverable');
        }
        else
        {
            $this->display();
        }
    }
}

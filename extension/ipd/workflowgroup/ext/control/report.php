<?php
class myWorkflowgroup extends workflowgroup
{
    /**
     * 流程概览。
     * Workflow report.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function report($groupID)
    {
        $this->app->loadLang('activity');
        $this->app->loadLang('deliverable');
        $this->app->loadLang('process');

        $this->view->title          = $this->lang->workflowgroup->report;
        $this->view->group          = $this->workflowgroup->getByID($groupID);
        $this->view->groupID        = $groupID;
        $this->view->report         = $this->workflowgroup->getReport($groupID);
        $this->view->hasProcess     = $this->workflowgroup->hasFeature($groupID, 'process');
        $this->view->hasDeliverable = $this->workflowgroup->hasFeature($groupID, 'deliverable');
        $this->view->hasAuditplan   = $this->workflowgroup->hasFeature($groupID, 'auditplan');
        $this->display();
    }
}

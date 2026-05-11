<?php
class myWeekly extends weekly
{
    /**
     * 报告详情。
     * View report.
     *
     * @param  int $reportID
     * @access public
     * @return void
     */
    public function view($reportID)
    {
        $report = $this->loadModel('doc')->fetchByID($reportID);
        if(!$this->doc->checkPrivDoc($report)) return $this->sendError($this->lang->weekly->accessDenied, inlink('browse', "projectID={$report->project}"));

        $this->loadModel('project')->setMenu($report->project);

        $this->view->title      = $this->lang->weekly->view;
        $this->view->projectID  = $report->project;
        $this->view->project    = $this->project->fetchByID($report->project);
        $this->view->report     = $report;
        $this->view->mode       = 'view';
        $this->view->userList   = $this->loadModel('reporttemplate')->getUserList();
        $this->display('weekly', 'docviewer');
    }
}

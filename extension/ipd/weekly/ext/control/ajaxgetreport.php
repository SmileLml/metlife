<?php
class myWeekly extends weekly
{
    /**
     * 获取报告数据。
     * Get report data.
     *
     * @param  int    $reportID
     * @param  int    $version
     * @access public
     * @return void
     */
    public function ajaxGetReport($reportID, $version = 0)
    {
        $report = $this->loadModel('doc')->getByID($reportID, $version);
        if(empty($report)) return $this->send(array('result' => 'fail'));

        $this->loadModel('reporttemplate');
        $hasPriv            = common::hasPriv('weekly', 'edit');
        $report             = $this->doc->setDocPriv($report, 'projectReport');
        $report->lib        = (int)$report->lib;
        $report->privs      = array('edit' => $hasPriv && $report->acl == 'open');
        $report->editors    = $this->doc->getEditors($reportID, 'weekly');
        $report->draft      = $report->status == 'draft' ? $this->doc->getContent($reportID, 0) : null;
        $report->editable   = $hasPriv && $report->editable;
        $report->hasContent = !empty($report->content);
        if(!empty($report->rawContent)) $report->content = $this->reporttemplate->processFetcher($report->rawContent);
        if(!empty($report->draft) && !empty($report->draft->rawContent)) $report->draft->rawContent = $this->reporttemplate->processFetcher($report->draft->rawContent);
        $this->doc->createAction($reportID, 'view');

        $this->session->set('blockContents', array());
        unset($report->rawContent);
        $this->send($report);
    }
}

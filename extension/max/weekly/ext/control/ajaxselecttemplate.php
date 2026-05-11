<?php
class myWeekly extends weekly
{
    /**
     * 选择报告模板。
     * Select report template.
     *
     * @param  int    $project
     * @param  string $module
     * @param  string $searchName
     * @access public
     * @return void
     */
    public function ajaxSelectTemplate($projectID, $module = '', $searchName = '')
    {
        if(!empty($_POST['templateID']))
        {
            return $this->send(array('result' => 'success', 'callback' => 'loadModal("' .  inlink('create', "projectID={$projectID}&module={$module}&templateID={$_POST['templateID']}") . '"' . ", '', {size: 'md'})"));
        }

        $project      = $this->loadModel('project')->fetchByID($projectID);
        $templateList = $this->loadModel('reporttemplate')->getList(0, 'normal', 'id_desc', $searchName, $project->model == 'kanban' ? 'all' : $project->workflowGroup);

        $this->view->templateList = $this->reporttemplate->filterPrivTemplates($templateList);
        $this->view->projectID    = $projectID;
        $this->view->module       = $module;
        $this->view->searchName   = $searchName;
        $this->display();
    }
}

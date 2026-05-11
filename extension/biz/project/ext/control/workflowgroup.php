<?php
class myProject extends project
{
    /**
     * Project workflow group.
     *
     * @param  int    $projectID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function workflowGroup($projectID, $confirm = 'no')
    {
        $this->session->set('workflowList', $this->app->getURI(true));
        $this->project->setMenu($projectID);

        $project = $this->project->fetchByID($projectID);

        if(strtolower($this->server->request_method) == 'post')
        {
            if($confirm == 'no')
            {
                $formUrl = $this->createLink('project', 'workflowGroup', "projectID={$projectID}&confirm=yes");
                return $this->send(array('result' => 'fail', 'callback' => "zui.Modal.confirm('{$this->lang->project->confirmChangeWorkflowGroup}').then((res) => {if(res) $.ajaxSubmit({url: '$formUrl'});});"));
            }
            else
            {
                $this->project->copyWorkflowGroup($project);
                return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
            }
        }

        $this->view->title   = $this->lang->project->workflowGroup;
        $this->view->project = $project;
        $this->view->group   = $this->loadModel('workflowgroup')->getByID($project->workflowGroup);
        $this->display();
    }
}

<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 关闭一个项目。
     * Close a project.
     *
     * @param  int $projectID
     * @access public
     *
     * @return void
     */
    public function close($projectID)
    {
        $this->project->setMenu($projectID);
        $project        = $this->project->fetchByID($projectID);
        $deliverables   = $this->project->getProjectDeliverables((int)$project->workflowGroup, 'project', array(), $projectID);
        $categories     = $this->project->getDeliverables((int)$project->workflowGroup, 'project', $projectID, 'enabled', 0, true, $projectID);
        $deliverables   = $this->project->fillDocForDisplay($deliverables);
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        if($_POST)
        {
            /* 交付物必填校验。 */
            $project = form::data($this->config->project->form->close)->get();
            if(!empty($project->deliverable) && $hasDeliverable)
            {
                $this->project->checkDeliverables($categories, $project->deliverable);
                if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            }
        }
        else
        {
            $mainLibID = $this->loadModel('doc')->getMainLibByObject('project', $projectID);
            $this->view->deliverables   = $deliverables;
            $this->view->categories     = array_values($categories);
            $this->view->hasDeliverable = $hasDeliverable;
            $this->view->createDocUrl   = helper::createLink('doc', 'projectSpace', "objectID=$projectID&libID=$mainLibID&moduleID=0&browseType=all&params=0&orderBy=&recTotal=0&recPerPage=20&pageID=1&mode=create") . '#app=project';
            $this->view->uploadDocUrl   = helper::createLink('doc', 'uploadDocs', "docID=0&objectType=project&objectID=$projectID&libID=0&moduleID=0&type=attachment");
        }
        return parent::close($projectID);
    }
}

<?php
helper::importControl('execution');
class myExecution extends execution
{
    /**
     * 执行交付物。
     * Execution Deliverable.
     *
     * @param  int $executionID
     * @access public
     * @return void
     */
    public function deliverable($executionID = 0)
    {
        $this->loadModel('project');
        $execution = $this->commonAction($executionID);
        $project   = $this->loadModel('project')->fetchByID($execution->project);

        if($_POST)
        {
            $data = form::data($this->config->execution->form->deliverable)->get();
            $this->project->saveDeliverable($execution, $data->deliverable);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        if($execution->type == 'stage')
        {
            $objectType = $execution->attribute;
        }
        else
        {
            $objectType = $execution->type == 'kanban' ? 'sprint' : $execution->type;
        }

        $deliverables = $this->project->getProjectDeliverables((int)$project->workflowGroup, $objectType, array(), $executionID);
        $categories   = $this->project->getDeliverables((int)$project->workflowGroup, $objectType, $executionID, 'enabled', 0, true, $project->id);
        $deliverables = $this->project->fillDocForDisplay($deliverables, 'execution');

        $actions = $this->loadModel('action')->getList('execution', $executionID);
        $actions = array_filter($actions, function($action)
        {
            return $action->action == 'managedeliverable';
        });

        $children   = $this->execution->getChildExecutions($executionID);
        $objectType = 'execution';
        $objectID   = $executionID;
        if($children)
        {
            $objectID   = $project->id;
            $objectType = 'project';
        }

        $mainLibID = $this->loadModel('doc')->getMainLibByObject($objectType, $objectID);

        $this->view->title        = $this->lang->deliverable->common;
        $this->view->deliverables = $deliverables;
        $this->view->categories   = array_values($categories);
        $this->view->actions      = $actions;
        $this->view->execution    = $execution;
        $this->view->createDocUrl = helper::createLink('doc', 'projectSpace', "objectID={$project->id}&libID=$mainLibID&moduleID=0&browseType=all&params=0&orderBy=&recTotal=0&recPerPage=20&pageID=1&mode=create") . '#app=project';
        $this->view->uploadDocUrl = helper::createLink('doc', 'uploadDocs', "docID=0&objectType={$objectType}&objectID=$objectID&libID=0&moduleID=0&type=attachment");
        $this->display();
    }
}

<?php
helper::importControl('execution');
class myExecution extends execution
{
    /**
     * 关闭迭代。
     * Close execution.
     *
     * @param  int    $executionID
     * @param  string $from
     * @access public
     * @return void
     */
    public function close($executionID, $from = 'execution')
    {
        $execution = $this->commonAction($executionID);
        $project   = $this->project->fetchByID($execution->project);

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
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        if($_POST)
        {
            /* 交付物必填校验。 */
            $postData = fixer::input('post')->add('id', $executionID)->get();
            if(!empty($postData->deliverable) && $hasDeliverable)
            {
                $this->project->checkDeliverables($categories, $postData->deliverable);
                if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            }

            if($this->config->edition == 'ipd')
            {
                $result = $this->execution->checkStageStatus($executionID, 'close');
                if($result['disabled']) return $this->send(array('result' => 'fail', 'message' => $result['message']));
            }
        }
        else
        {
            $children   = $this->execution->getChildExecutions($executionID);
            $objectType = 'execution';
            $objectID   = $executionID;
            if($children)
            {
                $objectID   = $project->id;
                $objectType = 'project';
            }

            $mainLibID = $this->loadModel('doc')->getMainLibByObject($objectType, $objectID);

            $this->view->deliverables   = $deliverables;
            $this->view->categories     = array_values($categories);
            $this->view->project        = $project;
            $this->view->createDocUrl   = helper::createLink('doc', 'projectSpace', "objectID={$project->id}&libID=$mainLibID&moduleID=0&browseType=all&params=0&orderBy=&recTotal=0&recPerPage=20&pageID=1&mode=create") . '#app=project';
            $this->view->uploadDocUrl   = helper::createLink('doc', 'uploadDocs', "docID=0&objectType={$objectType}&objectID=$objectID&libID=0&moduleID=0&type=attachment");
            $this->view->hasDeliverable = $hasDeliverable;
        }
        return parent::close($executionID, $from);
    }
}

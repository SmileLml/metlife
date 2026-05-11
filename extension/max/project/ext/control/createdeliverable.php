<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 项目交付物。
     * Project Deliverable.
     *
     * @param  int    $objectID
     * @param  int    $deliverableID
     * @access public
     * @return void
     */
    public function createDeliverable($projectID = 0, $deliverableID = 0)
    {
        $this->loadModel('deliverable');
        $project = $this->project->fetchByID($projectID);

        if(strtolower($this->server->request_method) == "post")
        {
            $docs        = $this->post->doc;
            $deliverable = $this->deliverable->getByID((int)$this->post->deliverable);

            if(empty($deliverable)) return $this->send(array('result' => 'fail', 'message' => $this->lang->project->deliverableCategoryEmpty));

            $this->project->saveSingleDeliverable($project, $docs, $deliverable);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closeModal' => true, 'load' => true));
        }

        $workflowGroup = (int)$project->workflowGroup;
        $deliverables  = $this->deliverable->getPairs((int)$workflowGroup, '', '', $projectID);
        $deliverableID = $deliverableID ? $deliverableID : array_key_first($deliverables);
        $deliverable   = $this->deliverable->getByID((int)$deliverableID);
        $mainLibID     = $this->loadModel('doc')->getMainLibByObject('project', $projectID);

        if($deliverable)
        {
            if($deliverable->activity)
            {
                $activity = $this->loadModel('activity')->fetchByID((int)$deliverable->activity);
                if($activity)
                {
                    $deliverable->activityName = $activity->name;
                    if($activity->process)
                    {
                        $process = $this->loadModel('process')->getByID((int)$activity->process);
                        $deliverable->activityName = $process->name . '/' . $deliverable->activityName;
                    }
                }
            }

            $stageList = $this->deliverable->buildStageList((int)$workflowGroup);
            $stageInfo = '';
            foreach($deliverable->stages as $key => $required)
            {
                $stageInfo .= $stageList[$key] . ' ' . $this->lang->deliverable->requiredList[$required] . '<br>';
            }

            $template = $deliverable->template;
            $this->view->items      = array(array('id' => $deliverableID, 'required' => false, 'category' => $deliverable->name));
            $this->view->categories = array(array('id' => $deliverableID, 'required' => false, 'name' => $deliverable->name, 'category' => $deliverable->name, 'template' => $this->project->getTemplateItems($template, 'project', $projectID)));
            $this->view->stageInfo  = $stageInfo;
        }
        else
        {
            $this->view->items      = array(array('id' => 'new_0', 'required' => false, 'category' => $this->lang->other));
            $this->view->categories = array();
            $this->view->stageInfo  = '';
        }

        $this->view->deliverables    = $deliverables;
        $this->view->deliverable     = $deliverable;
        $this->view->projectID       = $projectID;
        $this->view->deliverableID   = $deliverableID;
        $this->view->createDocUrl    = helper::createLink('doc', 'projectSpace', "objectID=$projectID&libID=$mainLibID&moduleID=0&browseType=all&params=0&orderBy=&recTotal=0&recPerPage=20&pageID=1&mode=create") . '#app=project';
        $this->view->uploadDocUrl    = helper::createLink('doc', 'uploadDocs', "docID=0&objectType=project&objectID=$projectID&libID=0&moduleID=0&type=attachment");
        $this->display();
    }
}

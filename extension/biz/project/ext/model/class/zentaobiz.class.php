<?php
class zentaobizProject extends projectModel
{
    /**
     * 复制流程模板。
     * Copy workflow group
     *
     * @param object $project
     * @return void
     */
    public function copyWorkflowGroup($project)
    {
        $workflowGroup = $this->loadModel('workflowgroup')->getByID($project->workflowGroup);
        if(!$workflowGroup) return false;

        unset($workflowGroup->id);
        $workflowGroup->name        = $project->name . $this->lang->workflowgroup->flow;
        $workflowGroup->objectID    = $project->id;
        $workflowGroup->createdDate = helper::now();
        $workflowGroup->main        = 0;
        $workflowGroup->code        = '';
        $workflowGroup->editedDate  = null;

        $this->dao->insert(TABLE_WORKFLOWGROUP)->data($workflowGroup)->exec();
        $newWorkflowGroupID = $this->dao->lastInsertId();

        $this->dao->update(TABLE_PROJECT)->set('workflowGroup')->eq($newWorkflowGroupID)->where('id')->eq($project->id)->exec();

        $tableList = array(
            TABLE_WORKFLOW,
            TABLE_WORKFLOWFIELD,
            TABLE_WORKFLOWACTION,
            TABLE_WORKFLOWLABEL,
            TABLE_WORKFLOWLAYOUT,
            TABLE_WORKFLOWUI
        );

        foreach($tableList as $table)
        {
            $this->copyWorkflow($project->workflowGroup, $newWorkflowGroupID, $table);
        }

        /* 删除已有项目下的评审流程。 */
        $this->dao->delete()->from(TABLE_APPROVALFLOWOBJECT)->where('root')->eq($project->id)->andWhere('extra')->eq('project')->exec();

        /* 旗舰版、IPD版：复制过程、活动、交付物、检查单。 */
        if($this->config->edition != 'biz')
        {
            list($processMap, $activityMap, $deliverableMap) = $this->loadModel('workflowgroup')->copyOthers($project->workflowGroup, $newWorkflowGroupID);

            foreach($activityMap as $oldID => $newID)
            {
                $this->dao->update(TABLE_PROGRAMACTIVITY)->set('activity')->eq($newID)->where('activity')->eq($oldID)->andWhere('project')->eq($project->id)->exec();
                $this->dao->update(TABLE_AUDITPLAN)->set('objectID')->eq($newID)->where('objectID')->eq($oldID)->andWhere('project')->eq($project->id)->andWhere('objectType')->eq('activity')->exec();
            }

            foreach($processMap as $oldID => $newID)
            {
                $this->dao->update(TABLE_PROGRAMACTIVITY)->set('process')->eq($newID)->where('process')->eq($oldID)->andWhere('project')->eq($project->id)->exec();
                $this->dao->update(TABLE_AUDITPLAN)->set('process')->eq($newID)->where('process')->eq($oldID)->andWhere('project')->eq($project->id)->exec();
            }

            foreach($deliverableMap as $oldID => $newID)
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('deliverable')->eq($newID)->where('deliverable')->eq($oldID)->andWhere('project')->eq($project->id)->exec();
            }
        }
    }

    /**
     * 复制流程。
     * Copy workflow
     *
     * @param int    $workflowGroupID
     * @param int    $newWorkflowGroupID
     * @param string $table
     * @return void
    */
    public function copyWorkflow($workflowGroupID, $newWorkflowGroupID, $table = '')
    {
        $dataList = $this->dao->select('*')->from($table)->where('group')->eq($workflowGroupID)->fetchAll('id', false);
        foreach($dataList as $data)
        {
            unset($data->id);
            $data->group = $newWorkflowGroupID;

            if(isset($data->editedDate))     unset($data->editedDate);
            if(isset($data->lastEditedDate)) unset($data->lastEditedDate);

            if($table == TABLE_WORKFLOWFIELD && $data->role == 'custom') $data->role = 'quote';

            $this->dao->insert($table)->data($data)->exec();
        }
    }
}
<?php
helper::importControl('project');
class myProject extends project
{
    /**
     * 删除项目交付物。
     * Delete Project Deliverable.
     *
     * @param  int    $deliverableID
     * @access public
     * @return void
     */
    public function deleteDeliverable($deliverableID = 0)
    {
        $projectID = $this->session->project;
        $this->dao->delete()->from(TABLE_PROJECTDELIVERABLE)->where('id')->eq($deliverableID)->exec();
        return $this->send(array('result' => 'success', 'load' => inlink('deliverable', "projectID={$projectID}"), 'message' => $this->lang->saveSuccess));
    }
}

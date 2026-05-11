<?php
class zentaomaxExecution extends executionModel
{

    /**
     * 创建一个迭代。
     * Create a execution.
     *
     * @param  object    $execution
     * @param  array     $postMembers
     * @access public
     * @return int|false
     */
    public function create($execution, $postMembers)
    {
        $executionID = parent::create($execution, $postMembers);
        if(dao::isError()) return false;

        /* 根据项目过程裁剪记录生成默认的裁剪记录。 */
        $this->loadModel('pssp')->createExecutionDefaultData($executionID);
        return $executionID;
    }

    /**
     * 更新一个迭代。
     * Update a execution.
     *
     * @param  int    $executionID
     * @param  object $postData
     * @access public
     * @return array|false
     */
    public function update($executionID, $postData)
    {
        if(helper::hasFeature('deliverable'))
        {
            $execution = $this->fetchByID($executionID);
            if($postData->status == 'closed' && $execution->status == 'doing')
            {
                if(!$this->canCloseByDeliverable($execution)) return $this->app->control->send(array('result' => 'fail', 'load' => array('alert' => array('title' => $this->lang->execution->notClose, 'message' => $this->lang->execution->closeExecutionError))));
            }
        }
        return parent::update($executionID, $postData);
    }

    /**
     * 关闭迭代。
     * Close execution.
     *
     * @param  int       $executionID
     * @param  object    $postData
     * @access public
     * @return int|false
     */
    public function close($executionID, $postData)
    {
        $oldExecution = $this->fetchById($executionID);
        $deliverables = isset($postData->deliverable) ? $postData->deliverable : array();
        unset($postData->deliverable);

        $actionID = parent::close($executionID, $postData);
        if(!empty($deliverables)) $this->loadModel('project')->saveDeliverable($oldExecution, $deliverables);
        if(dao::isError()) return false;
        return $actionID;
    }

    /**
     * 检查迭代是否有已上传的交付物。
     * Check if the execution has uploaded deliverable.
     *
     * @param  object  $execution
     * @access public
     * @return bool
     */
    public function hasUploadedDeliverable($execution)
    {
        if(empty($execution->deliverable)) return false;

        $deliverables = json_decode($execution->deliverable, true);

        foreach($deliverables as $item)
        {
            if (!empty($item['fileID']) || !empty($item['doc'])) return true;
        }

        return false;
    }
}

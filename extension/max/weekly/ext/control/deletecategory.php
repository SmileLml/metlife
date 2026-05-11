<?php
class myWeekly extends weekly
{
    /**
     * 删除报告分类。
     * Delete report category.
     *
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function deleteCategory($moduleID = 0)
    {
        $this->weekly->deleteCategory($moduleID);
        $this->loadModel('action')->create('reportcategory', $moduleID, 'deleted', '', 1);
        return $this->sendSuccess(array('load' => true));
    }
}

<?php
class myWeekly extends weekly
{
    /**
     * 检查是否可以删除报告分类。
     * Check if can be deleted report category.
     *
     * @param  int    $projectID
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function ajaxCheckDeleteCategory($projectID, $moduleID)
    {
        $report = $this->weekly->getList($projectID, 'all', $moduleID, 'id_desc', 1);
        return print(empty($report));
    }
}

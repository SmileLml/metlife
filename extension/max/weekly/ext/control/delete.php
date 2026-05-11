<?php
class myWeekly extends weekly
{
    /**
     * 删除一个报告。
     * Delete a report.
     *
     * @param  int    $reportID
     * @access public
     * @return void
     */
    public function delete($reportID)
    {
        $this->weekly->deleteReport($reportID);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        /* Delete report files. */
        $files = $this->loadModel('file')->getByObject('weekly', $reportID);
        if($files) $this->loadModel('doc')->deleteFiles(array_keys($files));
        $this->send(array('result' => 'success', 'load' => true));
    }
}

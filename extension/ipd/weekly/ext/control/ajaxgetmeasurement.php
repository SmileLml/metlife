<?php
class myWeekly extends weekly
{
    /**
     * 获取度量数据。
     * Get measurement data.
     *
     * @param  string $type
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxGetMeasurement($type, $projectID = 0)
    {
        list($module, $measurementKey) = explode('_', $type);
        return print(json_encode($this->loadModel('reporttemplate')->getHolderCount($module, $measurementKey, $projectID)));
    }
}

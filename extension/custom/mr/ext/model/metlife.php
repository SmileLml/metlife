<?php

/**
 * 获取Azure服务器的项目.
 * Get azure projects.
 *
 * @param  int    $hostID
 * @access public
 * @return array
 */
public function getAzureProjects($hostID = 0)
{
    $projects = $this->loadModel('azure')->apiGetProjects($hostID);
    return array($hostID => helper::arrayColumn($projects, null, 'full_name'));
}

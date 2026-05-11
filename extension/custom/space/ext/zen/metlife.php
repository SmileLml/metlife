<?php

/**
 * 获取空间下的应用实例。
 * Get space instances.
 *
 * @param  string    $browseType
 * @access protected
 * @return array
 */
protected function getSpaceInstances($browseType = 'all')
{
    $instances = array();
    if(!$this->config->inCompose)
    {
        $instances = $this->space->getSpaceInstances(0, $browseType);
        foreach($instances as $instance)
        {
            $instance->externalID = 0;
            $instance->orgID      = $instance->id;
            $instance->type       = 'store';

            if(in_array($instance->appName, $this->config->space->zentaoApps))
            {
                $externalApp = $this->space->getExternalAppByApp($instance);
                if($externalApp) $instance->externalID = $externalApp->id;
            }
        }
    }

    $maxID     = 0;
    $pipelines = array();
    if($browseType == 'all' || $browseType == 'running') $pipelines = $this->loadModel('pipeline')->getList('', 'id_desc');
    if(!empty($instances)) $maxID = max(array_keys($instances));
    foreach($pipelines as $key => $pipeline)
    {
        $maxID ++;
        if($pipeline->createdBy == 'system' && !$this->config->inCompose) unset($pipelines[$key]);

        $pipeline->createdAt     = $pipeline->createdDate;
        $pipeline->appNameAction = $pipeline->type == 'azure' ? 'Azure' : zget($this->lang->space->appType, $pipeline->type);
        $pipeline->appName       = zget($this->lang->space->appType, $pipeline->type);
        $pipeline->status        = 'running';
        $pipeline->type          = 'external';
        $pipeline->externalID    = $pipeline->id;
        $pipeline->orgID         = $pipeline->id;
        $pipeline->id            = $maxID;
    }

    return array_merge($instances, $pipelines);
}

<?php

/**
 * Set menu.
 *
 * @param  int    $repoID
 * @access public
 * @return void
 */
public function setMenu($repoID = 0)
{
    if($repoID) $this->session->set('repoID', $repoID);

    $homeMenuModule = array('gitlab', 'gogs', 'gitea', 'jenkins', 'sonarqube');
    if(!in_array("{$this->app->moduleName}", $homeMenuModule)) common::setMenuVars('devops', (int)$this->session->repoID);

    if($this->session->repoID)
    {
        $repo = $this->loadModel('repo')->getByID($this->session->repoID);
        if(!empty($repo) && !in_array(strtolower($repo->SCM), $this->config->repo->gitServiceList)) unset($this->lang->devops->menu->mr);
        if(!$repo || !in_array($repo->SCM, $this->config->repo->notSyncSCM)) unset($this->lang->devops->menu->tag);
        if(!$repo || !in_array($repo->SCM, $this->config->repo->notSyncSCM)) unset($this->lang->devops->menu->branch);
        if($repo->SCM == 'Azure')
        {
            unset($this->lang->devops->menu->commit);
            unset($this->lang->devops->menu->branch);
            unset($this->lang->devops->menu->tag);
            unset($this->lang->devops->menu->mr);
        }
    }
}

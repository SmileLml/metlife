<?php

/**
 * 构建创建版本库页面数据。
 * Build form fields for create repo.
 *
 * @param  int       $objectID
 * @access public
 * @return void
 */
public function buildCreateRepoForm($objectID)
{
    $this->repo->saveState(0, $objectID);

    $this->app->loadLang('action');

    if($this->app->tab == 'project' or $this->app->tab == 'execution')
    {
        $products = $this->loadModel('product')->getProductPairsByProject($objectID);
    }
    else
    {
        $products = $this->loadModel('product')->getPairs('', 0, '', 'all');
    }

    $notSyncSCM = array_filter($this->config->repo->notSyncSCM, function($v) { return strtolower($v) !== 'azure'; });

    $repoGroups   = array();
    $serviceHosts = $this->loadModel('pipeline')->getPairs(implode(',', $notSyncSCM), true);
    if(!empty($serviceHosts))
    {
        $serverID   = key($serviceHosts);
        $repoGroups = $this->repo->getGroups($serverID);
    }

    $this->view->title        = $this->lang->repo->common . $this->lang->hyphen . $this->lang->repo->create;
    $this->view->groups       = $this->loadModel('group')->getPairs();
    $this->view->users        = $this->loadModel('user')->getPairs('noletter|noempty|nodeleted|noclosed');
    $this->view->products     = $products;
    $this->view->serviceHosts = $serviceHosts;
    $this->view->repoGroups   = $repoGroups;
    $this->view->objectID     = $objectID;

    $this->display();
}

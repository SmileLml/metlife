<?php
helper::importControl('repo');
class myRepo extends repo
{
    /**
     * 获取各个服务器下的项目。
     * Ajax get projects by server.
     *
     * @param  int    $serverID
     * @access public
     * @return void
     */
    public function ajaxGetProjects($serverID)
    {
        $server         = $this->loadModel('pipeline')->getByID($serverID);
        $getProjectFunc = 'ajaxGet' . $server->type . 'Projects';

        $repos = $this->$getProjectFunc($serverID);

        return print(json_encode($this->repoZen->buildRepoPaths(array_column($repos, 'text', 'value'))));
    }

    /**
     * 获取Azure DevOps项目
     * Ajax get Azure projects by server.
     *
     * @param  int    $azureID
     * @access public
     * @return void
     */
    public function ajaxGetAzureProjects($azureID)
    {
        $repositories     = $this->loadModel('azure')->apiGetProjects($azureID);
        $importedProjects = $this->repo->getImportedProjects($azureID);

        $options = array();
        $options[] = array('text' => '', 'value' => '');;
        foreach($repositories as $repository)
        {
            if(in_array($repository->id, $importedProjects)) continue;

            $options[] = array('text' => $repository->collectionName . '/' . $repository->project->name . '/' . $repository->name, 'value' => $repository->id);
        }

        return $options;
    }
}

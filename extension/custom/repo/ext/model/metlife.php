<?php

/**
 * 获取代码库的clone地址。
 * Get clone url.
 *
 * @param  object $repo
 * @access public
 * @return object
 */
public function getCloneUrl($repo)
{
    if(empty($repo->id)) return new stdclass();

    $url = new stdClass();
    if($repo->SCM == 'Subversion')
    {
        $url->svn = $repo->path;
    }
    elseif($repo->SCM == 'Gitlab')
    {
        $project = $this->loadModel('gitlab')->apiGetSingleProject($repo->gitService, (int)$repo->serviceProject);
        if(isset($project->id))
        {
            $url->http = $project->http_url_to_repo ?? '';
            $url->ssh  = $project->ssh_url_to_repo ?? '';
        }
    }
    elseif($repo->SCM == 'Azure')
    {
        $project = $this->loadModel('azure')->apiGetSingleProject($repo->gitService, $repo->azureCollectionName, $repo->azureProjectName, $repo->serviceProject);
        if(isset($project->id))
        {
            $url->http = $project->remoteUrl ?? '';
            $url->ssh  = $project->sshUrl ?? '';
        }
    }
    elseif($repo->SCM == 'Gitea')
    {
        $project = $this->loadModel('gitea')->apiGetSingleProject($repo->gitService, (string)$repo->serviceProject);
        if(isset($project->id))
        {
            $url->http = $project->clone_url;
            $url->ssh  = $project->ssh_url;
        }
    }
    elseif($repo->SCM == 'Gogs')
    {
        $project = $this->loadModel('gogs')->apiGetSingleProject($repo->gitService, (string)$repo->serviceProject);
        if(isset($project->id))
        {
            $url->http = $project->clone_url;
            $url->ssh  = $project->ssh_url;
        }
    }
    else
    {
        $this->scm = $this->app->loadClass('scm');
        $this->scm->setEngine($repo);
        $url = $this->scm->getCloneUrl();
    }

    return $url;
}

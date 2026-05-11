<?php

/**
 * 更新提交信息。
 * Update commit.
 *
 * @param  object $repo
 * @param  array  $commentGroup
 * @param  bool   $printLog
 * @access public
 * @return bool
 */
public function updateCommit($repo, $commentGroup, $printLog = true)
{
    $this->loadModel('repo');
    if(in_array($repo->SCM, $this->config->repo->notSyncSCM)) return false;

    /* Load module and print log. */
    if($printLog) $this->printLog("begin repo $repo->id");
    if(!$this->setRepo($repo)) return false;

    /* Get branches and commits. */
    $branches = $this->repo->getBranches($repo);
    $commits  = $repo->commits;

    $accountPairs = array();
    if($repo->SCM != 'Git' && $repo->SCM != 'Azure')
    {
        $scm           = strtolower($repo->SCM);
        $userList      = $this->loadModel($scm)->apiGetUsers((int)$repo->serviceHost);
        $accountIDPairs = $this->loadModel('pipeline')->getUserBindedPairs((int)$repo->serviceHost, $scm, 'openID,account');

        foreach($userList as $user) $accountPairs[$user->realname] = zget($accountIDPairs, $user->id, '');
    }

    /* Update code commit history. */
    foreach($branches as $branch)
    {
        if($printLog) $this->printLog("sync branch $branch logs.");
        $_COOKIE['repoBranch'] = $branch;

        if($printLog) $this->printLog("get this repo logs.");

        /* Ignore unsynced branch. */
        if($repo->synced != 1)
        {
            if($printLog) $this->printLog("Please init repo {$repo->name}");
            continue;
        }

        $logs = $this->repo->getUnsyncedCommits($repo);
        if(empty($logs)) continue;

        $lastInDB = $this->repo->getLatestCommit($repo->id);
        $version  = isset($lastInDB->commit) ? (int)$lastInDB->commit + 1 : 1;
        $commits += $this->saveCommits($repo, $branch, $logs, $version, $commentGroup, $accountPairs, $printLog);
    }

    $this->repo->updateCommitCount($repo->id, $commits);
    $this->dao->update(TABLE_REPO)->set('lastSync')->eq(helper::now())->where('id')->eq($repo->id)->exec();
    if($printLog) $this->printLog("\n\nrepo #" . $repo->id . ': ' . $repo->path . " finished");

    return !dao::isError();
}

/**
 * 设置代码库列表。
 * Set the repos.
 *
 * @access public
 * @return bool
 */
public function setRepos()
{
    $repos    = $this->loadModel('repo')->getListBySCM('Git,Gitlab,Gogs,Gitea,Azure');
    $gitRepos = array();
    $paths    = array();
    foreach($repos as $repo)
    {
        if(!isset($paths[$repo->path]))
        {
            unset($repo->acl);
            unset($repo->desc);
            $gitRepos[$repo->id] = $repo;
            $paths[$repo->path]  = $repo->path;
        }
    }

    if(empty($gitRepos)) echo "You must set one git repo.\n";

    $this->repos = $gitRepos;
    return true;
}

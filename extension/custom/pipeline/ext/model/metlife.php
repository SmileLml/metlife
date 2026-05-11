<?php

/**
 * 删除服务器。
 * Delete one record.
 *
 * @param  string $id   the id to be deleted
 * @param  string $type the action object
 * @access public
 * @return int|bool
 */
public function deleteByObject($id, $type = 'gitlab')
{
    if(in_array($type, array('gitlab', 'gitea', 'gogs', 'azure')))
    {
        $repo = $this->dao->select('*')->from(TABLE_REPO)
            ->where('deleted')->eq('0')
            ->andWhere('SCM')->eq(ucfirst($type))
            ->andWhere('serviceHost')->eq($id)
            ->fetch();
        if($repo) return false;
    }
    elseif($type == 'sonarqube')
    {
        $job = $this->dao->select('id,name,repo,deleted')->from(TABLE_JOB)
            ->where('frame')->eq('sonarqube')
            ->andWhere('server')->eq($id)
            ->andWhere('deleted')->eq('0')
            ->fetch();
        if($job) return false;
    }

    $server = $this->fetchByID($id);
    if(!$server) return false;

    $this->dao->update(TABLE_PIPELINE)->set('deleted')->eq(1)->where('id')->eq($id)->exec();

    $this->loadModel('action')->create($type, $id, 'deleted', '', $server->instanceID ? 0 : 1);
    return $this->dao->lastInsertID();
}

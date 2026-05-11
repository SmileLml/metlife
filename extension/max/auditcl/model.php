<?php
/**
 * The model file of auditcl module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     activity
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class auditclModel extends model
{
    /**
     * update a auditcl.
     *
     * @param  int    $auditclID
     * @access public
     * @return bool
     */
    public function update($auditclID)
    {
        $oldAuditcl = $this->getByID($auditclID);

        $auditcl = fixer::input('post')
            ->add('editedBy', $this->app->user->account)
            ->add('editedDate', helper::now())
            ->remove('process')
            ->get();

        if(!$auditcl->objectID)
        {
            dao::$errors['objectID'] = sprintf($this->lang->error->notempty, $this->lang->auditcl->activity);
            return false;
        }

        $this->dao->update(TABLE_AUDITCL)->data($auditcl)->autoCheck()->check('title', 'notempty')->where('id')->eq((int)$auditclID)->exec();

        if(!dao::isError())
        {
            $changes = common::createChanges($oldAuditcl, $auditcl);
            if(!empty($changes))
            {
                $actionID = $this->loadModel('action')->create('auditcl', $auditclID, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }

            return true;
        }

        return false;
    }

    /**
     * Batch create auditcl.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function batchCreate($groupID = 0)
    {
        $titleList = $this->post->title;
        $nowDate   = helper::now();

        $this->loadModel('action');

        foreach($titleList as $activityID => $titles)
        {
            foreach($titles as $title)
            {
                if(empty(trim($title))) continue;

                $auditcl = new stdClass();
                $auditcl->objectID      = $activityID;
                $auditcl->workflowGroup = $groupID;
                $auditcl->type          = 'process';
                $auditcl->objectType    = 'activity';
                $auditcl->title         = $title;
                $auditcl->createdBy     = $this->app->user->account;
                $auditcl->createdDate   = $nowDate;

                $this->dao->insert(TABLE_AUDITCL)->data($auditcl)->autoCheck()->exec();
                if(dao::isError()) return false;

                $auditclID = $this->dao->lastInsertID();
                $this->action->create('auditcl', $auditclID, 'Opened');
            }
        }
    }

    /**
     * batch update auditcls.
     *
     * @access public
     * @return void
     */
    public function batchUpdate()
    {
        $auditcls = $this->post->title;
        $account  = $this->app->user->account;
        $editDate = helper::now();

        foreach($auditcls as $id => $title)
        {
            if(empty(trim($title)))
            {
                dao::$errors[] = sprintf($this->lang->error->notempty, $this->lang->auditcl->title);
            }
        }

        if(dao::isError()) return false;

        foreach($auditcls as $id => $title)
        {
            $this->dao->update(TABLE_AUDITCL)
                 ->set('title')->eq($title)
                 ->set('editedBy')->eq($account)
                 ->set('editedDate')->eq($editDate)
                 ->where('id')->eq($id)->exec();
        }

        return true;
    }

    /**
     * Get auditcl by id.
     *
     * @param  int    $auditclID
     * @access public
     * @return object
     */
    public function getByID($auditclID)
    {
        return $this->dao->select('t1.*, t2.id AS activity, t2.name AS activityName, t3.id AS process, t3.name AS processName')->from(TABLE_AUDITCL)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.objectID = t2.id')
            ->leftJoin(TABLE_PROCESS)->alias('t3')->on('t2.process = t3.id')
            ->where('t1.id')->eq((int)$auditclID)->fetch();
    }

    /**
     * Get auditcl list.
     *
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $pager
     * @param  array  $activityKeys
     * @param  array  $outputKeys
     * @access public
     * @return object
     */
    public function getList($groupID = 0, $browseType = 'all', $processID = 0, $param = 0, $orderBy = 'id_desc', $pager = null)
    {
        $orderBy = 't1.' . $orderBy;
        if($browseType == 'bysearch') return $this->getBySearch($groupID, $param, $orderBy, $pager);

        return $this->dao->select('t1.*, t2.name as activity, t3.name as process')->from(TABLE_AUDITCL)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.objectID = t2.id')
            ->leftJoin(TABLE_PROCESS)->alias('t3')->on('t2.process = t3.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.workflowGroup')->eq($groupID)
            ->andWhere('t1.objectType')->ne('zoutput')
            ->beginIF($processID)->andWhere('t2.process')->eq($processID)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');
    }

    /**
     * Get auditcl list.
     *
     * @param  array $auditclIDList
     * @access public
     * @return array
     */
    public function getUpdateList($auditclIDList)
    {
        $auditclList = $this->dao->select('t1.*, t2.id AS activityID, t2.name AS activityName, t3.id AS processID, t3.name AS processName')->from(TABLE_AUDITCL)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.objectID = t2.id')
            ->leftJoin(TABLE_PROCESS)->alias('t3')->on('t2.process = t3.id')
            ->where('t1.id')->in($auditclIDList)
            ->fetchAll();

        $updateList = array();
        foreach($auditclList as $auditcl)
        {
            $updateList[$auditcl->processID][$auditcl->activityID][$auditcl->id] = $auditcl;
        }

        return $updateList;
    }

    /**
     * Get auditcl list by search.
     *
     * @param  int    $groupID
     * @param  int|string $queryID
     * @param  string $orderBy
     * @param  int    $pager
     * @access public
     * @return array
     */
    public function getBySearch($groupID = 0, $queryID = 0, $orderBy = 'id_desc', $pager = null)
    {
        if($queryID && $queryID != 'myQueryID')
        {
            $query = $this->loadModel('search')->getQuery($queryID);
            if($query)
            {
                $this->session->set('auditclQuery', $query->sql);
                $this->session->set('auditclForm', $query->form);
            }
            else
            {
                $this->session->set('auditclQuery', ' 1 = 1');
            }
        }
        else
        {
            if($this->session->auditclQuery == false) $this->session->set('auditclQuery', ' 1 = 1');
        }

        $auditclQuery = $this->session->auditclQuery;
        $auditclQuery = str_replace('`activity`', 't2.id', $auditclQuery);
        $auditclQuery = str_replace('`process`', 't3.id', $auditclQuery);
        $auditclQuery = preg_replace('/`(.*?)`/', 't1.$1', $auditclQuery);

        return $this->dao->select('t1.*, t2.name as activity, t3.name as process')->from(TABLE_AUDITCL)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.objectID = t2.id')
            ->leftJoin(TABLE_PROCESS)->alias('t3')->on('t2.process = t3.id')
            ->where($auditclQuery)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t1.objectType')->ne('zoutput')
            ->andWhere('t1.workflowGroup')->eq($groupID)
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');
    }

    /**
     * Get process group.
     *
     * @param  int    $groupID
     * @param  int    $processID
     * @param  string $orderBy
     * @access public
     * @return array
     */
    public function getProcessGroup($groupID = 0, $processID = 0, $orderBy = 't1.order_asc, t2.order_asc')
    {
        return $this->dao->select('t1.id AS processID, t1.name AS processName, t2.id AS activityID, t2.name AS activityName')
            ->from(TABLE_PROCESS)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.id = t2.process')
            ->where('t1.deleted')->eq(0)
            ->andWhere('t1.workflowGroup')->eq($groupID)
            ->beginIF($processID)->andWhere('t1.id')->eq($processID)->fi()
            ->orderBy($orderBy)
            ->fetchGroup('processID','activityID');
    }

    /**
     * Build Search Form.
     *
     * @param  int        $groupID
     * @param  int|string $queryID
     * @param  string     $actionURL
     * @access public
     * @return void
     */
    public function buildSearchForm($groupID = 0, $queryID = 0, $actionURL = '')
    {
        $this->config->auditcl->search['actionURL'] = $actionURL;
        $this->config->auditcl->search['queryID']   = $queryID;

        $this->config->auditcl->search['params']['activity']['values'] = $this->loadModel('activity')->getPairs($groupID);
        $this->config->auditcl->search['params']['process']['values']  = $this->loadModel('process')->getPairs($groupID);

        $this->loadModel('search')->setSearchParams($this->config->auditcl->search);
    }

    /**
     * 获取过程分类以及过程的树状结构。
     * Get process category and process tree.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getTree($groupID = 0)
    {
        $modulePairs = $this->dao->select('id,name')->from(TABLE_MODULE)
            ->where('deleted')->eq('0')
            ->andWhere('root')->eq($groupID)
            ->andWhere('type')->eq('process')
            ->orderBy('order_asc')
            ->fetchPairs();

        if(empty($modulePairs)) return array();

        $items = array();
        foreach($modulePairs as $id => $name)
        {
            $id   = "m_$id";
            $item = new stdclass();

            $item->id     = $id;
            $item->parent = 0;
            $item->name   = $name;
            $item->url    = '';
            $items[$id]   = $item;
        }

        $processPairs = $this->dao->select('id,name,module')->from(TABLE_PROCESS)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($groupID)
            ->orderBy('order_asc')
            ->fetchAll('id');

        foreach($processPairs as $id => $process)
        {
            $item = new stdclass();

            $item->id     = $id;
            $item->parent = "m_{$process->module}";
            $item->name   = $process->name;
            $item->url    = helper::createLink('auditcl', 'browse', "groupID={$groupID}&processID={$id}");
            $items[$id]   = $item;
        }

        return $items;
    }
}

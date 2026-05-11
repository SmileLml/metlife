<?php
/**
 * The model file of process module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2015 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Fangzhou Hu <hufangzhou@easycorp.ltd>
 * @package     process
 * @version     $Id$
 * @link        http://www.zentao.net
 */
?>
<?php
class processModel extends model
{
    /**
     * 创建过程。
     * Create a process.
     *
     * @param  object    $process
     * @access public
     * @return int|false
     */
    public function create($process)
    {
        $maxOrder = $this->dao->select("MAX(`order`) AS 'order'")->from(TABLE_PROCESS)->fetch('order');
        $process->order = $maxOrder ? $maxOrder + 1 : 1;

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->insert(TABLE_PROCESS)->data($process)
            ->autoCheck()
            ->batchCheck($this->config->process->create->requiredFields, 'notempty')
            ->checkIF(!empty($process->name), 'name', 'unique', "`workflowGroup` = {$process->workflowGroup} AND `deleted` = '0'")
            ->checkIF(!empty($process->abbr), 'abbr', 'unique', "`workflowGroup` = {$process->workflowGroup} AND `deleted` = '0'")
            ->exec();

        if(dao::isError()) return false;

        $processID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('process', $processID, 'Opened');

        return $processID;
    }

    /**
     * 批量创建过程。
     * Batch create process.
     *
     * @param  int    $groupID
     * @access public
     * @return bool
     */
    public function batchCreate($groupID)
    {
        $data = fixer::input('post')->get();
        $data = json_decode(json_encode($data), true);

        $hasName          = false;
        $processNamePairs = $this->dao->select('id,name')->from(TABLE_PROCESS)->where('workflowGroup')->eq($groupID)->fetchPairs('id');
        $processAbbrPairs = $this->dao->select('id,abbr')->from(TABLE_PROCESS)->where('workflowGroup')->eq($groupID)->fetchPairs('id');

        foreach($data['name'] as $index => $name)
        {
            if(empty($name)) continue;
            $hasName = true;

            foreach(explode(',', $this->config->process->create->requiredFields) as $field)
            {
                $field = trim($field);
                if($field && empty($data[$field][$index])) dao::$errors['message'] = sprintf($this->lang->error->notempty, $this->lang->process->$field);
            }

            if(in_array($name, $processNamePairs))
            {
                dao::$errors["name[$index]"] = sprintf($this->lang->error->repeat, $this->lang->process->name, $name);
                continue;
            }
            $processNamePairs[] = $name;
        }

        if($hasName)
        {
            foreach($data['abbr'] as $index => $abbr)
            {
                if(empty($abbr)) continue;
                if(in_array($abbr, $processAbbrPairs))
                {
                    dao::$errors["abbr[$index]"] = sprintf($this->lang->error->repeat, $this->lang->process->abbr, $abbr);
                    continue;
                }
                $processAbbrPairs[] = $abbr;
            }
        }
        if(dao::isError()) return false;

        $maxOrder = $this->dao->select("MAX(`order`) AS 'order'")->from(TABLE_PROCESS)->fetch('order');
        $maxOrder = $maxOrder ? $maxOrder + 1 : 1;

        $process = new stdClass();
        $process->createdBy     = $this->app->user->account;
        $process->createdDate   = helper::now();
        $process->workflowGroup = $groupID;

        $this->loadModel('action');
        foreach($data['name'] as $index => $name)
        {
            if(empty(trim($name))) continue;

            $process->name   = $name;
            $process->module = !empty($data['module'][$index]) ? $data['module'][$index] : '0';
            $process->abbr   = !empty($data['abbr'][$index])   ? $data['abbr'][$index]   : '';
            $process->desc   = !empty($data['desc'][$index])   ? $data['desc'][$index]   : '';
            $process->order  = $maxOrder ++;
            $this->dao->insert(TABLE_PROCESS)->data($process)->exec();

            $processID = $this->dao->lastInsertID();
            $this->action->create('process', $processID, 'Opened');
        }

        return !dao::isError();
    }

    /**
     * 根据过程ID获取过程。
     * Get a process details.
     *
     * @param  int         $processID
     * @access public
     * @return object|bool
     */
    public function getByID($processID)
    {
        $process = $this->dao->select('*')->from(TABLE_PROCESS)->where('id')->eq($processID)->fetch();
        if($process) $process = $this->loadModel('file')->replaceImgURL($process, 'desc');
        return $process;
    }

    /**
     * Get process list data.
     *
     * @param  int       $groupID
     * @param  string    $browseType bySearch|all
     * @param  int       $moduleID
     *
     * @param  int       $queryID
     * @param  string    $orderBy
     * @param  object    $pager
     * @access public
     * @return object
     */
    public function getList($groupID = 0, $browseType = 'all', $moduleID = 0, $queryID = 0, $orderBy = 'id_desc', $pager = null)
    {
        $processQuery = '';
        if($browseType == 'bysearch')
        {
            $query = $queryID ? $this->loadModel('search')->getQuery($queryID) : '';
            if($query)
            {
                $this->session->set('processQuery', $query->sql);
                $this->session->set('processForm', $query->form);
            }
            if($this->session->processQuery == false) $this->session->set('processQuery', ' 1=1');
            $processQuery = $this->session->processQuery;
        }

        $processList = $this->dao->select('*')->from(TABLE_PROCESS)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($groupID)
            ->beginIF($browseType == 'bysearch')->andWhere($processQuery)->fi()
            ->beginIF($browseType == 'bymodule')->andWhere('module')->eq($moduleID)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        return $processList;
    }

    /**
     * 根据过程ID列表获取过程。
     * Get processes by list.
     *
     * @param  array $processIdList
     * @access public
     * @return array
     */
    public function getByList($processIdList)
    {
        return $this->dao->select('*')->from(TABLE_PROCESS)->where('id')->in($processIdList)->orderBy('order_asc')->fetchAll('id');
    }

    /**
     * 获取过程键值对。
     * Get process pairs.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getPairs($groupID = 0)
    {
        return $this->dao->select('id, name')->from(TABLE_PROCESS)->where('deleted')->eq(0)->andWhere('workflowGroup')->eq($groupID)->fetchPairs();
    }

    /**
     * 获取模块以及模块下的流程数量。
     * Get module processes.
     *
     * @param  int    $rootID
     * @access public
     * @return array
     */
    public function getModuleProcesses($rootID)
    {
        return $this->dao->select('t1.name, t2.module, count(t2.id) AS count')->from(TABLE_MODULE)->alias('t1')
            ->leftJoin(TABLE_PROCESS)->alias('t2')->on('t1.id=t2.module')
            ->where('t1.root')->eq($rootID)
            ->andWhere('t1.type')->eq('process')
            ->andWhere('t2.deleted')->eq(0)
            ->groupBy('t2.module')
            ->fetchAll('module');
    }

    /**
     * Create a process link.
     *
     * @param  string $type
     * @param  object $module
     * @access public
     * @return object
     */
    public static function createProcessLink($type, $module)
    {
        $data = new stdclass();
        $data->id     = (string)$module->id;
        $data->parent = (string)$module->parent;
        $data->name   = $module->name;
        $data->url    = helper::createLink('process', 'browse', "groupID={$module->root}&browseType=bymodule&param={$module->id}");

        return $data;
    }

    /**
     * 更新过程。
     * Update a process.
     *
     * @param  object $process
     * @access public
     * @return bool
     */
    public function update($process)
    {
        $oldProcess = $this->fetchByID($process->id);

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->update(TABLE_PROCESS)->data($process)
            ->autoCheck()
            ->batchCheck($this->config->process->edit->requiredFields, 'notempty')
            ->checkIF(!empty($process->name), 'name', 'unique', "`id` != {$process->id} AND `workflowGroup` = {$oldProcess->workflowGroup} AND `deleted` = '0'")
            ->checkIF(!empty($process->abbr), 'abbr', 'unique', "`id` != {$process->id} AND `workflowGroup` = {$oldProcess->workflowGroup} AND `deleted` = '0'")
            ->where('id')->eq($process->id)
            ->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldProcess, $process);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('process', $process->id, 'Edited');
            $this->action->logHistory($actionID, $changes);
        }
        return !dao::isError();
    }

    /**
     * 批量更新过程。
     * Batch update process.
     *
     * @access public
     * @return bool
     */
    public function batchUpdate()
    {
        $this->loadModel('action');
        $data = fixer::input('post')->get();

        foreach($data->name as $id => $name)
        {
            if(empty(trim($name)))
            {
                dao::$errors["name[$id]"] = sprintf($this->lang->error->notempty, $this->lang->process->name);
            }
        }

        if(dao::isError()) return false;

        $idList       = array_keys($data->name);
        $oldProcesses = $this->getByList($idList);

        $process = new stdClass();
        $process->editedBy   = $this->app->user->account;
        $process->editedDate = helper::now();
        foreach($data->name as $id => $name)
        {
            $oldProcess = $oldProcesses[$id];

            $process->name     = $name;
            $process->module   = !empty($data->module[$id]) ? $data->module[$id] : '0';
            $process->abbr     = !empty($data->abbr[$id])   ? $data->abbr[$id]   : '';

            $this->dao->update(TABLE_PROCESS)->data($process)
                ->check('name', 'unique', "`workflowGroup` = {$oldProcess->workflowGroup} AND `deleted` = '0' AND `id` != {$id}")
                ->check('abbr', 'unique', "`workflowGroup` = {$oldProcess->workflowGroup} AND `deleted` = '0' AND `id` != {$id}")
                ->where('id')->eq($id)->exec();

            if(dao::isError()) return false;

            $changes = common::createChanges($oldProcess, $process);
            if(!empty($changes))
            {
                $actionID = $this->loadModel('action')->create('process', $id, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }
        }

        return !dao::isError();
    }

    /**
     * 维护分类。
     * Manage process module.
     *
     * @param  int    $rootID
     * @param  array  $modules
     * @access public
     * @return void
     */
    public function manageModule($rootID = 0, $modules = array())
    {
        /* 删掉不在post中的分类。*/
        $idList = array_column($modules, 'id');
        $idList = array_filter($idList);

        $this->dao->update(TABLE_MODULE)->set('deleted')->eq('1')->where('root')->eq($rootID)->andWhere('type')->eq('process')->andWhere('id')->notIn($idList)->exec();

        /* 检查重名。*/
        $names = array();
        foreach($modules as $module)
        {
            if(in_array($module->name, $names))
            {
                dao::$errors[] = sprintf($this->lang->process->moduleNameDuplicate, "'{$module->name}'");
                return false;
            }

            $names[] = $module->name;
        }

        $order = 10;
        foreach($modules as $module)
        {
            /* 已存在则更新name和order。*/
            if($module->id)
            {
                $data = new stdclass();
                $data->name  = $module->name;
                $data->order = $order;
                $this->dao->update(TABLE_MODULE)->data($data)->where('id')->eq($module->id)->exec();
            }
            else
            {
                /* 新增的分类。*/
                $data = new stdclass();
                $data->name  = $module->name;
                $data->root  = $rootID;
                $data->type  = 'process';
                $data->order = $order;
                $data->grade = 1;
                $this->dao->insert(TABLE_MODULE)->data($data)->exec();
                $moduleID = $this->dao->lastInsertID();
                $this->dao->update(TABLE_MODULE)->set('path')->eq(",$moduleID,")->where('id')->eq($moduleID)->exec();
            }

            $order += 10;
        }

        return !dao::isError();
    }

    /*
     * Build process search form.
     *
     * @param  string $actionURL
     * @param  int    $queryID
     * @access public
     * @return void
     */
    public function buildSearchForm($actionURL, $queryID)
    {
        $this->config->process->search['actionURL'] = $actionURL;
        $this->config->process->search['queryID']   = $queryID;

        $this->loadModel('search')->setSearchParams($this->config->process->search);
    }

    /*
     * Get activity list.
     *
     * @param  int    $processID
     * @access public
     * @return void
     */
    public function getActivityList($processID)
    {
        return $this->dao->select('id, name')->from(TABLE_ACTIVITY)->where('deleted')->eq(0)->andWhere('process')->eq($processID)->fetchPairs();
    }

    /**
     * 检查按钮操作权限。
     * Judge button if can clickable.
     *
     * @param  object $process
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($process, $action)
    {
        global $app;
        $action = strtolower($action);

        if(!empty($process->deleted)) return false;
        return true;
    }
}

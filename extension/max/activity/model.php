<?php
/**
 * The model file of activity module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     activity
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
?>
<?php
class activityModel extends model
{
    /**
     * 创建活动。
     * Create an activity.
     *
     * @param  object    $activity
     * @access public
     * @return int|false
     */
    public function create($activity)
    {
        $maxOrder = $this->dao->select("MAX(`order`) AS 'order'")->from(TABLE_ACTIVITY)->fetch('order');
        $activity->order = $maxOrder ? $maxOrder + 1 : 1;

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->insert(TABLE_ACTIVITY)->data($activity)
            ->autoCheck()
            ->batchCheck($this->config->activity->create->requiredFields, 'notempty')
            ->checkIF(!empty($activity->name), 'name', 'unique', "`workflowGroup` = {$activity->workflowGroup} AND `deleted` = '0'")
            ->exec();
        if(dao::isError()) return false;

        $activityID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('activity', $activityID, 'created');

        return $activityID;
    }

    /**
     * 批量创建活动。
     * Batch create activities.
     *
     * @param  int    $groupID
     * @access public
     * @return bool
     */
    public function batchCreate($groupID)
    {
        $data = fixer::input('post')->get();
        $data = json_decode(json_encode($data), true);

        $activityNamePairs = $this->dao->select('id,name')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($groupID)->fetchPairs('id');

        foreach($data['name'] as $index => $name)
        {
            if(empty($name)) continue;
            foreach(explode(',', $this->config->activity->create->requiredFields) as $field)
            {
                $field = trim($field);
                if($field && empty($data[$field][$index])) dao::$errors['message'] = sprintf($this->lang->error->notempty, $this->lang->activity->$field);
            }

            if(in_array($name, $activityNamePairs))
            {
                dao::$errors["name[$index]"] = sprintf($this->lang->error->repeat, $this->lang->activity->name, $name);
                continue;
            }
            $activityNamePairs[] = $name;
        }

        if(dao::isError()) return false;

        $maxOrder = $this->dao->select("MAX(`order`) AS 'order'")->from(TABLE_ACTIVITY)->fetch('order');
        $maxOrder = $maxOrder ? $maxOrder + 1 : 1;

        $activity = new stdclass();
        $activity->createdBy     = $this->app->user->account;
        $activity->createdDate   = helper::now();
        $activity->workflowGroup = $groupID;

        $this->loadModel('action');
        foreach($data['name'] as $i => $name)
        {
            if(empty(trim($name))) continue;

            $activity->process    = isset($data['process'][$i]) ? $data['process'][$index] : 0;
            $activity->name       = $name;
            $activity->optional   = $data['optional'][$i];
            $activity->tailorNorm = $data['tailorNorm'][$i];
            $activity->content    = $data['content'][$i];
            $activity->order      = $maxOrder ++;
            $this->dao->insert(TABLE_ACTIVITY)->data($activity)->exec();

            $activityID = $this->dao->lastInsertID();
            $this->action->create('activity', $activityID, 'created');
        }

        return !dao::isError();
    }

    /**
     * 根据活动ID获取活动。
     * Get an activity by id.
     *
     * @param  int         $activityID
     * @access public
     * @return object|bool
     */
    public function getByID($activityID)
    {
        $activity = $this->dao->select('*')->from(TABLE_ACTIVITY)->where('id')->eq($activityID)->fetch();
        if($activity) $activity = $this->loadModel('file')->replaceImgURL($activity, 'content');
        return $activity;
    }

    /**
     * 根据条件搜索活动。
     * Get an activity by search.
     *
     * @param  int    $groupID
     * @param  int    $queryID
     * @param  string $orderBy
     * @param  mixed  $pager
     * @access public
     * @return array
     */
    public function getBySearch($groupID, $queryID = 0, $orderBy = 'id_desc', $pager = null)
    {
        if((int)$queryID)
        {
            $query = $this->loadModel('search')->getQuery($queryID);
            if($query)
            {
                $this->session->set('activityQuery', $query->sql);
                $this->session->set('activityForm', $query->form);
            }
            else
            {
                $this->session->set('activityQuery', ' 1 = 1');
            }
        }
        else
        {
            if($this->session->activityQuery == false) $this->session->set('activityQuery', ' 1 = 1');
        }

        $activityQuery = $this->session->activityQuery;

        $activities =  $this->dao->select('*')->from(TABLE_ACTIVITY)
            ->where($activityQuery)
            ->andWhere('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($groupID)
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');

        return $activities;
    }

    /**
     * 获取活动的下拉选项。
     * Get activity options.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getOptions($groupID = 0)
    {
        $processGroup = $this->dao->select('t1.name AS pname, t1.id AS pid, t2.name AS aname, t2.id AS aid')->from(TABLE_PROCESS)->alias('t1')
            ->leftJoin(TABLE_ACTIVITY)->alias('t2')->on('t1.id = t2.process')
            ->where('t2.deleted')->eq('0')
            ->beginIF($groupID)->andWhere('t1.workflowGroup')->eq($groupID)->fi()
            ->orderBy('t2.order_asc')
            ->fetchGroup('pid');

        $items = array();
        foreach($processGroup as $activities)
        {
            foreach($activities as $activity)
            {
                $items[$activity->aid] = $activity->pname . '/' . $activity->aname;
            }
        }

        return $items;
    }

    /**
     * Get activity params.
     *
     * @access public
     * @return object
     */
    public function getParams($processID = '')
    {
        return $this->dao->select('id,name')->from(TABLE_ACTIVITY)
            ->where('deleted')->eq('0')
            ->beginIf($processID)->andWhere('process')->in($processID)->fi()
            ->fetchPairs();
    }

    /**
     * 获取活动列表。
     * Get activity list.
     *
     * @param  int    $groupID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  mixed  $pager
     * @access public
     * @return array
     */
    public function getList($groupID, $browseType = 'all', $param = 0, $withDeliverable = false, $orderBy = 'id_desc', $pager = null)
    {
        if($browseType == 'bysearch')
        {
            $activities = $this->getBySearch($groupID, $param, $orderBy, $pager);
        }
        else
        {
            $activities = $this->dao->select('*')->from(TABLE_ACTIVITY)
                ->where('deleted')->eq('0')
                ->andWhere('workflowGroup')->eq($groupID)
                ->beginIF($browseType == 'byprocess' && $param)->andWhere('process')->eq($param)->fi()
                ->orderBy($orderBy)
                ->page($pager)
                ->fetchAll('id');
        }

        if(!$withDeliverable) return $activities;

        $deliverables = $this->dao->select('id,activity')->from(TABLE_DELIVERABLE)
            ->where('deleted')->eq('0')
            ->andWhere('activity')->in(array_keys($activities))
            ->fetchGroup('activity');

        foreach($activities as $activity) $activity->hasDeliverable = !empty($deliverables[$activity->id]);

        return $activities;
    }

    /**
     * 根据活动ID列表获取活动。
     * Get activities by list.
     *
     * @param  array $activityIdList
     * @access public
     * @return array
     */
    public function getByList($activityIdList = array())
    {
        return $this->dao->select('*')->from(TABLE_ACTIVITY)
            ->where('deleted')->eq('0')
            ->andWhere('id')->in($activityIdList)
            ->orderBy('order_asc')
            ->fetchAll('id');
    }

    /**
     * 获取活动键值对。
     * Get activity pairs.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getPairs($groupID = 0, $processID = 0)
    {
        return $this->dao->select('id, name')->from(TABLE_ACTIVITY)
            ->where('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($groupID)
            ->beginIF($processID)->andWhere('process')->eq($processID)->fi()
            ->fetchPairs();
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
            $item->url    = helper::createLink('activity', 'browse', "groupID={$groupID}&browseType=byprocess&param={$id}");
            $items[$id]   = $item;
        }

        return $items;
    }

    /**
     * Get process pairs.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function getProcessPairs($groupID = 0)
    {
        return $this->dao->select('id, name')
            ->from(TABLE_PROCESS)
            ->where('deleted')->eq(0)
            ->andWhere('workflowGroup')->eq($groupID)
            ->fetchPairs();
    }

    /**
     * Get output list.
     *
     * @param  int    $activityID
     * @access public
     * @return void
     */
    public function getOutputPairs($activityID)
    {
        $outputList = $this->dao->select('id, name')->from(TABLE_ZOUTPUT)
            ->where('deleted')->eq(0)
            ->andwhere('activity')->eq($activityID)
            ->fetchPairs();

        return $outputList;
    }

    /**
     * 更新活动。
     * update an activity.
     *
     * @param  object $activity
     * @access public
     * @return bool
     */
    public function update($activity)
    {
        $oldActivity = $this->fetchByID($activity->id);

        $this->lang->error->unique = $this->lang->error->repeat;
        $this->dao->update(TABLE_ACTIVITY)->data($activity)
            ->autoCheck()
            ->batchCheck($this->config->activity->edit->requiredFields, 'notempty')
            ->checkIF(!empty($activity->name), 'name', 'unique', "`id` != {$activity->id} AND `workflowGroup` = {$oldActivity->workflowGroup} AND `deleted` = '0'")
            ->where('id')->eq($activity->id)
            ->exec();
        if(dao::isError()) return false;

        /* 活动从不可裁剪修改为可裁剪后，该活动下的交付物也修改为可裁剪。*/
        /* After the activity is changed from non-tailorable to tailorable, the deliverables under this activity are also modified to tailorable. */
        if($oldActivity->optional == 'no' && $activity->optional == 'yes')
        {
            $noTrimDeliverables = $this->getDeliverables($activity->id, 'noTrim');
            $this->dao->update(TABLE_DELIVERABLE)->set('trimmable')->eq('1')->where('id')->in(array_keys($noTrimDeliverables))->exec();
            $deliverableChange = array(array('field' => 'trimmable', 'old' => '0', 'new' => '1'));
            foreach(array_keys($noTrimDeliverables) as $deliverableID)
            {
                $deliverableActionID = $this->loadModel('action')->create('deliverable', $deliverableID, 'edited');
                $this->action->logHistory($deliverableActionID, $deliverableChange);
            }
        }

        $changes = common::createChanges($oldActivity, $activity);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('activity', $activity->id, 'edited');
            $this->action->logHistory($actionID, $changes);
        }
        return !dao::isError();
    }

    /**
     * 批量更新活动。
     * Batch update activities.
     *
     * @param  int    $groupID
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
                dao::$errors["name[$id]"] = sprintf($this->lang->error->notempty, $this->lang->activity->name);
            }
        }

        if(dao::isError()) return false;

        $idList        = array_keys($data->name);
        $oldActivities = $this->getByList($idList);

        $activity = new stdClass();
        $activity->editedBy   = $this->app->user->account;
        $activity->editedDate = helper::now();
        foreach($data->name as $id => $name)
        {
            $oldActivity = $oldActivities[$id];

            $activity->name       = $name;
            $activity->process    = !empty($data->process[$id]) ? $data->process[$id] : 0;
            $activity->optional   = !empty($data->optional[$id]) ? $data->optional[$id] : 'no';
            $activity->tailorNorm = !empty($data->tailorNorm[$id]) ? $data->tailorNorm[$id] : '';

            $this->dao->update(TABLE_ACTIVITY)->data($activity)
                ->check('name', 'unique', "`workflowGroup` = {$oldActivity->workflowGroup} AND `deleted` = '0' AND `id` != {$id}")
                ->where('id')->eq($id)->exec();

            $changes = common::createChanges($oldActivity, $activity);
            if(!empty($changes))
            {
                $actionID = $this->loadModel('action')->create('activity', $id, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }
        }

        return !dao::isError();
    }

    /**
     * Build search form.
     *
     * @param  int    $queryID
     * @param  string $actionURL
     * @access public
     * @return void
     */
    public function buildSearchForm($queryID = 0, $actionURL = '')
    {
        $this->config->activity->search['actionURL'] = $actionURL;
        $this->config->activity->search['queryID']   = $queryID;

        $this->loadModel('search')->setSearchParams($this->config->activity->search);
    }

    /**
     * Get deliverables by activity.
     * 获取活动下的交付物。
     *
     * @param  int    $activityID
     * @param  string $params
     * @access public
     * @return array
     */
    public function getDeliverables($activityID, $params = '')
    {
        return $this->dao->select('*')->from(TABLE_DELIVERABLE)
            ->where('activity')->eq($activityID)
            ->andWhere('deleted')->eq('0')
            ->beginIF($params == 'noTrim')->andWhere('trimmable')->eq('0')->fi()
            ->fetchAll('id');
    }

    /**
     * 检查按钮操作权限。
     * Judge button if can clickable.
     *
     * @param  object $activity
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($activity, $action)
    {
        global $app;
        $action = strtolower($action);

        if(!empty($activity->deleted)) return false;
        return true;
    }
}

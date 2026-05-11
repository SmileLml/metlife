<?php
/**
 * The model file of nc module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     nc
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class ncModel extends model
{
    /**
     * 获取不符合项列表。
     * Get NCs.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  object $pager
     * @param  int    $executionID
     * @access public
     */
    public function getNcs($projectID, $browseType = 'all', $param = 0, $orderBy = 'id_desc', $pager = null, $executionID = 0)
    {
        $project        = $this->loadModel('project')->fetchByID($projectID);
        $hasProcess     = $this->loadModel('workflowGroup')->hasFeature((int)$project->workflowGroup, 'process');
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');

        $this->loadModel('auditplan');
        $ncQuery = '';
        if($browseType == 'bysearch')
        {
            $query = $param ? $this->loadModel('search')->getQuery((int)$param) : '';
            if($query)
            {
                $this->session->set('ncQuery', $query->sql);
                $this->session->set('ncForm', $query->form);
            }

            if($this->session->ncQuery == false) $this->session->set('ncQuery', ' 1 = 1');

            $ncQuery = $this->session->ncQuery;
        }

        $actionIDList = array();
        if($browseType == 'assignedbyme')
        {
            $actionIDList = $this->dao->select('objectID')->from(TABLE_ACTION)
                 ->where('objectType')->eq('nc')
                 ->andWhere('action')->eq('assigned')
                 ->andWhere('actor')->eq($this->app->user->account)
                 ->fetchPairs('objectID', 'objectID');
        }

        $ncQuery = preg_replace_callback('/`([^`]+)`/', function ($matches) {
            return "t1." . $matches[0];
        }, $ncQuery);

        $ncs = $this->dao->select('t1.*, t2.objectID, t2.objectType, CASE WHEN t1.deliverable != 0 THEN t1.execution ELSE t2.execution END')->from(TABLE_NC)->alias('t1')
            ->leftjoin(TABLE_AUDITPLAN)->alias('t2')->on('t1.auditplan = t2.id')
            ->where('t1.project')->eq($projectID)
            ->andWhere('t1.deleted')->eq(0)
            ->beginIF(!$hasProcess)->andWhere('t2.objectType')->ne('activity')->fi()
            ->beginIF(!$hasDeliverable)->andWhere('t1.deliverable')->eq(0)->fi()
            ->beginIF($browseType == 'unclosed')->andWhere('t1.status')->ne('closed')->fi()
            ->beginIF($browseType == 'bysearch')->andWhere($ncQuery)->fi()
            ->beginIF($browseType == 'assignedtome')->andWhere('t1.assignedTo')->eq($this->app->user->account)->fi()
            ->beginIF($browseType == 'assignedbyme')->andWhere('t1.id')->in($actionIDList)->andWhere('t1.status')->ne('closed')->fi()
            ->beginIF($this->app->tab == 'execution' && $executionID)
            ->andWhere('t2.execution', true)->eq($executionID)
            ->orWhere('t1.execution')->eq($executionID)
            ->markRight(1)
            ->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        /* Process the sql, get the conditon partion, save it to session. */
        $this->loadModel('common')->saveQueryCondition($this->dao->get(), 'nc', false);

        $deliverables = array_column($ncs, 'deliverable');
        $deliverables = array_filter(array_unique($deliverables));
        $deliverables = $this->dao->select('id, name')->from(TABLE_DELIVERABLE)->where('id')->in($deliverables)->fetchPairs();
        foreach($ncs as $nc)
        {
            $nc->auditplan = $nc->deliverable ? $deliverables[$nc->deliverable] : $this->lang->auditplan->common . ' - ' . $nc->auditplan;
        }

        return $ncs;
    }

    /**
     * Build search form.
     *
     * @param  int    $projectID
     * @param  int    $queryID
     * @param  string $actionURL
     * @param  int    $executionID
     * @access public
     * @return void
     */
    public function buildSearchForm($projectID, $queryID, $actionURL, $executionID = 0)
    {
        $project = $this->loadModel('project')->fetchByID($projectID);

        $this->config->nc->search['queryID']   = $queryID;
        $this->config->nc->search['actionURL'] = $actionURL;
        if(empty($project->multiple)) unset($this->config->nc->search['fields']['execution'], $this->config->nc->search['params']['execution']);
        if(!empty($project->multiple)) $this->config->nc->search['params']['execution']['values'] = $this->loadModel('execution')->fetchPairs($projectID, 'all', false);
        $this->config->nc->search['params']['status']['values']    = $this->lang->nc->statusList;
        $this->config->nc->search['params']['auditplan']['values'] = $this->loadModel('auditplan')->getPairs($projectID, $executionID, 'all');

        $this->loadModel('search')->setSearchParams($this->config->nc->search);
    }

    /**
     * 创建不符合项。
     * Create NC.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($projectID)
    {
        $nc = fixer::input('post')->get();

        /* Check required fields. */
        foreach($nc as $field => $value)
        {
            if(strpos($this->config->nc->create->requiredFields, $field) !== false && empty(trim($value)))
            {
                dao::$errors[$field] = sprintf($this->lang->error->notempty, $this->lang->nc->$field);
            }
        }

        if(dao::isError()) return false;

        if($nc->objectType == 'auditplan')
        {
            $data = new stdclass();
            $data->auditplan   = $nc->auditplan;
            $data->listID      = $nc->listID;
            $data->result      = 'fail';
            $data->status      = 'normal';
            $data->comment     = $nc->title;
            $data->severity    = $nc->severity;
            $data->checkedBy   = $this->app->user->account;
            $data->checkedDate = helper::today();

            $this->dao->insert(TABLE_AUDITRESULT)->data($data)->exec();
            if(dao::isError()) return false;
        }

        /* Create NC*/
        $inserNc = new stdClass();
        $inserNc->project     = $projectID;
        $inserNc->auditplan   = $nc->auditplan ?? 0;
        $inserNc->deliverable = $nc->deliverable ?? 0;
        $inserNc->execution   = $nc->execution ?: 0;
        $inserNc->listID      = $nc->listID ?? 0;
        $inserNc->status      = 'active';
        $inserNc->severity    = $nc->severity;
        $inserNc->title       = $nc->title;
        $inserNc->type        = $nc->type;
        $inserNc->createdBy   = $this->app->user->account;
        $inserNc->createdDate = helper::now();

        if($nc->objectType == 'deliverable') $this->config->nc->create->requiredFields = str_replace(',auditplan,listID,', ',deliverable,', $this->config->nc->create->requiredFields);
        $this->dao->insert(TABLE_NC)->data($inserNc)->batchCheck($this->config->nc->create->requiredFields, 'notempty')->exec();
        if(dao::isError()) return false;

        $ncID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('nc', $ncID, 'Opened');
        if(dao::isError()) return false;

        if($nc->objectType == 'auditplan') $this->dao->update(TABLE_AUDITPLAN)->set('status')->eq('checking')->where('id')->eq($nc->auditplan)->exec();
    }

    /**
     * 获取不符合项。
     * Get NC by ID.
     *
     * @param  int    $ncID
     * @access public
     * @return object
     */
    public function getByID($ncID)
    {
        $nc = $this->dao->findByID($ncID)->from(TABLE_NC)->fetch();

        $auditplan      = $this->dao->select('objectID, objectType, execution')->from(TABLE_AUDITPLAN)->where('id')->eq($nc->auditplan)->fetch();
        $nc->objectID   = $auditplan->objectID ?? 0;
        $nc->objectType = $auditplan->objectType ?? '';
        $nc->execution  = $nc->execution ?? $auditplan->execution ?? 0;

        if($nc->objectType == 'activity')
        {
            $nc->objectTitle = $this->dao->select('name')->from(TABLE_ACTIVITY)->where('id')->eq($nc->objectID)->fetch('name');
        }
        elseif($nc->objectType == 'zoutput')
        {
            $nc->objectTitle = $this->dao->select('name')->from(TABLE_DELIVERABLE)->where('id')->eq($nc->objectID)->fetch('name');
        }

        $nc = $this->loadModel('file')->replaceImgURL($nc, 'desc');
        $nc->desc = $this->file->setImgSize($nc->desc);

        return $nc;
    }

    /**
     * 获取所有文档键值对。
     * Get all output pairs.
     *
     * @param  object $project
     * @access public
     * @return array
     */
    public function getAllOutputPairs($project)
    {
        return $this->dao->select('id, name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($project->workflowGroup)->fetchPairs();
    }

    /**
     * 更新不符合项。
     * Update NC.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function update($formData)
    {
        $oldNc = $this->getByID($formData->id);
        if(!empty($formData->uid)) $formData = $this->loadModel('file')->processImgURL($formData, $this->config->nc->editor->edit['id'], $formData->uid);

        if($formData->auditplan != $oldNc->auditplan)
        {
            $this->dao->update(TABLE_AUDITRESULT)->data(array('listID' => $formData->listID, 'auditplan' => $formData->auditplan))
                 ->where('listID')->eq($oldNc->listID)
                 ->andWhere('auditplan')->eq($oldNc->auditplan)
                 ->exec();

            $this->dao->update(TABLE_AUDITPLAN)->data(array('status' => 'wait'))->where('id')->eq($oldNc->auditplan)->exec();
            $this->dao->update(TABLE_AUDITPLAN)->data(array('status' => 'checked'))->where('id')->eq($formData->auditplan)->exec();
        }

        if(!empty($oldNc->deliverable)) $this->config->nc->edit->requiredFields = str_replace(',auditplan,listID,', ',deliverable,', $this->config->nc->edit->requiredFields);
        $this->dao->update(TABLE_NC)->data($formData, 'uid')->batchCheck($this->config->nc->edit->requiredFields, 'notempty')->where('id')->eq($formData->id)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldNc, $formData);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('nc', $formData->id, 'Edited');
            $this->action->logHistory($actionID, $changes);
        }

        if($oldNc->assignedTo != $formData->assignedTo) $this->action->create('nc', $formData->id, 'Assigned', '', $formData->assignedTo);

        return !dao::isError();
    }

    /**
     * 解决不符合项。
     * Resolve NC.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function resolve($formData)
    {
        $oldNc = $this->getByID($formData->id);
        $this->dao->update(TABLE_NC)->data($formData, 'uid')->where('id')->eq($formData->id)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldNc, $formData);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('nc', $formData->id, 'Resolved', '', $formData->resolution);
            $this->action->logHistory($actionID, $changes);
        }

        return !dao::isError();
    }

    /**
     * 激活不符合项。
     * Activate a nc.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function activate($formData)
    {
        $oldNc = $this->getByID($formData->id);
        $this->dao->update(TABLE_NC)->data($formData, 'comment,uid')->autoCheck()->where('id')->eq($formData->id)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldNc, $formData);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('nc', $formData->id, 'Activated', !empty($formData->comment) ? $formData->comment : '');
            $this->action->logHistory($actionID, $changes);
        }

        return !dao::isError();
    }

    /**
     * 关闭不符合项。
     * Close NC.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function close($formData)
    {
        $oldNc = $this->getByID($formData->id);
        $this->dao->update(TABLE_NC)->data($formData, 'comment,uid')->where('id')->eq($formData->id)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldNc, $formData);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('nc', $formData->id, 'Closed', !empty($formData->comment) ? $formData->comment : '');
            $this->action->logHistory($actionID, $changes);
        }
        return !dao::isError();
    }

    /**
     * 指派不符合项。
     * Assign NC.
     *
     * @param  object $formData
     * @access public
     * @return bool
     */
    public function assign($formData)
    {
        $oldNc = $this->getByID($formData->id);

        $this->dao->update(TABLE_NC)->data($formData, 'comment,uid')->autoCheck()->where('id')->eq($formData->id)->exec();
        if(dao::isError()) return false;

        $changes = common::createChanges($oldNc, $formData);
        if(!empty($changes))
        {
            $actionID = $this->loadModel('action')->create('nc', $formData->id, 'Assigned', !empty($formData->comment) ? $formData->comment : '', $formData->assignedTo);
            $this->action->logHistory($actionID, $changes);
        }
        return !dao::isError();
    }

    /**
     * 判断按钮是否可点击。
     * Check if the action is clickable.
     *
     * @param  object $object
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($object, $action)
    {
        $action = strtolower($action);

        if(!empty($object->deleted)) return false;

        if($action == 'resolve')  return $object->status == 'active';
        if($action == 'close')    return $object->status == 'resolved';
        if($action == 'activate') return $object->status != 'active';
        if($action == 'edit' && $object->createdBy == 'system') return false;

        return true;
    }

    /**
     * Get toList and ccList.
     *
     * @param  object $nc
     * @access public
     * @return array
     */
    public function getToAndCcList($nc)
    {
        return array($nc->assignedTo, '');
    }
}

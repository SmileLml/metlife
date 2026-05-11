<?php
/**
 * The control file of nc module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     nc
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class nc extends control
{
    /**
     * 公共操作。
     * Common action.
     *
     * @param  int    $projectID
     * @param  string $from
     * @access public
     * @return void
     */
    public function commonAction($projectID, $from = 'project')
    {
        if($from == 'project' || $from == 'execution') $this->loadModel($from)->setMenu($projectID);
    }

    /**
     * Browse no conformity.
     *
     * @param  int        $objectID
     * @param  string     $from
     * @param  string     $browseType
     * @param  int|string $param
     * @param  string     $orderBy
     * @param  int        $recTotal
     * @param  int        $recPerPage
     * @param  int        $pageID
     * @access public
     * @return void
     */
    public function browse($objectID = 0, $from = 'project', $browseType = 'unclosed', $param = 0, $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($objectID, $from);

        $browseType = strtolower($browseType);
        $this->app->loadClass('pager', $static = true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $projectID = $objectID;
        $queryID   = ($browseType == 'bysearch') ? (int)$param : 0;
        if($this->app->tab == 'execution')
        {
            $execution   = $this->loadModel('execution')->getByID($objectID);
            $executionID = $execution->id;
            $projectID   = $execution->project;
            $project     = $this->loadModel('project')->fetchByID($projectID);
            $ncs         = $this->nc->getNcs($projectID, $browseType, $queryID, $orderBy, $pager, $objectID);
        }
        else
        {
            $project     = $this->loadModel('project')->fetchByID($projectID);
            $executionID = 0;
            $ncs         = $this->nc->getNcs($objectID, $browseType, $queryID, $orderBy, $pager);
        }

        /* Build the search form. */
        $queryID   = $browseType == 'bysearch' ? (int)$param : 0;
        $actionURL = $this->createLink('nc', 'browse', "project=$objectID&from=$from&browseType=bySearch&param=myQueryID");
        $this->nc->buildSearchForm($projectID, $queryID, $actionURL, $executionID);

        $this->view->title       = $this->lang->nc->browse;
        $this->view->position[]  = $this->lang->nc->browse;
        $this->view->ncs         = $ncs;
        $this->view->from        = $from;
        $this->view->projectID   = $projectID;
        $this->view->executionID = $executionID;
        $this->view->objectID    = $objectID;
        $this->view->browseType  = $browseType;
        $this->view->orderBy     = $orderBy;
        $this->view->pager       = $pager;
        $this->view->param       = $param;
        $this->view->users       = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->project     = $project;
        $this->display();
    }

    /**
     * Create no conformity.
     *
     * @param  int    $projectID
     * @param  int    $auditplanID
     * @param  string $from
     * @param  string $type auditplan|deliverable
     * @access public
     * @return void
     */
    public function create($projectID = 0, $auditplanID = 0, $from = 'project', $type = 'auditplan')
    {
        $this->app->loadLang('auditplan');
        $this->commonAction($projectID, $from);

        $objectID    = $projectID;
        $executionID = 0;
        if($from == 'execution')
        {
            $execution   = $this->loadModel('execution')->fetchByID($projectID);
            $projectID   = $execution->project;
            $executionID = $execution->id;
        }

        if($_POST)
        {
            $this->nc->create($projectID);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            $isAjaxRequest = helper::isAjaxRequest('modal');
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $isAjaxRequest ? true : inlink('browse', "projectID=$objectID&from=$from"), 'closeModal' => $isAjaxRequest ? true : null));
        }

        $checkPairs = array();
        if($auditplanID)
        {
            $auditplan = $this->loadModel('auditplan')->fetchByID($auditplanID);
            if($auditplan)
            {
                $checkList = $this->auditplan->getCheckList($auditplan->project, $auditplan->id, $auditplan->objectType, $auditplan->objectID);
                foreach($checkList as $check) $checkPairs[$check->id] = $check->title;
            }
        }

        $project = $this->loadModel('project')->fetchByID($projectID);

        if($this->app->tab == 'execution' && !$executionID) $executionID = $this->session->execution;

        $this->view->title          = $this->lang->nc->create;
        $this->view->projectID      = $projectID;
        $this->view->executionID    = $executionID;
        $this->view->executions     = $this->loadModel('execution')->getPairs($projectID, 'sprint,stage', 'all');
        $this->view->auditplans     = $this->loadModel('auditplan')->getPairs($projectID, $executionID);
        $this->view->auditplanID    = $auditplanID;
        $this->view->checkPairs     = $checkPairs;
        $this->view->project        = $project;
        $this->view->users          = $this->project->getTeamMemberPairs($projectID);
        $this->view->type           = $type;
        $this->view->from           = $from;
        $this->view->deliverables   = $this->loadModel('deliverable')->getPairs($project->workflowGroup, '', 'all', $projectID);
        $this->view->hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');

        $this->display();
    }

    /**
     * 编辑不符合项。
     * Edit no conformity.
     *
     * @param  int    $ncID
     * @param  int    $executionID
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function edit($ncID, $executionID = 0, $auditplanID = 0)
    {
        $nc = $this->nc->getByID($ncID);
        $this->commonAction($this->app->tab == 'project' ? $nc->project : $nc->execution, $this->app->tab);

        if($_POST)
        {
            $formData = form::data($this->config->nc->form->edit)->add('id', $ncID)->get();
            $changes  = $this->nc->update($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('view', "ncID={$ncID}")));
        }

        $project    = $this->loadModel('project')->getByID($nc->project);
        $activities = $this->loadModel('activity')->getPairs($project->workflowGroup);
        $auditplan  = $this->loadModel('auditplan')->fetchByID($auditplanID ? $auditplanID : $nc->auditplan);
        $auditplans = array();
        if(!empty($auditplan))
        {
            $auditplans = $this->dao->select('id, objectID')->from(TABLE_AUDITPLAN)
                ->where('deleted')->eq(0)
                ->andWhere('project')->eq($auditplan->project)
                ->andWhere('execution')->eq($executionID ? $executionID : $auditplan->execution)
                ->andWhere('status')->eq('wait')
                ->andWhere('cycleType')->eq('noCycle')
                ->orWhere('id')->eq($auditplan->id)
                ->fetchPairs();

            foreach($auditplans as $id => $objectID)
            {
                $auditplans[$id] = zget($activities, $objectID, '');
                if(empty($auditplans[$id])) $auditplans[$id] = $this->lang->auditplan->common .' - ' . $id;
            }
        }

        $checkPairs = array();
        $checkList  = !empty($auditplan) ? $this->auditplan->getCheckList($auditplan->project, $auditplan->id, $auditplan->objectType, $auditplan->objectID) : array();
        foreach($checkList as $check) $checkPairs[$check->id] = $check->title;

        $this->view->title        = $this->lang->nc->edit;
        $this->view->nc           = $nc;
        $this->view->projectID    = $nc->project;
        $this->view->executionID  = $nc->execution;
        $this->view->project      = $this->loadModel('project')->fetchByID($nc->project);
        $this->view->users        = $this->project->getTeamMemberPairs($nc->project);
        $this->view->executions   = $this->loadModel('execution')->getPairs($nc->project, 'sprint,stage', 'all');
        $this->view->auditplan    = $auditplan;
        $this->view->auditplans   = $auditplans;
        $this->view->checkPairs   = $checkPairs;
        $this->view->deliverables = $this->loadModel('deliverable')->getPairs($project->workflowGroup, '', 'all', $nc->project, $nc->deliverable);
        $this->display();
    }

    /**
     * 解决不符合项。
     * Resolve NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function resolve($ncID)
    {
        $nc = $this->nc->getByID($ncID);
        if($_POST)
        {
            $formData = form::data($this->config->nc->form->resolve)->add('id', $ncID)->get();
            $this->nc->resolve($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title   = $this->lang->nc->resolve;
        $this->view->nc      = $nc;
        $this->view->actions = $this->loadModel('action')->getList('nc', $ncID);
        $this->view->members = $this->loadModel('project')->getTeamMemberPairs($nc->project);
        $this->view->users   = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->display();
    }

    /**
     * 激活不符合项。
     * Activate NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function activate($ncID)
    {
        $nc = $this->nc->getById($ncID);
        if($_POST)
        {
            $formData = form::data($this->config->nc->form->activate)->add('id', $ncID)->get();
            $this->nc->activate($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title = $this->lang->nc->activate;
        $this->view->users = $this->loadModel('project')->getTeamMemberPairs($nc->project);
        $this->view->nc    = $nc;
        $this->display();
    }

    /**
     * 指派不符合项。
     * Assign NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function assignTo($ncID)
    {
        $nc = $this->nc->getByID($ncID);

        if($_POST)
        {
            $formData = form::data($this->config->nc->form->assignTo)->add('id', $ncID)->get();
            $this->nc->assign($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title = $this->lang->nc->common . $this->lang->hyphen . $this->lang->nc->assignedTo;
        $this->view->nc    = $nc;
        $this->view->users = $this->loadModel('project')->getTeamMemberPairs($nc->project);

        $this->display();
    }

    /**
     * 查看不符合项。
     * View NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function view($ncID)
    {
        $this->loadModel('auditplan');
        $nc = $this->nc->getByID($ncID);
        $projectID = $this->app->tab == 'project' ? $nc->project : $nc->execution;
        $this->commonAction($projectID, $this->app->tab);

        $this->view->title       = $this->lang->nc->edit;
        $this->view->nc          = $nc;
        $this->view->projectID   = $nc->project;
        $this->view->executionID = $nc->execution;
        $this->view->users       = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->actions     = $this->loadModel('action')->getList('nc', $ncID);
        $this->view->executions  = $this->loadModel('execution')->getPairs($nc->project, 'sprint,stage', 'all');
        $this->view->preAndNext  = $this->loadModel('common')->getPreAndNextObject('nc', $ncID);
        $this->display();
    }

    /**
     * 导出不符合项。
     * Export NC.
     *
     * @param  int    $projectID
     * @param  string $from
     * @param  string $browseType
     * @param  string $orderBy
     * @access public
     * @return void
     */
    public function export($projectID = 0, $from = 'project', $browseType = 'all', $orderBy = 'id_desc')
    {
        $project = $this->loadModel('project')->fetchByID($projectID);
        if($_POST)
        {
            $this->loadModel('file');
            $ncLang   = $this->lang->nc;
            $ncConfig = $this->config->nc;

            /* Create field lists. */
            $fields = $this->post->exportFields ? $this->post->exportFields : explode(',', $ncConfig->list->exportFields);
            foreach($fields as $key => $fieldName)
            {
                $fieldName = trim($fieldName);
                $fields[$fieldName] = isset($ncLang->$fieldName) ? $ncLang->$fieldName : $fieldName;
                unset($fields[$key]);
            }
            if(empty($project->multiple)) unset($fields['execution']);

            /* Get ncs. */
            $sql = $this->session->ncQueryCondition;
            if($orderBy) $sql .= " ORDER BY " . strtr($orderBy, '_', ' ');

            $stmt       = $this->dbh->query($sql);
            $listIdList = array();
            while($row = $stmt->fetch())
            {
                $ncs[$row->id] = $row;

                if($row->listID) $listIdList[$row->listID] = $row->listID;
            }

            /* Get users, executions. */
            $this->app->loadLang('auditplan');

            $users = $this->loadModel('user')->getPairs('noletter');
            if($from == 'project')
            {
                $executions = $this->loadModel('execution')->getPairs($projectID, 'all', 'all');
            }
            elseif($from == 'execution')
            {
                $execution  = $this->loadModel('execution')->getByID($projectID);
                $executions = !empty($project->multiple) ? $this->loadModel('execution')->getPairs($execution->project, 'all', 'all') : array();
            }

            $checkList = array();
            if($listIdList) $checkList = $this->dao->select('id,title')->from(TABLE_AUDITCL)->where('id')->in($listIdList)->fetchPairs('id', 'title');

            $deliverables = array_column($ncs, 'deliverable');
            $deliverables = array_filter(array_unique($deliverables));
            $deliverables = $this->dao->select('id, name')->from(TABLE_DELIVERABLE)->where('id')->in($deliverables)->fetchPairs();

            foreach($ncs as $nc)
            {
                if($this->post->fileType == 'csv')
                {
                    $nc->desc = str_replace("<br />", "\n", $nc->desc);
                    $nc->desc = str_replace('"', '""', $nc->desc);
                    $nc->desc = str_replace('&nbsp;', ' ', $nc->desc);
                }

                /* fill some field with useful value. */
                $nc->execution = !isset($executions[$nc->execution]) ? '' : $executions[$nc->execution] . "(#$nc->execution)";
                $nc->auditplan = empty($nc->auditplan) ? '' : $this->lang->auditplan->common .' - ' . $nc->auditplan;
                $nc->listID    = empty($nc->listID) ? '' : zget($checkList, $nc->listID);

                if(!empty($nc->deliverable)) $nc->auditplan = zget($deliverables, $nc->deliverable, '');

                if(isset($ncLang->severityList[$nc->severity]))     $nc->severity   = $ncLang->severityList[$nc->severity];
                if(isset($ncLang->typeList[$nc->type]))             $nc->type       = $ncLang->typeList[$nc->type];
                if(isset($ncLang->statusList[$nc->status]))         $nc->status     = $ncLang->statusList[$nc->status];
                if(isset($ncLang->resolutionList[$nc->resolution])) $nc->resolution = $ncLang->resolutionList[$nc->resolution];

                if(!empty($users[$nc->assignedTo]))   $nc->assignedTo = zget($users, $nc->assignedTo) . "(#$nc->assignedTo)";
                if(!empty($users[$nc->createdBy]))    $nc->createdBy  = zget($users, $nc->createdBy);
                if(!empty($users[$nc->resolvedBy]))   $nc->resolvedBy = zget($users, $nc->resolvedBy);
                if(!empty($users[$nc->closedBy]))     $nc->closedBy   = zget($users, $nc->closedBy);

                if(helper::isZeroDate($nc->deadline))     $nc->deadline     = '';
                if(helper::isZeroDate($nc->resolvedDate)) $nc->resolvedDate = '';
                if(helper::isZeroDate($nc->activateDate)) $nc->activateDate = '';
                if(helper::isZeroDate($nc->closedDate))   $nc->closedDate   = '';

                $nc->title = htmlspecialchars_decode($nc->title, ENT_QUOTES);

                unset($nc->deleted);
            }

            $fieldWidths = array();
            $fieldWidths['object']      = '20';
            $fieldWidths['auditplan']   = '20';
            $fieldWidths['listID']      = '20';
            $fieldWidths['createdDate'] = '20';

            $this->post->set('fields', $fields);
            $this->post->set('rows', $ncs);
            $this->post->set('width', $fieldWidths);
            $this->post->set('kind', 'nc');
            $this->fetch('file', 'export2' . $this->post->fileType, $_POST);
        }

        unset($this->lang->exportTypeList['selected']);

        $fileName    = $this->lang->nc->common;
        $browseType  = zget($this->lang->nc->featureBar['browse'], $browseType, '');
        $fileName    = $project->name . $this->lang->dash . $browseType . $fileName;

        $this->view->title    = $this->lang->nc->export;
        $this->view->fileName = $fileName;
        $this->display();
    }

    /**
     * 关闭不符合项。
     * Close NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function close($ncID)
    {
        $nc = $this->nc->getByID($ncID);
        if($_POST)
        {
            $formData = form::data($this->config->nc->form->close)->add('id', $ncID)->get();
            $this->nc->close($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title   = $this->lang->nc->close;
        $this->view->nc      = $nc;
        $this->view->actions = $this->loadModel('action')->getList('nc', $ncID);
        $this->view->users   = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->display();
    }

    /**
     * 删除不符合项。
     * Delete NC.
     *
     * @param  int    $ncID
     * @access public
     * @return void
     */
    public function delete($ncID)
    {
        $this->nc->delete(TABLE_NC, $ncID);
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 获取检查计划键值对。
     * Get auditplan key-value pairs.
     *
     * @param  int    $projectID
     * @param  int    $executionID
     * @access public
     * @return void
     */
    public function ajaxGetAuditplan($projectID = 0, $executionID = 0)
    {
        $items      = [];
        $auditplans = $this->loadModel('auditplan')->getPairs($projectID, $executionID);
        foreach($auditplans as $id => $value) $items[] = array('value' => $id, 'text' => $value);
        return print(json_encode($items));
    }

    /**
     * 获取检查单键值对。
     * Get check item key-value pairs.
     *
     * @param  int    $auditplanID
     * @access public
     * @return void
     */
    public function ajaxGetCheckList($auditplanID = 0)
    {
        $items     = [];
        $auditplan = $this->loadModel('auditplan')->fetchByID($auditplanID);
        $checkList = $this->auditplan->getCheckList($auditplan->project, $auditplanID, $auditplan->objectType, $auditplan->objectID);
        foreach($checkList as $check) $items[] = array('value' => $check->id, 'text' => $check->title);
        return print(json_encode($items));
    }
}

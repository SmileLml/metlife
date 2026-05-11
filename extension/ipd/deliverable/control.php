<?php
class deliverable extends control
{
    /**
     * 通用操作
     * Common action
     *
     * @param int $groupID
     * @access public
     * @return void
     */
    public function commonAction($groupID)
    {
        $this->view->hasProcess     = $this->loadModel('workflowgroup')->hasFeature($groupID, 'process');
        $this->view->hasDeliverable = $this->loadModel('workflowgroup')->hasFeature($groupID, 'deliverable');
    }

    /**
     * 交付物列表。
     * Browse deliverables.
     *
     * @param int    $groupID
     * @param string $browseType
     * @param int    $param
     * @param string $orderBy
     * @param int    $recTotal
     * @param int    $recPerPage
     * @param int    $pageID
     * @access public
     * @return void
     */
    public function browse($groupID = 0, $browseType = 'all', $param = 0, $orderBy = 'id_asc', $recTotal = 0, $recPerPage = 0, $pageID = 1)
    {
        $this->commonAction($groupID);
        $this->app->loadClass('pager', true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $queryID   = $browseType == 'bysearch' ? (int)$param : 0;
        $actionURL = $this->createLink('deliverable', 'browse', "groupID=$groupID&browseType=bysearch&queryID=myQueryID&orderBy=$orderBy&recTotal=$recTotal&recPerPage=$recPerPage&pageID=$pageID");
        $this->deliverable->buildBrowseSearchForm($groupID, $queryID, $actionURL);

        $modulePairs  = array();
        $deliverables = $this->deliverable->getList($groupID, $browseType, $param, $orderBy, $pager);
        foreach($deliverables as $deliverable) $modulePairs[$deliverable->module][] = $deliverable;

        $this->view->title        = $this->lang->deliverable->common;
        $this->view->deliverables = $deliverables;
        $this->view->modulePairs  = $modulePairs;
        $this->view->orderBy      = $orderBy;
        $this->view->pager        = $pager;
        $this->view->browseType   = $browseType;
        $this->view->param        = $param;
        $this->view->groupID      = $groupID;
        $this->view->moduleID     = $browseType == 'bymodule' ? $param : 0;
        $this->view->moduleTree   = $this->loadModel('tree')->getTreeMenu($groupID, 'deliverable', 0, array('treeModel', 'createDeliverableLink'), 'bymodule', 0);
        $this->view->modules      = $this->loadModel('tree')->getOptionMenu($groupID, 'deliverable');
        $this->view->users        = $this->loadModel('user')->getPairs('noclosed|nodeleted|noletter');
        $this->view->activities   = $this->loadModel('activity')->getOptions($groupID);
        $this->view->stageList    = $this->deliverable->buildStageList($groupID);
        $this->display();
    }

    /**
     * 创建交付物。
     * Create deliverable.
     *
     * @param int $groupID
     * @access public
     * @return void
     */
    public function create($groupID = 0, $moduleID = 0)
    {
        $this->commonAction($groupID);
        if($_POST)
        {
            if(empty(array_filter($_POST['stage']))) return $this->send(array('result' => 'fail', 'message' => $this->lang->deliverable->stageMustBeSelected));

            $deliverable = $this->deliverableZen->buildDeliverableForCreate($groupID);
            $template    = $this->post->template;
            $stages      = $this->post->stage;
            $requires    = $this->post->required;

            /* 设计类型的交付物需要显示系统列表。 */
            if($deliverable->module)
            {
                $module = $this->deliverable->fetchByID((int)$deliverable->module, 'module');
                if($module && $module->extra == 'design') $deliverable->systemList = 1;
            }

            $this->deliverable->create($deliverable, $template, $stages, $requires);

            if(dao::isError())  return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->sendSuccess(array('load' => inlink('browse', "groupID=$groupID")));
        }

        $this->view->title         = $this->lang->deliverable->create;
        $this->view->stageList     = $this->deliverable->buildStageList($groupID);
        $this->view->groupID       = $groupID;
        $this->view->group         = $this->loadModel('workflowgroup')->getByID($groupID);
        $this->view->activities    = $this->loadModel('activity')->getOptions($groupID);
        $this->view->otherActivity = $this->dao->select('id,optional')->from(TABLE_ACTIVITY)->where('workflowGroup')->eq($groupID)->andWhere('name')->eq($this->lang->other)->fetch();
        $this->view->modules       = $this->loadModel('tree')->getOptionMenu($groupID, 'deliverable');
        $this->view->designModule  = $this->dao->select('id')->from(TABLE_MODULE)->where('root')->eq($groupID)->andWhere('extra')->eq('design')->fetch('id');
        $this->view->moduleID      = $moduleID;
        $this->display();
    }

    /**
     * 编辑交付物。
     * Edit deliverable.
     *
     * @param int     $id
     * @access public
     * @return void
     */
    public function edit($id)
    {
        if($_POST)
        {
            if(empty(array_filter($_POST['stage']))) return $this->send(array('result' => 'fail', 'message' => $this->lang->deliverable->stageMustBeSelected));

            $deliverable = $this->deliverableZen->buildDeliverableForEdit($id);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $template = $this->post->template;
            $stages   = $this->post->stage;
            $requires = $this->post->required;

            $this->deliverable->update($id, $deliverable, $template, $stages, $requires);
            if(dao::isError())  return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->sendSuccess(array('load' => inlink('view', "id=$id")));
        }

        $deliverable = $this->deliverable->getByID($id);
        $deliverable->template = $this->deliverable->decodeTemplate($deliverable->template, 'edit');

        $this->commonAction($deliverable->workflowGroup);

        $this->view->title       = $this->lang->deliverable->edit;
        $this->view->deliverable = $deliverable;
        $this->view->stageList   = $this->deliverable->buildStageList($deliverable->workflowGroup);
        $this->view->activities  = $this->loadModel('activity')->getOptions($deliverable->workflowGroup);
        $this->view->modules     = $this->loadModel('tree')->getOptionMenu($deliverable->workflowGroup, 'deliverable');
        $this->view->groupID     = (int)$deliverable->workflowGroup;
        $this->view->activity    = $this->activity->getByID($deliverable->activity);
        $this->display();
    }

    /**
     * 交付物详情页。
     * Deliverable view.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function view($id)
    {
        $deliverable = $this->deliverable->getByID($id);
        $deliverable->template = $this->deliverable->decodeTemplate($deliverable->template, 'view');

        $this->commonAction($deliverable->workflowGroup);

        $this->view->title       = $this->lang->deliverable->view;
        $this->view->deliverable = $deliverable;
        $this->view->stageList   = $this->deliverable->buildStageList($deliverable->workflowGroup);
        $this->view->users       = $this->loadModel('user')->getPairs('noletter');
        $this->view->modules     = $this->loadModel('tree')->getOptionMenu($deliverable->workflowGroup, 'deliverable');
        $this->view->activities  = $this->loadModel('activity')->getOptions($deliverable->workflowGroup);
        $this->view->groupID     = $deliverable->workflowGroup;
        $this->view->group       = $this->loadModel('workflowgroup')->getByID((int)$deliverable->workflowGroup);
        $this->display();
    }

    /**
     * 删除交付物详。
     * Delete deliverable.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function delete($id)
    {
        $oldDeliverable = $this->deliverable->getByID($id);
        $this->deliverable->delete(TABLE_DELIVERABLE, $id);
        $approvals = $this->dao->select('id')->from(TABLE_APPROVALFLOWOBJECT)->where('objectType')->eq('deliverable')->andWhere('objectID')->eq($id)->fetchPairs();
        $this->dao->delete()->from(TABLE_APPROVALFLOWOBJECT)->where('id')->in($approvals)->exec();
        $this->dao->delete()->from(TABLE_REVIEWCL)->where('object')->in($approvals)->andWhere('workflowGroup')->eq($oldDeliverable->workflowGroup)->exec();
        return $this->sendSuccess(array('load' => inlink('browse', "groupID={$oldDeliverable->workflowGroup}")));
    }

    /**
     * 启用交付物。
     * Enable deliverable.
     *
     * @param int $id
     * @access public
     * @return void
     */
    public function enable($id)
    {
        $deliverable = $this->deliverable->fetchByID($id);
        if(!$deliverable->module || !$deliverable->activity)
        {
            $editUrl        = $this->createLink('deliverable', 'edit', "id=$id");
            $confirmActions = array(array('btnType' => 'primary', 'class' => 'btn-wide', 'key' => 'confirm', 'text' => $this->lang->deliverable->toEdit), array('class' => 'btn-wide', 'key' => 'cancel', 'text' => $this->lang->cancel));
            $confirmProps   = json_encode(array('message' => $this->lang->deliverable->confirmEnable, 'actions' => $confirmActions));
            return $this->send(array('result' => 'fail', 'callback' => "zui.Modal.confirm($confirmProps).then((res) => {if(res) openUrl('$editUrl');});"));
        }

        $this->dao->update(TABLE_DELIVERABLE)->set('status')->eq('enabled')->where('id')->eq($id)->exec();
        $this->loadModel('action')->create('deliverable', $id, 'enabled');
        return $this->sendSuccess(array('load' => true));
    }

    /**
     * 停用交付物。
     * Disable deliverable.
     *
     * @param int $id
     * @access public
     * @return void
     */
    public function disable($id)
    {
        $this->dao->update(TABLE_DELIVERABLE)->set('status')->eq('disabled')->where('id')->eq($id)->exec();
        $this->loadModel('action')->create('deliverable', $id, 'disabled');
        return $this->sendSuccess(array('load' => true));
    }

    /**
     * 获取交付物活动选项。
     * Get deliverable activity options.
     *
     * @param  int   $groupID
     * @access public
     * @return void
     */
    public function ajaxGetActivityOptions($groupID = 0)
    {
        $items      = array();
        $activities = $this->loadModel('activity')->getOptions($groupID);

        foreach($activities as $id => $name)
        {
            $items[] = array('text' => $name, 'value' => $id);
        }

        return print(json_encode($items));
    }

    /**
     * 获取活动的可裁剪性。
     * Get activity's timmable.
     *
     * @param int $activityID
     * @access public
     * @return void
     */
    public function ajaxGetActivityOptional($activityID = 0)
    {
        $activity = $this->loadModel('activity')->getByID($activityID);
        return print($activity && $activity->optional == 'yes' ? '1' : '0');
    }
}

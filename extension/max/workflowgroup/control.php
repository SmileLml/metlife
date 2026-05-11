<?php
/**
 * The control file of workflowgroup module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2024 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Gang Liu <liugang@chandao.com>
 * @package     workflowgroup
 * @link        https://www.zentao.net
 */
class workflowgroup extends control
{
    /**
     * 工作流产品流程列表。
     * The product workflow list.
     *
     * @param  string $browseType normal|all|pause
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
    *  @param  int    $pageID
     * @access public
     * @return void
     */
    public function product($browseType = 'all', $orderBy = '', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->app->loadLang('workflow');
        $this->app->loadClass('pager', true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title      = $this->lang->workflowgroup->product;
        $this->view->groups     = $this->workflowgroup->getList('product', $orderBy, $pager, $browseType);
        $this->view->pager      = $pager;
        $this->view->orderBy    = $orderBy;
        $this->view->browseType = $browseType;
        $this->display();
    }

    /**
     * 工作流项目流程列表。
     * The project workflow list.
     *
     * @param  string $browseType normal|all|pause
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
    *  @param  int    $pageID
     * @access public
     * @return void
     */
    public function project($browseType = 'all', $orderBy = '', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->app->loadLang('workflow');
        $this->app->loadClass('pager', true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        $this->view->title      = $this->lang->workflowgroup->project;
        $this->view->groups     = $this->workflowgroup->getList('project', $orderBy, $pager, $browseType);
        $this->view->pager      = $pager;
        $this->view->orderBy    = $orderBy;
        $this->view->browseType = $browseType;
        $this->display();
    }

    /**
     * 创建一个流程模板。
     * Create a workflowgroup.
     *
     * @param  string $type     product 产品流程模板 | project 项目流程模板
     * @access public
     * @return void
     */
    public function create($type)
    {
        if($_POST)
        {
            $group = form::data($this->config->workflowgroup->form->create)
                ->add('type', $type)
                ->add('createdBy', $this->app->user->account)
                ->add('createdDate', helper::now())
                ->get();
            $groupID = $this->workflowgroup->create($group);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('workflowgroup', $groupID, 'created');
            if($type == 'product')
            {
                $url = helper::createLink('workflowgroup', 'design', "id=$groupID");
            }
            else
            {
                $url = in_array($this->config->edition, array('max', 'ipd')) ? helper::createLink('workflowgroup', 'report', "id=$groupID") : helper::createLink('workflowgroup', 'design', "id=$groupID");
            }
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $url));
        }

        $this->view->title = $this->lang->workflowgroup->create;
        $this->view->type  = $type;
        $this->display();
    }

    /**
     * 编辑一个流程模板。
     * Edit a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function edit($id)
    {
        $oldGroup = $this->workflowgroup->getByID($id);

        if($_POST)
        {
            $group = form::data($this->config->workflowgroup->form->edit)
                ->add('editedBy', $this->app->user->account)
                ->add('editedDate', helper::now())
                ->get();
            $changes = $this->workflowgroup->update($group, $oldGroup);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if($changes)
            {
                $actionID = $this->loadModel('action')->create('workflowgroup', $id, 'edited');
                $this->action->logHistory($actionID, $changes);
            }
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->title = $this->lang->workflowgroup->edit;
        $this->view->group = $oldGroup;
        $this->display();
    }

    /**
     * 复制一个流程模板。
     * Copy a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function copy($id)
    {
        $oldGroup = $this->workflowgroup->getByID($id);

        if($_POST)
        {
            $group = form::data($this->config->workflowgroup->form->create)
                ->add('type', 'project')
                ->add('createdBy', $this->app->user->account)
                ->add('createdDate', helper::now())
                ->add('disabledFeatures', $oldGroup->disabledFeatures)
                ->add('disabledModules', $oldGroup->disabledModules)
                ->get();

            $this->workflowgroup->copy($id, $group);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->title = $this->lang->workflowgroup->copy;
        $this->view->group = $oldGroup;
        $this->display();
    }

    /**
     * 查看一个流程模板。
     * View a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function view($id)
    {
        $this->view->title   = $this->lang->workflowgroup->view;
        $this->view->actions = $this->loadModel('action')->getList('workflowgroup', $id);
        $this->view->group   = $this->workflowgroup->getByID($id);
        $this->view->groupID = $id;
        $this->display();
    }

    /**
     * 删除一个流程模板。
     * Delete a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function delete($id)
    {
        $this->workflowgroup->delete(TABLE_WORKFLOWGROUP, $id);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        $this->dao->update(TABLE_PROJECT)->set('status')->eq('closed')->where('workflowGroup')->eq($id)->andWhere('isTpl')->eq('1')->exec(); // 删除流程时，将项目模板也设置为停用 deleted flow also disabled project template

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 发布一个流程模板。
     * Release a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function release($id)
    {
        $this->workflowgroup->changeStatus($id, 'normal');
        $this->loadModel('action')->create('workflowgroup', $id, 'released');
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 停用一个流程模板。
     * Deactivate a workflowgroup.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function deactivate($id)
    {
        $this->workflowgroup->changeStatus($id, 'pause');
        $this->dao->update(TABLE_PROJECT)->set('status')->eq('closed')->where('workflowGroup')->eq($id)->andWhere('isTpl')->eq('1')->exec(); // 停用流程时，将项目模板也设置为停用 disabled flow also disabled project template
        $this->loadModel('action')->create('workflowgroup', $id, 'deactivated');
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 功能开关。
     * Feature switch.
     *
     * @param  int    $id
     * @access public
     * @return void
     */
    public function setModule($id)
    {
        $this->app->loadLang('admin');
        $group = $this->workflowgroup->getByID($id);
        if(empty($group)) return false;

        if(strtolower($this->server->request_method) == "post")
        {
            $model            = in_array($group->projectModel, array('scrum', 'agileplus')) ? 'scrum' : 'waterfall';
            $features         = $this->post->features ? $this->post->features : [];
            $disabledFeatures = '';
            foreach($this->config->workflowgroup->featureGroup[$model] as $feature)
            {
                if(!in_array($feature, $features))
                {
                    $disabledFeatures .= $feature . ',';
                }
            }

            $disabledFeatures = trim($disabledFeatures, ',');
            $this->dao->update(TABLE_WORKFLOWGROUP)->set('disabledFeatures')->eq($disabledFeatures)->where('id')->eq($id)->exec();

            /* 关闭项目变更后将交付物解冻。*/
            if(strpos(",$disabledFeatures,", ",change,") !== false)
            {
                $deliverableReviewPairs = $this->dao->select('t1.id, t1.review')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
                    ->leftJoin(TABLE_PROJECT)->alias('t2')->on('t1.project = t2.id')
                    ->where('t2.workflowGroup')->eq($id)
                    ->fetchPairs('id');
                if(!empty($deliverableReviewPairs)) $this->loadModel('deliverable')->setFrozen(array_filter($deliverableReviewPairs), '', 'all');
            }

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->title   = $this->lang->workflowgroup->setModule;
        $this->view->group   = $group;
        $this->view->groupID = $id;
        $this->display();
    }

    /**
     * 设计流程模板。
     * Design workflowgroup.
     *
     * @param  int    $id
     * @param  string $orderBy
     * @access public
     * @return void
     */
    public function design($id, $orderBy = 'id')
    {
        $group = $this->workflowgroup->getByID($id);
        if(empty($group)) return false;

        $this->session->set('workflowList', $this->app->getURI());

        $apps = $this->loadModel('workflow')->getApps();
        $apps['project'] = $this->lang->project->common;

        $this->view->title   = $this->lang->workflowgroup->design;
        $this->view->group   = $group;
        $this->view->groupID = $id;
        $this->view->apps    = $apps;
        $this->view->flows   = $this->workflowgroup->getFlows($group, $orderBy);
        $this->view->orderBy = $orderBy;
        $this->display();
    }

    /**
     * 设置专属流程。
     * Set exclusive flow.
     *
     * @param  int    $flowID
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function setExclusive($flowID, $groupID)
    {
        $this->workflowgroup->setExclusive($flowID, $groupID);
        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 启用流程
     * Activate flow.
     *
     * @param  string $module
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function activateFlow($module, $groupID)
    {
        $group = $this->workflowgroup->getByID($groupID);

        $disabledModules = explode(',', $group->disabledModules);
        foreach($disabledModules as $i => $disabledModule)
        {
            if($disabledModule == $module) unset($disabledModules[$i]);
        }
        $this->dao->update(TABLE_WORKFLOWGROUP)->set('disabledModules')->eq(implode(',', $disabledModules))->where('id')->eq($groupID)->exec();

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 停用流程
     * Activate flow.
     *
     * @param  string $module
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function deactivateFlow($module, $groupID)
    {
        $group = $this->workflowgroup->getByID($groupID);

        $disabledModules   = explode(',', $group->disabledModules);
        $disabledModules[] = $module;
        $this->dao->update(TABLE_WORKFLOWGROUP)->set('disabledModules')->eq(implode(',', array_unique($disabledModules)))->where('id')->eq($groupID)->exec();

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 动态获取流程的下拉菜单。
     * Ajax get drop menu.
     *
     * @param  int    $objectID
     * @access public
     * @return void
     */
    public function ajaxGetDropMenu($objectID, $module, $method)
    {
        $workflowGroup  = $this->workflowgroup->fetchByID((int)$objectID);
        $workflowGroups = $this->workflowgroup->getPairs($workflowGroup->type, 'all', 1, 'all', 'all', '', '0', 'kanban');

        ksort($workflowGroups);
        if(!isset($workflowGroups[$workflowGroup->id]))
        {
            $workflowGroups[$workflowGroup->id] = $workflowGroup->name;
        }

        if($workflowGroup->type == 'product')
        {
            $url = helper::createLink('workflowgroup', 'design', "id={id}");
        }
        else
        {
            $url = in_array($this->config->edition, array('max', 'ipd')) ? helper::createLink('workflowgroup', 'report', "id={id}") : helper::createLink('workflowgroup', 'design', "id={id}");
        }

        $this->view->link           = $url;
        $this->view->workflowGroups = $workflowGroups;
        $this->view->currentGroupID = $objectID;
        $this->view->groupsPinyin   = common::convert2Pinyin($workflowGroups);
        $this->display();
    }

    /**
     * 设计工作流。
     * Design Flow.
     *
     * @param  int    $groupID
     * @param  string $flowModule
     * @param  int    $flowBuildin
     * @access public
     * @return void
     */
    public function designFlow($groupID, $flowModule, $flowBuildin)
    {
        if(empty($flowBuildin))
        {
            echo $this->fetch('workflow', 'ui', "module=$flowModule&method=create&groupID=$groupID");
        }
        else
        {
            echo $this->fetch('workflowfield', 'browse', "module=$flowModule&orderBy=order&groupID=$groupID");
        }
    }
}

<?php
/**
 * The control file of projectchange module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2025 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Tingting Dai <daitingting@easycorp.ltd>
 * @package     projectchange
 * @link        https://www.zentao.net
 */
class projectchange extends control
{
    /**
     * 设置导航菜单和权限。
     * Common action.
     *
     * @param  int    $projectID
     * @param  object $projectchange
     * @access public
     * @return void
     */
    public function commonAction($projectID, $projectchange = null)
    {
        $this->loadModel('project')->setMenu($projectID);

        /* 按钮无法点击但通过链接强制访问或发起请求的都跳转到列表页面。 */
        /* Redirecting to the list page when directly accessing a link or making a request. */
        if($projectchange && !$this->projectchange->isClickable($projectchange, $this->app->methodName))
        {
            if($_POST) return $this->send(array('result' => 'success', 'load' => inlink('browse', "projectID={$projectID}")));
            $this->locate(inlink('browse', "project={$projectID}"));
        }
    }

    /**
     * 项目变更列表。
     * Browse project change.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID, $browseType = 'all', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($projectID);

        $this->session->set('reviewList', $this->app->getURI(true), 'project');

        $this->app->loadClass('pager', true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        $this->view->title          = $this->lang->projectchange->browse;
        $this->view->projectID      = $projectID;
        $this->view->projectchanges = $this->projectchange->getList($projectID, $browseType, $orderBy, $pager);
        $this->view->deliverables   = $this->project->getDeliverablePairs($projectID);
        $this->view->browseType     = $browseType;
        $this->view->orderBy        = $orderBy;
        $this->view->pager          = $pager;
        $this->view->users          = $this->loadModel('user')->getPairs('noletter');
        $this->display();
    }

    /**
     * 发起项目变更。
     * Create project change.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($projectID)
    {
        $this->commonAction($projectID);

        $flowID  = $this->loadModel('approvalflow')->getFlowIDByObject($projectID, 'change', 0, 'project');
        $project = $this->loadModel('project')->getByID($projectID);
        $nodes   = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $projectID);

        if($_POST)
        {
            $formData = form::data($this->config->projectchange->form->create)->add('project', $projectID)->add('status', 'wait')->get();
            $formData = $this->loadModel('file')->processImgURL($formData, $this->config->projectchange->editor->create['id'], (string)$this->post->uid);

            $projectchangeID = $this->projectchange->create($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->executeHooks($projectchangeID);
            return $this->send(array('result' => 'success', 'load' => array('modal' => array('id' => 'submitModal', 'url' => inlink('submit', "projectchangeID={$projectchangeID}")))));
        }

        $this->view->title        = $this->lang->projectchange->create;
        $this->view->projectID    = $projectID;
        $this->view->users        = $this->loadModel('user')->getPairs('noletter|nodeleted|noclosed|all');
        $this->view->nodes        = $nodes;
        $this->view->deliverables = $this->project->getDeliverablePairs($projectID, '', 'yes');
        $this->display();
    }

    /**
     * 编辑项目变更。
     * Edit project change.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return void
     */
    public function edit($projectchangeID)
    {
        $projectchange = $this->projectchange->getByID($projectchangeID);

        $this->commonAction($projectchange->project);

        if($_POST)
        {
            $formData = form::data($this->config->projectchange->form->edit)->add('id', $projectchangeID)->get();
            $formData = $this->loadModel('file')->processImgURL($formData, $this->config->projectchange->editor->edit['id'], (string)$this->post->uid);

            $this->projectchange->update($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $message = $this->executeHooks($projectchangeID);
            $load    = helper::isAjaxRequest('modal') ? true : $this->createLink('projectchange', 'view', "projectchangeID={$projectchangeID}");
            return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => $load));
        }

        $this->view->title           = $this->lang->projectchange->edit;
        $this->view->projectID       = $projectchange->project;
        $this->view->projectchange   = $projectchange;
        $this->view->projectchangeID = $projectchangeID;
        $this->view->users           = $this->loadModel('project')->getTeamMemberPairs($projectchange->project);
        $this->view->deliverables    = $this->project->getDeliverablePairs($projectchange->project, '', 'yes');
        $this->display();
    }

    /**
     * 项目变更详情。
     * projectchange view.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return void
     */
    public function view($projectchangeID)
    {
        $projectchange = $this->projectchange->getByID($projectchangeID);

        $this->commonAction($projectchange->project);

        $deliverables = $this->loadModel('cm')->getBaselineDeliverable($projectchange->deliverable, $projectchange->deliverableVersion);
        foreach($deliverables as $deliverable)
        {
            $baseline = $this->dao->select('id,title,version')->from(TABLE_OBJECT)->where('status')->eq('pass')->andWhere("CONCAT(',', categoryVersion, ',')")->like("%\"{$deliverable->id}\":{$deliverable->review}%")->orderBy('id_desc')->fetch();
            $deliverable->baseline        = $baseline->title;
            $deliverable->baselineVersion = $baseline->version;
        }

        $this->view->title         = $this->lang->projectchange->view;
        $this->view->projectID     = $projectchange->project;
        $this->view->projectchange = $projectchange;
        $this->view->actions       = $this->loadModel('action')->getList('projectchange', $projectchangeID);
        $this->view->users         = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->deliverables  = $deliverables;
        $this->display();
    }

    /**
     * 删除变更。
     * Delete project change.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return void
     */
    public function delete($projectchangeID)
    {
        $projectchange = $this->projectchange->getByID($projectchangeID);

        $this->projectchange->delete(TABLE_PROJECTCHANGE, $projectchangeID);

        $reviews = $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($projectchangeID)->andWhere('type')->eq('projectchange')->fetchPairs('id');
        foreach($reviews as $reviewID)
        {
            $this->projectchange->delete(TABLE_REVIEW, $reviewID);
        }

        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        if(!empty($projectchange->deliverableVersion))
        {
            $deliverableVersion = json_decode($projectchange->deliverableVersion, true);
            $this->loadModel('deliverable')->setFrozen($deliverableVersion, 'yes');
        }

        $message = $this->executeHooks($projectchangeID);
        return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 发起变更评审。
     * Submit project change review.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return void
     */
    public function submit($projectchangeID)
    {
        $projectchange = $this->projectchange->getByID($projectchangeID);

        $project = $this->loadModel('project')->getByID($projectchange->project);
        $flowID  = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'change', 0, 'project');
        $nodes   = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $project->id, 0, 0, $projectchange);

        if($_POST)
        {
            $formData = form::data($this->config->projectchange->form->submit)
                ->add('id', $projectchangeID)
                ->add('project', $projectchange->project)
                ->add('deliverable', $projectchange->deliverable)
                ->get();

            /* 审批人必填检查。 */
            foreach($nodes as $node)
            {
                if(!isset($node['required']) || $node['required'] == 'no') continue;
                if(!isset($formData->reviewer)) continue;

                $nodeID   = $node['id'];
                $reviewer = $formData->reviewer;
                if(empty(array_filter($reviewer[$nodeID]))) dao::$errors["reviewer[$nodeID][]"] = sprintf($this->lang->error->notempty, $this->lang->approval->reviewer);
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->projectchange->submit($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $message = $this->executeHooks($projectchangeID);
            return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => inlink('view', "projectchangeID={$projectchangeID}"), 'closeModal' => true));
        }

        $this->view->title             = $this->lang->projectchange->submit;
        $this->view->users             = $this->loadModel('user')->getPairs('noletter|nodeleted|noclosed|all');
        $this->view->nodes             = $nodes;
        $this->view->nodeReviewerPairs = $projectchange->reviewID ? $this->loadModel('review')->getNodeReviewerPairs($projectchange->reviewID) : array();
        $this->view->projectID         = $project->id;
        $this->view->projectchange     = $projectchange;
        $this->display();
    }

    /**
     * 撤回项目变更评审。
     * Recall project change review.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return void
     */
    public function recall($projectchangeID)
    {
        $this->projectchange->recall($projectchangeID);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        $message = $this->executeHooks($projectchangeID);
        return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => true));
    }
}

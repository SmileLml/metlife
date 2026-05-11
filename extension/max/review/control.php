<?php
/**
 * The control file of review module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     review
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class review extends control
{
    /**
     * Review Common action.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function commonAction($projectID)
    {
        $this->app->loadLang('baseline');
        if(!$projectID) $projectID = $this->loadModel('project')->checkAccess($projectID, $this->project->getPairsByProgram());

        $project = $this->loadModel('project')->getByID($projectID);
        if($project->type != 'project') $project = $this->loadModel('project')->getByID($project->project);

        if($this->app->tab == 'project') $this->loadModel('project')->setMenu($project->id);

        /* 项目流程关闭交付物评审功能，则隐藏交付物评审类型。*/
        if(!$this->loadModel('workflowgroup')->hasFeature($project->workflowGroup, 'deliverable'))
        {
            unset($this->lang->review->typeList['deliverable']);
        }

        if(!$this->loadModel('workflowgroup')->hasFeature($project->workflowGroup, 'cm'))
        {
            unset($this->lang->review->typeList['baseline']);
        }

        if(!$this->loadModel('workflowgroup')->hasFeature($project->workflowGroup, 'change'))
        {
            unset($this->lang->review->typeList['projectchange']);
        }

        $this->session->set('hasProduct', $project->hasProduct);
        $this->view->project   = $project;
        $this->view->projectID = $project->id;
    }

    /**
     * 浏览评审列表。
     * Browse reviews.
     *
     * @param  int    $projectID
     * @param  string $type
     * @param  string $browseType
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function browse($projectID = 0, $type = 'all', $browseType = 'default', $orderBy = 't1.id_desc', $param = 0, $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($projectID);
        $this->loadModel('datatable');
        $this->session->set('reviewList', $this->app->getURI(true), 'project');

        $originalBrowseType = $browseType;
        $browseType         = strtolower($browseType);
        $browseType         = $browseType == 'default' ? 'wait' : $browseType;

        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        /* Build the search form. */
        $browseType = strtolower($browseType);
        $queryID    = ($browseType == 'bysearch') ? (int)$param : 0;
        $actionURL  = $this->createLink('review', 'browse', "projectID=$projectID&type=$type&browseType=bysearch&orderBy=$orderBy&param=myQueryID");
        $this->review->buildSearchForm($actionURL, $queryID, $projectID);

        $reviewList = $this->review->getList($projectID, $type, $browseType, $orderBy, $pager, $queryID);
        if(empty($reviewList) && $originalBrowseType == 'default') $this->locate($this->createLink('review', 'browse', "projectID=$projectID&type=all&browseType=all"));

        $project          = $this->view->project;
        $deliverablePairs = array();
        $deliverableList  = $this->project->getDeliverables((int)$project->workflowGroup, '', $project->id, 'all');
        foreach($deliverableList as $id =>$deliverable) $deliverablePairs[$id] = $deliverable['name'];

        $this->view->title = $this->lang->review->browse;

        $this->view->reviewList       = $reviewList;
        $this->view->users            = $this->loadModel('user')->getPairs('noclosed|noletter|all');
        $this->view->pager            = $pager;
        $this->view->param            = $param;
        $this->view->recTotal         = $recTotal;
        $this->view->recPerPage       = $recPerPage;
        $this->view->pageID           = $pageID;
        $this->view->orderBy          = $orderBy;
        $this->view->browseType       = $browseType;
        $this->view->deliverablePairs = $deliverablePairs;
        $this->view->type             = $type;
        $this->view->pendingReviews   = $this->loadModel('approval')->getPendingReviews('review');
        $this->view->hasDeliverable   = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        $this->view->hasBaseline      = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'cm');
        $this->view->hasProjectchange = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'change');

        $this->display();
    }

    /**
     * 浏览评审流程列表。
     * Browse review flow.
     *
     * @param  int    $groupID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function admin($groupID = 0, $browseType = 'deliverable', $param = 0, $orderBy = 'id_asc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        /* 关闭交付物后，只保留基线评审。 */
        $group          = $this->review->fetchByID($groupID, 'workflowgroup');
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature($groupID, 'deliverable');
        if(!$hasDeliverable)
        {
            unset($this->lang->review->featureBar['admin']['deliverable']);
            if($browseType == 'deliverable') $browseType = 'baseline';
            if($group->projectModel == 'ipd') $browseType = 'decision';
        }

        if($group->projectModel != 'ipd') unset($this->lang->review->featureBar['admin']['decision']);
        if($group->projectModel == 'scrum' || $group->projectModel == 'agileplus') unset($this->lang->review->featureBar['admin']['baseline'], $this->lang->review->featureBar['admin']['projectchange']);

        if($browseType == 'deliverable' || $browseType == 'baseline' || $browseType == 'projectchange')
        {
            $deliverables = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($groupID)->fetchPairs();
            $deliverables = arrayUnion($deliverables, $this->lang->review->baselineReviews);

            $this->view->deliverables = $deliverables;
        }

        if($browseType == 'decision') $this->view->decisions = $this->dao->select('id,title')->from(TABLE_DECISION)->where('workflowGroup')->eq($groupID)->fetchPairs();

        $this->view->title          = $this->lang->review->admin;
        $this->view->groupID        = $groupID;
        $this->view->browseType     = $browseType;
        $this->view->param          = $param;
        $this->view->orderBy        = $orderBy;
        $this->view->pager          = $pager;
        $this->view->reviews        = $this->review->getReviewFlowList($groupID, $browseType, $param, $orderBy, $pager);
        $this->view->users          = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->approvals      = $this->dao->select('id,name')->from(TABLE_APPROVALFLOW)->fetchPairs();
        $this->view->hasBaseline    = $this->loadModel('workflowgroup')->hasFeature($groupID, 'cm');
        $this->view->hasChange      = $this->workflowgroup->hasFeature($groupID, 'change');
        $this->view->hasDeliverable = $hasDeliverable || $group->projectModel == 'ipd';
        $this->display();
    }

    /**
     * 创建评审流程。
     * Create review flow.
     *
     * @param  int    $groupID
     * @access public
     * @return void
     */
    public function createFlow($groupID)
    {
        $existingFlows = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)->where('root')->eq($groupID)->andWhere('objectType')->eq('deliverable')->fetchPairs();
        $deliverables  = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)
            ->where('deleted')->eq('0')
            ->andWhere('workflowGroup')->eq($groupID)
            ->andWhere('id')->notIn($existingFlows)
            ->fetchPairs();

        if($_POST)
        {
            $formData    = form::data($this->config->review->form->createFlow)->add('root', $groupID)->get();
            $checkUnique = $this->dao->select('id')->from(TABLE_APPROVALFLOWOBJECT)->where('objectType')->eq('deliverable')->andWhere('objectID')->eq($formData->objectID)->fetch();
            if($checkUnique)
            {
                dao::$errors["objectID"] = sprintf($this->lang->error->repeat, $this->lang->review->approval, $deliverables[$formData->objectID]);
                return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            }

            $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($formData)->exec();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            /* 给交付物设置评审流程，将前台无需评审的交付物状态设置为评审通过。*/
            if($formData->objectType == 'deliverable')
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('hasApproval')->eq('1')->where('deliverable')->eq($formData->objectID)->exec();
            }

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $this->view->title        = $this->lang->review->createFlow;
        $this->view->groupID      = $groupID;
        $this->view->deliverables = $deliverables;
        $this->view->approvals    = $this->loadModel('approvalflow')->getPairs('project');
        $this->display();
    }

    /**
     * 编辑评审流程。
     * Edit review flow.
     *
     * @param  int    $groupID
     * @param  int    $flowID
     * @param  string $objectType
     * @access public
     * @return void
     */
    public function editFlow($groupID, $flowID, $objectType)
    {
        if($_POST)
        {
            $formData = form::data($this->config->review->form->editFlow)->get();
            if($flowID) $this->dao->update(TABLE_APPROVALFLOWOBJECT)->data($formData)->where('id')->eq($flowID)->exec();
            if(!$flowID)
            {
                $formData->objectType = $objectType;
                $formData->extra      = 'decision';
                $formData->root       = $groupID;
                $this->dao->insert(TABLE_APPROVALFLOWOBJECT)->data($formData)->exec();
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true, 'closeModal' => true));
        }

        $flow = $this->review->getReviewFlowByID($flowID);

        if($flow->objectType == 'deliverable' || $flow->extra == 'baseline')
        {
            $deliverables = $this->dao->select('id,name')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($groupID)->fetchPairs();
            $deliverables = arrayUnion($deliverables, $this->lang->review->baselineReviews);

            $this->view->deliverables = $deliverables;
        }

        $workflow = $objectType;
        if($workflow == 'change')   $workflow = 'projectchange';
        if($workflow == 'baseline') $workflow = 'cm';

        if($flow->objectType == 'decision') $this->view->decisions = $this->dao->select('id,title')->from(TABLE_DECISION)->where('workflowGroup')->eq($groupID)->fetchPairs();

        $this->view->title      = $this->lang->review->createFlow;
        $this->view->flow       = $flow;
        $this->view->flowID     = $flowID;
        $this->view->objectType = $objectType;
        $this->view->approvals  = $this->loadModel('approvalflow')->getPairs($workflow);
        $this->display();
    }

    /**
     * 删除评审流程。
     * Delete flow.
     *
     * @param  int    $flowID
     * @access public
     * @return void
     */
    public function deleteFlow($flowID)
    {
        $flow = $this->review->fetchByID($flowID, 'approvalflowobject');
        $this->dao->delete()->from(TABLE_APPROVALFLOWOBJECT)->where('id')->eq($flowID)->exec();
        $this->dao->delete()->from(TABLE_REVIEWCL)->where('object')->eq($flowID)->exec();

        if($flow->objectType == 'deliverable')
        {
            $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('hasApproval')->eq('0')->where('deliverable')->eq($flow->objectID)->andWhere('status')->ne('reviewing')->exec();
        }

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('admin', "groupID={$flow->root}")));
    }

    /**
     * Assess a review.
     *
     * @param  int    $reviewID
     * @param  string $from  work|contribute
     * @param  string $type  gantt|assignedTo
     * @access public
     * @return void
     */
    public function assess($reviewID = 0, $from = '', $type = 'gantt')
    {
        $this->config->morphUpdate = false;

        $this->loadModel('stage');
        $this->loadModel('project');

        $review = $this->review->getByID($reviewID);
        if(!$this->review->isClickable($review, 'assess')) return $this->send(array('result' => 'fail', 'load' => array('alert' => $this->lang->review->cannotReview, 'locate' => $this->createLink('review', 'browse', "projectID={$review->project}"))));
        $this->commonAction($review->project);
        $review->issues = $this->loadModel('reviewissue')->getIssueByReview($reviewID, $review->project, 'review', 'all', 'all');

        if($_POST)
        {
            $this->review->saveResult($reviewID);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => inlink('browse', "project=$review->project")));
        }

        if($this->app->tab == 'my')
        {
            if($from == 'contribute') $this->lang->my->menu->contribute['subModule'] = 'review';
        }

        $project = $this->view->project;
        list($currentNode, $canRevertNodes) = $this->review->processApprovalForView($review);

        $projectchange = $review->type == 'projectchange' ? $this->loadModel('projectchange')->getByID($review->object) : null;

        $this->setViewData($review, $type);
        $this->view->title          = $this->lang->review->common;
        $this->view->review         = $review;
        $this->view->object         = $review;
        $this->view->currentNode    = $currentNode;
        $this->view->canRevertNodes = $canRevertNodes;
        $this->view->result         = $this->review->getResultByUser($reviewID);
        $this->view->issues         = $this->loadModel('reviewissue')->getIssueByReview($reviewID, $review->project);
        $this->view->reviewcl       = $this->loadModel('reviewcl')->getListByReview($review, (int)$project->workflowGroup);
        $this->view->categoryList   = $this->reviewcl->getCategories((int)$project->workflowGroup);
        $this->view->users          = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->reviewID       = $reviewID;
        $this->view->type           = $type;
        $this->view->setReviewer    = $this->loadModel('approval')->getNextPendingReviewer(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $reviewID);
        $this->view->approval       = $this->approval->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);
        $this->view->projectchange  = $projectchange;
        $this->view->users          = $this->loadModel('user')->getPairs('noletter');
        $this->display();
    }

    /**
     * Set data to review page.
     *
     * @param  object $review
     * @param  string $type
     * @access public
     * @return void
     */
    public function setViewData($review, $type = '')
    {
        if(empty($review->template) && $review->oldCategory == 'PP')
        {
            $selectCustom = 0;
            $dateDetails  = 1;
            if($review->category == 'PP')
            {
                $owner        = $this->app->user->account;
                $module       = 'programplan';
                $section      = 'browse';
                $object       = 'stageCustom';
                $selectCustom = $this->loadModel('setting')->getItem("owner={$owner}&module={$module}&section={$section}&key={$object}");

                if(strpos($selectCustom, 'date') !== false) $dateDetails = 0;
            }

            if($type == 'assignedTo')
            {
                $this->view->plans = $this->loadModel('programplan')->getDataForGanttGroupByAssignedTo($review->project, $review->product, 0, $selectCustom, false);
            }
            else
            {
                $this->view->plans = $this->loadModel('programplan')->getDataForGantt($review->project, $review->product, 0, $selectCustom, false);
            }

            $this->view->selectCustom = $selectCustom;
            $this->view->dateDetails  = $dateDetails;
        }
        else
        {
            if($review->doc) $this->view->doc = $this->loadModel('doc')->getById($review->doc, $review->docVersion);
            if(!$review->template) return;

            $template = $this->loadModel('doc')->getByID($review->template);
            if(!$template) return;
            if($template->type == 'book')
            {
                $this->view->bookID = $template->id;
                $this->view->book   = $template;
            }

            $this->view->template = $template;
        }
    }

    /**
     * Create a review.
     *
     * @param  int     $projectID
     * @param  int     $deliverableID
     * @param  int     $reviewID
     * @param  string  $type
     * @param  int     $objectID
     * @param  string  $from
     * @access public
     * @return void
     */
    public function create($projectID = 0, $deliverableID = 0, $reviewID = 0, $type = '', $objectID = 0, $from = '')
    {
        $this->commonAction($projectID);

        if($_POST)
        {
            if($reviewID)
            {
                $this->review->submit($reviewID);
            }
            else
            {
                $reviewID = $this->review->create($projectID);
            }
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $review = $this->review->getByID($reviewID);
            if($review->type == 'deliverable')
            {
                $deliverable = $this->review->fetchByID((int)$review->deliverable, 'projectdeliverable');
                $hasApproval = !empty($deliverable->hasApproval);
                if(!$hasApproval)
                {
                    $url = $from == 'deliverable' ? helper::createLink('project', 'deliverable', "project=$projectID") : inlink('browse', "project={$review->project}");
                    return $this->sendSuccess(array('load' => $url));
                }
            }
            return $this->send(array('result' => 'success', 'load' => array('modal' => array('id' => 'submitModal', 'url' => inlink('submit', "reviewID={$reviewID}&from={$from}")))));
        }

        if($reviewID)
        {
            $review = $this->review->getByID($reviewID);
            $this->view->actions = $this->loadModel('action')->getList('review', $reviewID);
            $this->view->review  = $review;
        }

        $deliverableID = $reviewID ? $review->deliverable : $deliverableID;

        $categories  = array();
        $categoryID  = 0;
        if($type == 'deliverable')
        {
            $project      = $this->view->project;
            $categoryList = $this->project->getDeliverables((int)$project->workflowGroup, '', $project->id);
            $approvals    = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
                ->where('objectType')->eq('deliverable')
                ->andWhere('objectID')->in(array_keys($categoryList))
                ->fetchPairs();

            $deliverable = $this->review->fetchByID($deliverableID, 'projectdeliverable');
            $categoryID  = $deliverable ? $deliverable->deliverable : 0;

            $deliverableType = $this->loadModel('deliverable')->getByID($categoryID);
            if(!empty($deliverableType->systemList))
            {
                $objectData  = $this->review->getTemplateBlockData($categoryID, $projectID);
                $objectItems = isset($objectData['items']) ? json_decode($objectData['items'], true) : array();
                if(empty($objectItems))
                {
                    $deliverable->category = $deliverableType->category;
                    $confirmLink = $this->project->appendEditLink($deliverable, 0, $projectID)->editLink;
                    return $this->send(array('result' => 'success', 'load' => array('confirm' => $this->lang->review->deliverableEmptyTip, 'confirmed' => $confirmLink)));
                }
            }

            foreach($categoryList as $id => $category)
            {
                if(!isset($approvals[$id]) && $id != $categoryID) continue; // 过滤无需评审的交付物类型。
                $categories[$id] = $category['name'];
            }
            $this->view->deliverables = array();
        }
        elseif($type == 'projectchange')
        {
            $this->loadModel('project');
            $this->loadModel('projectchange');

            $this->view->deliverables = $this->project->getDeliverablePairs($projectID, '', 'yes');
            $this->view->users        = $this->project->getTeamMemberPairs($projectID);

            if($reviewID) $this->view->projectchange = $this->projectchange->getByID($review->object);
        }
        else
        {
            $this->view->deliverables = $this->loadModel('project')->getDeliverableGroupByCategory($projectID, 'pass');
        }

        $this->view->title         = $this->lang->review->create;
        $this->view->reviewID      = $reviewID;
        $this->view->categories    = $categories;
        $this->view->categoryID    = $categoryID;
        $this->view->deliverableID = $deliverableID;
        $this->view->version       = $reviewID ? $review->version : '';
        $this->view->deadline      = $reviewID ? $review->deadline : '';
        $this->view->deliverable   = isset($deliverable) ? $deliverable : null;
        $this->view->type          = $type;
        $this->view->objectID      = $objectID;
        $this->display();
    }

    /**
     * Edit a review.
     *
     * @param  int  $reviewID
     * @access public
     * @return void
     */
    public function edit($reviewID)
    {
        $review = $this->review->getByID($reviewID);
        $this->commonAction($review->project);

        if($_POST)
        {
            $changes = $this->review->update($reviewID);
            $files   = $this->loadModel('file')->saveUpload('review', $reviewID);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            if($changes or $this->post->comment or !empty($files))
            {
                $fileAction = !empty($files) ? $this->lang->addFiles . join(',', $files) . "\n" : '';
                $actionID = $this->loadModel('action')->create('review', $reviewID, 'Edited', $fileAction . $this->post->comment);
                $this->action->logHistory($actionID, $changes);
            }

            return $this->sendSuccess(array('load' => true, 'closeModal' => true));
        }

        $categories = array();
        $project   = $this->loadModel('project')->fetchByID($review->project);
        if($review->type == 'deliverable')
        {
            $appendID = $this->dao->select('deliverable')->from(TABLE_PROJECTDELIVERABLE)->where('id')->eq($review->deliverable)->fetch('deliverable');
            $categoryList = $this->project->getDeliverables((int)$project->workflowGroup, '', $project->id, 'enabled', $appendID);
            foreach($categoryList as $id =>$category) $categories[$id] = $category['name'];
            $this->view->deliverables = $this->loadModel('project')->getDeliverablePairs($review->project);
        }
        else
        {
            $this->view->deliverables = $this->loadModel('project')->getDeliverableGroupByCategory($review->project, 'pass');
        }

        $this->view->title      = $this->lang->review->edit;
        $this->view->review     = $review;
        $this->view->project    = $project;
        $this->view->products   = $this->loadModel('product')->getProductPairsByProject($review->project);
        $this->view->members    = $this->project->getTeamMemberPairs($review->project);
        $this->view->categories = $categories;
        $this->display();
    }

    /**
     * View a review.
     *
     * @param  int  $reviewID
     * @access public
     * @return void
     */
    public function view($reviewID)
    {
        $this->loadModel('programplan');
        $review = $this->review->getByID($reviewID);
        $this->commonAction($review->project);

        $reviewerResult = array();
        $approval       = $this->loadModel('approval')->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);
        if($approval)
        {
            $results = $this->approval->getNodeReviewers($approval->id);
            foreach($results as $nodeList)
            {
                if(empty($nodeList['reviewers'])) continue;

                foreach($nodeList['reviewers'] as $user)
                {
                    if(strpos($user['account'], 'pending-') !== false) continue;
                    if(empty($reviewerResult[$user['account']])) $reviewerResult[$user['account']] = array();
                    array_push($reviewerResult[$user['account']], $user['result']);
                }
            }
        }

        if($review->type == 'projectchange') $this->view->projectchange = $this->loadModel('projectchange')->getByID($review->object);

        $this->setViewData($review, 'gantt');
        $this->view->title          = $this->lang->review->view;
        $this->view->review         = $review;
        $this->view->object         = $review;
        $this->view->actions        = $this->loadModel('action')->getList('review', $reviewID);
        $this->view->approval       = $approval;
        $this->view->users          = $this->loadModel('user')->getPairs('noletter');
        $this->view->reviewerResult = $reviewerResult;
        $this->display();
    }

    /**
     * 提交一个评审。
     * Submit a review.
     *
     * @param  int    $reviewID
     * @param  string $from
     * @access public
     * @return void
     */
    public function submit($reviewID, $from = '')
    {
        $review = $this->review->getByID($reviewID);
        $this->reviewZen->checkReviewForSubmit($review);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'load' => array('alert' => dao::getError(), 'locate' => true)));

        if($_POST)
        {
            $this->review->submit($reviewID);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $url = inlink('view', "reviewID=$reviewID");
            if($from == 'deliverable') $url = helper::createLink('project', 'viewDeliverable', "deliverableID={$review->deliverable}");
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $url, 'closeModal' => true));
        }

        $this->view->title   = $this->lang->review->submit;
        $this->view->review  = $review;
        $this->view->users   = $this->loadModel('user')->getPairs('noletter');
        $this->view->members = $this->loadModel('project')->getTeamMemberPairs($review->project);
        $this->display();
    }

    /**
     * 删除一个评审。
     * Delete a review.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function delete($reviewID)
    {
        $review = $this->review->getByID($reviewID);
        $this->review->delete(TABLE_REVIEW, $reviewID);
        if(dao::isError()) return $this->sendError(dao::getError());

        $reviewIssues = $this->loadModel('reviewissue')->getIssueByReview($reviewID, $review->project, 'review', '', '');
        if(!empty($reviewIssues))
        {
            foreach($reviewIssues as $reviewIssue) $this->reviewissue->delete(TABLE_REVIEWISSUE, $reviewIssue->id);
        }
        if(dao::isError()) return $this->sendError(dao::getError());

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }


    /**
     * Recall a review.
     *
     * @param  int 	   $reviewID
     * @access public
     * @return void
     */
    public function recall($reviewID)
    {
        $review = $this->review->fetchByID($reviewID);
        if($review->type == 'baseline')
        {
            $this->loadModel('cm')->recall($review->object);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'load' => true));
        }

        if($review->type == 'projectchange')
        {
            $this->loadModel('projectchange')->recall($review->object);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'load' => true));
        }

        $this->dao->update(TABLE_REVIEW)->set('status')->eq('draft')->where('id')->eq($reviewID)->exec();

        /* 如果之前有评审记录，则撤回的时候将交付物状态设置为之前评审的状态。 */
        if($review->type == 'deliverable')
        {
            $prevReview = $this->dao->select('*')->from(TABLE_REVIEW)
                ->where('deliverable')->eq($review->deliverable)
                ->andWhere('id')->ne($reviewID)
                ->andWhere('deleted')->eq('0')
                ->orderBy('id_desc')
                ->limit(1)->fetch();
            if(empty($prevReview))
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('status')->eq('draft')->where('id')->eq($review->deliverable)->exec();
            }
            else
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)
                     ->set('status')->eq($prevReview->status)
                     ->set('docVersion')->eq($prevReview->docVersion)
                     ->set('version')->eq($prevReview->version)
                     ->set('review')->eq($prevReview->id)
                     ->where('id')->eq($review->deliverable)
                     ->exec();

                $this->dao->update(TABLE_REVIEW)->set('deleted')->eq('1')->where('id')->eq($reviewID)->exec();
            }
        }

        if(dao::isError()) return $this->sendError(dao::getError());

        $this->loadModel('action')->create('review', $reviewID, 'approvalcancel');
        if(dao::isError()) return $this->sendError(dao::getError());

        $this->loadModel('approval')->cancel('review', $reviewID);
        if(dao::isError()) return $this->sendError(dao::getError());

        return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * Review report.
     *
     * @param  int  $reviewID
     * @param  int  $approvalID
     * @access public
     * @return void
     */
    public function report($reviewID, $approvalID = 0)
    {
        $this->app->loadLang('baseline');
        $review = $this->review->getByID($reviewID);

        if($review->type == 'baseline')
        {
            $approvalIDList = $this->loadModel('approval')->getApprovalIDByObjectID($review->object, 'baseline');
        }
        elseif($review->type == 'projectchange')
        {
            $approvalIDList = $this->loadModel('approval')->getApprovalIDByObjectID($review->object, 'projectchange');
        }
        else
        {
            $approvalIDList = $this->loadModel('approval')->getApprovalIDByObjectID($reviewID, 'review');
        }

        $approvalID   = empty($approvalID) ? end($approvalIDList) : $approvalID;
        $approvalNode = $this->loadModel('approval')->getApprovalNodeByApprovalID($approvalID);
        $this->commonAction($review->project);

        /* Get reviewers. */
        $reviewers = array();
        $this->loadModel('file');
        foreach($approvalNode as $node)
        {
            if(!empty($node->reviewedBy) and !in_array($node->reviewedBy, $reviewers))
            {
                $reviewers[] = $node->reviewedBy;
            }

            $node = $this->file->replaceImgURL($node, 'opinion'); // 替换图片URL
        }

        $review->objectName = '';
        if($review->type == 'deliverable')
        {
            $review->objectName = $this->dao->select('name')->from(TABLE_DELIVERABLE)->where('id')->eq($review->category)->fetch('name');
        }
        elseif($review->type == 'decision')
        {
            $review->objectName = $this->dao->select('title')->from(TABLE_DECISION)->where('id')->eq($review->category)->fetch('title');
        }
        elseif($review->type == 'projectchange')
        {
            $review->objectName = $this->lang->review->typeList['projectchange'];
        }
        elseif($review->type == 'baseline')
        {
            $review->objectName = $this->lang->review->typeList['baseline'];
        }

        $this->view->reviewID       = $reviewID;
        $this->view->title          = $this->lang->review->submit;
        $this->view->review         = $review;
        $this->view->projectID      = $review->project;
        $this->view->objectScale    = $this->review->getObjectScale($review);
        $this->view->results        = $this->review->getResultByUserList($reviewID);
        $this->view->issues         = $this->loadModel('reviewissue')->getIssueByReview($reviewID, $review->project, 'review', 'all', 'all', $approvalID);
        $this->view->users          = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->approvalNode   = $approvalNode;
        $this->view->reviewers      = $reviewers;
        $this->view->approvalIDList = $approvalIDList;
        $this->view->approvalID     = $approvalID;
        $this->view->approval       = $this->loadModel('approval')->getByID($approvalID);
        $this->view->efforts        = $this->loadModel('effort')->getByObject('review', $reviewID, 'id', $approvalID);

        $this->display();
    }

    /**
     * 导出评审报告。
     * Export review report.
     *
     * @param  int  $reviewID
     * @param  int  $approvalID
     * @access public
     * @return void
     */
    public function exportReport($reviewID, $approvalID = 0)
    {
        if($_POST)
        {
            $review = $this->review->getByID($reviewID);
            $data   = fixer::input('post')->get();
            if(empty($data->fileName)) $_POST['fileName'] = $this->lang->review->untitled;

            $review->objectName = '';
            if($review->type == 'deliverable')
            {
                $review->objectName = $this->dao->select('name')->from(TABLE_DELIVERABLE)->where('id')->eq($review->category)->fetch('name');
            }
            elseif($review->type == 'decision')
            {
                $review->objectName = $this->dao->select('title')->from(TABLE_DECISION)->where('id')->eq($review->category)->fetch('title');
            }
            elseif($review->type == 'projectchange')
            {
                $review->objectName = $this->lang->review->typeList['projectchange'];
            }
            elseif($review->type == 'baseline')
            {
                $review->objectName = $this->lang->review->typeList['baseline'];
            }

            if($data->fileType == 'word')
            {
                $this->reviewZen->exportWord($review, $approvalID, $data);
                $this->fetch('file', 'exportReviewReport', $_POST);
            }
            elseif($data->fileType == 'html')
            {
                $this->exportHTML($review, $approvalID, $data);
            }
        }
        $this->view->reviewID   = $reviewID;
        $this->view->approvalID = $approvalID;
        $this->display();
    }

    /**
     * 获取评审节点。
     * Ajax get role for review.
     *
     * @param  int     $projectID
     * @param  string  $objectType
     * @param  int     $objectID
     * @param  int     $reviewID
     * @access public
     * @return void
     */
    public function ajaxGetNodes($projectID = 0, $objectType = '', $objectID = 0, $reviewID = 0)
    {
        $this->commonAction($projectID);

        $projectID = (int)$this->view->project->id;

        $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($projectID, $objectType == 'projectchange' ? 'change' : $objectType, $objectID, 'project');

        $project = $this->loadModel('project')->getByID($projectID);

        $this->view->projectID         = $projectID;
        $this->view->object            = $objectType;
        $this->view->users             = $this->loadModel('user')->getPairs('noletter|nodeleted|noclosed|all');
        $this->view->nodes             = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $projectID, 0, 0, $project);
        $this->view->nodeReviewerPairs = $reviewID ? $this->review->getNodeReviewerPairs($reviewID) : array();
        $this->display();
    }

    /**
     * 获取可提交的交付物。
     * Ajax get deliverables.
     *
     * @param  int    $projectID
     * @param  int    $categoryID
     * @param  int    $deliverableID
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function ajaxGetDeliverables($projectID = 0, $categoryID = 0, $deliverableID = 0, $reviewID = 0)
    {
        $items = array();
        $deliverables = $this->loadModel('project')->getCanSubmitDeliverablePairs($projectID, $categoryID, $reviewID, $deliverableID);
        foreach($deliverables as $id => $name) $items[] = array('text' => $name, 'value' => $id);

        $picker = array('deliverable' => $deliverableID, 'items' => $items);
        return print(json_encode($picker));
    }

    /**
     * AJAX: return reviews of a user in html select.
     *
     * @param  int    $userID
     * @param  string $id
     * @param  string $status
     * @access public
     * @return void
     */
    public function ajaxGetUserReviews($userID = '', $id = '', $status = 'all')
    {
        $reviews = $this->loadModel('my')->getReviewingList('all');
        foreach($reviews as $review) $items[] = array('text' => $review->title, 'value' => $review->id);
        return print(json_encode(array('name' => $id ? "reviews[{$id}]" : 'review', 'items' => $items)));
    }

    public function book($bookID, $reviewID, $docID)
    {
        $this->view->bookID = $bookID;
        $this->view->book   = $this->loadModel('doc')->getByID($bookID);
        $this->view->review = $this->review->getByID($reviewID);
        $this->view->docID  = $docID;
        $this->display();
    }

    /**
     * 检查是否可以评审。
     * Check if it can be reviewed.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function ajaxCheckReviewInfo($objectType, $reviewID)
    {
        return print($this->loadModel('approval')->isReviewed($objectType, $reviewID));
    }

    /**
     * 更新审批流下拉。
     * Ajax get approval.
     *
     * @param  string $workflow
     * @access public
     * @return void
     */
    public function ajaxGetApproval($workflow = '')
    {
        $approvals = $this->loadModel('approvalflow')->getPairs($workflow);

        $items     = array_map(function($id, $name){return array('text' => $name, 'value' => $id);}, array_keys($approvals), $approvals);
        return $this->send($items);
    }

    /**
     * 导出评审报告的HTML。
     * Export review report by html.
     *
     * @param  object $review
     * @param  int    $approval
     * @param  object $data
     * @access public
     * @return void
     */
    public function exportHTML($review, $approvalID = 0, $data = null)
    {
        $jqueryCode = "$(function(){\n";
        $jqueryCode .= "})\n";
        $this->session->set('notHead', true);
        $this->config->webRoot = getWebRoot(true);
        $output = $this->fetch('review', 'report', array('reviewID' => $review->id, 'approvalID' => $approvalID));
        $sysURL = common::getSysURL();
        $output = str_replace('<img src="', '<img src="' . $sysURL, $output);
        $output = preg_replace('/<i[^>]*>(.*?)<\/i>/s', '', $output);
        $this->session->set('notHead', false);
        $css    = '<style>' . $this->getCSS('review', 'report') . '</style>';
        $css   .= '<style>' . file_get_contents($this->app->getWwwRoot() . 'js/zui3/zui.zentao.css') . '</style>';
        $css   .= "<style>#header{display: none}</style>";
        $js     = '<script>' . $this->getJS('review', 'report') . $jqueryCode . '</script>';
        /* Get zui zentao js. */
        $jsFile = $this->app->getWwwRoot() . 'js/zui3/zui.zentao.js';
        $jquery = '<script>' . file_get_contents($jsFile) . '</script>';
        $jquery .= '<script>' . file_get_contents($jsFile) . '</script>';
        $content = "<!DOCTYPE html>\n<html lang='zh-cn'>\n<head>\n<meta charset='utf-8'>\n<title>{$review->title}</title>\n$jquery\n$css\n$js\n</head>\n<body>\n<h1>{$review->title}</h1>\n$output\n</body></html>";
        $this->fetch('file',  'sendDownHeader', array('fileName' => $data->fileName, 'fileType' => $data->fileType, 'content' =>$content));
    }
}

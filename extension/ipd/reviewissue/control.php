<?php
/**
 * The control file of reviewissue module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2021 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     reviewissue
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        https://www.zentao.net
 */
class reviewissue extends control
{
    /**
     * Reviewissue Common action.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function commonAction($projectID)
    {
        $this->loadModel('project')->setMenu($projectID);
    }

    /**
     * Get list of issues.
     *
     * @param  int    $projectID
     * @param  int    $reviewID
     * @param  string $status
     * @param  string $orderBy
     * @param  string $browseType
     * @param  string $param
     * @param  int    $recTotal
     * @param  int    $recPerPage
     * @param  int    $pageID
     * @access public
     * @return void
     */
    public function issue($projectID = 0, $reviewID = 0, $status = 'active', $orderBy = 'id_desc', $browseType = '', $param = 0, $recTotal = 0, $recPerPage = 10, $pageID = 1)
    {
        $this->loadModel('project')->setMenu($projectID);

        $project = $this->project->fetchByID($projectID);

        $browseType = strtolower($browseType);
        $queryID    = $browseType == 'bysearch' ? (int)$param : 0;

        /* Load pager. */
        $this->app->loadClass('pager', $static = true);
        $pager = new pager($recTotal, $recPerPage, $pageID);

        /* Get issueList and reviewInfo. */
        if($browseType != 'bysearch')
        {
            $issueList = $this->reviewissue->getList($projectID, $reviewID, $status, $orderBy, $pager);
        }
        else
        {
            $issueList = $this->reviewissue->getBySearch($projectID, $reviewID, $queryID, $orderBy, $pager);
        }
        $reviewInfo = empty($reviewID) ? array() : $this->loadModel('review')->fetchByID($reviewID);

        $actionURL = $this->createLink('reviewissue', 'issue', "projectID=$projectID&reviewID=$reviewID&status=$status&orderBy=$orderBy&browseType=bysearch&param=myQueryID");
        $this->reviewissue->buildSearchForm($projectID, $param, $actionURL);

        $this->view->title          = $this->lang->reviewissue->issueBrowse;
        $this->view->issueList      = $issueList;
        $this->view->reviewInfo     = $reviewInfo;
        $this->view->users          = $this->loadModel('user')->getPairs('noletter');
        $this->view->pager          = $pager;
        $this->view->projectID      = $projectID;
        $this->view->reviewID       = $reviewID;
        $this->view->status         = $status;
        $this->view->orderBy        = $orderBy;
        $this->view->browseType     = $browseType;
        $this->view->param          = $param;
        $this->view->project        = $project;
        $this->view->reviews        = $this->reviewissue->getReviewRecord($projectID);
        $this->view->hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        $this->view->hasBaseline    = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'cm');
        $this->display();
    }

    /**
     * Confirm the problem is resolved.
     *
     * @param  int $issueID
     * @param  string $status
     * @access public
     * @return void
     */
    public function updateStatus($issueID, $status)
    {
        $this->reviewissue->updateStatus($issueID, $status);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        $this->saveStatusAction($issueID, $status);
    }

    /**
     * 激活问题
     * Active the issue.
     *
     * @param int     $issueID
     * @access public
     * @return void
     */
    public function active($issueID)
    {
        $oldIssue = $this->reviewissue->fetchByID($issueID);
        if($oldIssue->assignedTo == 'closed') $this->dao->update(TABLE_REVIEWISSUE)->set('assignedTo')->eq($oldIssue->createdBy)->where('id')->eq($issueID)->exec();
        echo $this->fetch('reviewissue', 'updateStatus', "issueID={$issueID}&status=active");
    }

    /**
     * 关闭问题
     * Close the issue.
     *
     * @param int     $issueID
     * @access public
     * @return void
     */
    public function close($issueID)
    {
        $this->dao->update(TABLE_REVIEWISSUE)->set('assignedTo')->eq('closed')->set('assignedDate')->eq(helper::now())->where('id')->eq($issueID)->exec();
        echo $this->fetch('reviewissue', 'updateStatus', "issueID={$issueID}&status=closed");
    }

    /**
     *  Keep a record of the problem.
     *
     *  @param  int    $issueID
     *  @param  string $status
     *  @param  bool   $send
     *  @access public
     *  @return void
     */
    public function saveStatusAction($issueID, $status, $send = true)
    {
        /* Set action and get issue. */
        if($status == 'active')   $action = 'activated';
        if($status == 'resolved') $action = 'resolved';
        if($status == 'closed')   $action = 'closed';
        $issue = $this->reviewissue->getByID($issueID);

        $this->loadModel('action')->create('reviewissue', $issueID, $action);
        if($send) return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
    }

    /**
     *  Choose a solution to the problem.
     *
     *  @param  int $projectID
     *  @param  int $issueID
     *  @access public
     *  @return void
     */
    public function resolved($projectID, $issueID)
    {
        if($_POST)
        {
            $oldIssue = $this->reviewissue->fetchByID($issueID);
            $issue    = form::data($this->config->reviewissue->form->resolved)->get();

            $this->reviewissue->updateStatus($issueID, 'resolved', $issue->resolution);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $changes  = common::createChanges($oldIssue, $issue);
            $actionID = $this->loadModel('action')->create('reviewissue', $issueID, 'resolved', '', $issue->resolution);
            if($changes) $this->action->logHistory($actionID, $changes);

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closedModal' => true, 'load' => true));
        }

        $this->view->title   = $this->lang->reviewissue->resolved;
        $this->view->issue   = $this->reviewissue->fetchByID($issueID);
        $this->view->issueID = $issueID;

        $this->display();
    }

    /**
     * 指派问题
     * Assign issue to user.
     *
     * @param  int    $issueID
     * @access public
     * @return void
     */
    public function assignTo($issueID)
    {
        $oldIssue = $this->reviewissue->fetchByID($issueID);
        if($_POST)
        {
            $issue = form::data($this->config->reviewissue->form->assignTo)
                ->setIF($this->post->assignedTo != $oldIssue->assignedTo, 'assignedDate', helper::now())
                ->get();

            $this->reviewissue->assign($oldIssue, $issue);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'closedModal' => true, 'load' => true));
        }

        $this->view->title   = $this->lang->reviewissue->resolved;
        $this->view->issue   = $oldIssue;
        $this->view->users   = $this->loadModel('user')->getPairs('noletter|' . ($oldIssue->assignedTo == 'closed' ? '' : '|noclosed'));
        $this->view->issueID = $issueID;

        $this->display();
    }

    /**
     * Reviewing add issue.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($projectID)
    {
        $this->loadModel('project')->setMenu($projectID);

        if($_POST)
        {
            $listID = (int)$this->post->listID;
            $check  = $this->loadModel('reviewcl')->fetchByID($listID);
            $issue  = form::data($this->config->reviewissue->form->create)
                ->add('title', empty($check) ? '' : $check->title)
                ->add('project', $this->session->project)
                ->add('createdBy', $this->app->user->account)
                ->add('createdDate', helper::today())
                ->setIF($this->post->assignedTo != '', 'assignedDate', helper::now())
                ->remove('category')
                ->get();
            $issueID = $this->reviewissue->create($issue);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->loadModel('action')->create('reviewissue', $issueID, 'opened', $issue->opinion);
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->createLink('reviewissue', 'issue', "project=$projectID")));
        }

        $reviews    = $this->reviewissue->getReviewList($projectID, array('fail', 'reviewing'), array('fail', 'needfix'), 'id_desc');
        $reviewID   = isset($reviews[0]) ? $reviews[0]->id : 0;
        $reviewList = array();
        foreach($reviews as $review) $reviewList[$review->id] = $review->title;

        $categories = $this->reviewissue->getReviewCategory($reviewID);
        $category   = empty($categories) ? '' : key($categories);

        $this->view->title      = $this->lang->reviewissue->create;
        $this->view->users      = $this->loadModel('user')->getPairs('noletter|noclosed');
        $this->view->projectID  = $projectID;
        $this->view->reviewList = $reviewList;
        $this->view->categories = $categories;
        $this->view->checkList  = $this->reviewissue->getReviewCheck($reviewID, $category);
        $this->display();
    }

    /**
     * Reviewing edit issue.
     *
     * @param  int    $projectID
     * @param  int    $issueID
     * @access public
     * @return void
     */
    public function edit($projectID, $issueID = 0)
    {
        $this->loadModel('project')->setMenu($projectID);

        if($_POST)
        {
            $issue   = form::data($this->config->reviewissue->form->edit)->get();
            $changes = $this->reviewissue->update($issueID, $issue);
            if($changes)
            {
                $actionID = $this->loadModel('action')->create('reviewissue', $issueID, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            if(helper::isAjaxRequest('modal')) return $this->send(array('result' => 'success', 'load' => true, 'closedModal' => true, 'message' => $this->lang->saveSuccess));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'locate' => $this->createLink('reviewissue', 'issue', "project=$projectID")));
        }

        $issue = $this->reviewissue->getByID($issueID);

        $this->view->title      = $this->lang->reviewissue->edit;
        $this->view->issue      = $issue;
        $this->view->users      = $this->loadModel('user')->getPairs('noletter|' . ($issue->assignedTo == 'closed' ? '' : '|noclosed'));
        $this->view->projectID  = $projectID;
        $this->display();
    }

    /**
     * Stage of project review.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function ajaxGetInjection($reviewID)
    {
        $stages = $this->reviewissue->getReviewStage($reviewID);

        $items = array();
        foreach($stages as $key => $value) $items[] = array('value' => $key, 'text' => $value);
        echo json_encode($items);
    }

    /**
     * Access to review category.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function ajaxGetCategory($reviewID)
    {
        $categoryPairs = $this->reviewissue->getReviewCategory($reviewID);

        $items = array();
        foreach($categoryPairs as $id => $name) $items[] = array('value' => $id, 'text' => $name);
        return print(json_encode($items));
    }

    /**
     * Access to review checklists.
     *
     * @param  int    $reviewID
     * @param  string $category
     * @access public
     * @return void
     */
    public function ajaxGetCheck($reviewID = 0, $category = '')
    {
        $checkList = $this->reviewissue->getReviewCheck($reviewID, $category);

        $items = array();
        foreach($checkList as $id => $name) $items[] = array('value' => $id, 'text' => $name);
        return print(json_encode($items));
    }

    /**
     * Issue details.
     *
     * @param  int    $issueID
     * @access public
     * @return void
     */
    public function view($issueID)
    {
        $issue = $this->reviewissue->getByID($issueID);
        $this->commonAction($issue->project);

        $this->view->title     = $this->lang->reviewissue->issueInfo;
        $this->view->issue     = $issue;
        $this->view->projectID = $issue->project;
        $this->view->issueID   = $issueID;
        $this->view->actions   = $this->loadModel('action')->getList('reviewissue', $issueID);
        $this->view->users     = $this->loadModel('user')->getPairs('noletter');
        $this->display();
    }

    /**
     * Get review records
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function ajaxGetReview($projectID)
    {
        echo json_encode($this->reviewissue->getReviewRecord($projectID));
    }

    /**
     * Delete review issue
     *
     * @param  int    $issueID
     * @param  int    $projectID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function delete($issueID, $projectID, $confirm = 'no')
    {
        if($confirm == 'no')
        {
            $confirmURL = inlink('delete', "issueID=$issueID&projectID=$projectID&confirm=yes");
            $tip        = $this->lang->reviewissue->confirmDelete;
            return $this->send(array('result' => 'fail', 'callback' => "zui.Modal.confirm({message: '{$tip}', icon: 'icon-exclamation-sign', iconClass: 'warning-pale rounded-full icon-2x'}).then((res) => {if(res) $.ajaxSubmit({url: '$confirmURL'});});"));
        }
        else
        {
            $this->reviewissue->delete(TABLE_REVIEWISSUE, $issueID);

            if(defined('RUN_MODE') && RUN_MODE == 'api') return $this->send(array('status' => 'success', 'message' => $this->lang->saveSuccess));
            $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }
    }
}

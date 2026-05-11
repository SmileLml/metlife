<?php
/**
 * The model file of reviewissue module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2021 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     reviewissue
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        https://www.zentao.net
 */
class reviewissueModel extends model
{
    /**
     * Get all issue for review.
     *
     * @param  int    $projectID
     * @param  int    $reviewID
     * @param  string $status
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return object
     */
    public function getList($projectID, $reviewID, $status, $orderBy, $pager)
    {
        $projectIdList = $this->dao->select('id')->from(TABLE_PROJECT)->where('id')->eq($projectID)->orWhere('project')->eq($projectID)->fetchPairs(); // 执行下的评审问题也在这里。
        return $this->dao->select('t1.*,t2.title as reviewtitle')->from(TABLE_REVIEWISSUE)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')
            ->on('t1.review=t2.id')
            ->Where('t1.deleted')->eq('0')
            ->andWhere('t2.project')->in($projectIdList)
            ->beginIF($reviewID)->andWhere('t2.id')->eq($reviewID)->fi()
            ->beginIF(in_array($status, array('active', 'closed', 'resolved')))->andWhere('t1.status')->eq($status)->fi()
            ->beginIF($status == 'createdBy')->andWhere('t1.createdBy')->eq($this->app->user->account)->fi()
            ->beginIF(in_array($status, array('deliverable', 'baseline', 'decision')))->andWhere('t2.type')->eq($status)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);
    }

    /**
     * Solve the issue.
     *
     * @param  int    $issueID
     * @param  string $status
     * @param  string $resolution
     * @access public
     * @return void
     */
    public function updateStatus($issueID = 0, $status = '', $resolution = '')
    {
        if($status == 'resolved')
        {
            foreach(explode(',', $this->config->reviewissue->resolve->requiredFields) as $requiredField)
            {
                if(!isset($_POST[$requiredField]) or strlen(trim($_POST[$requiredField])) == 0)
                {
                    $fieldName = $requiredField;
                    if(isset($this->lang->reviewissue->$requiredField)) $fieldName = $this->lang->reviewissue->$requiredField;

                    dao::$errors[] = sprintf($this->lang->error->notempty, $fieldName);
                    if(dao::isError()) return false;
                }
            }
        }

        $this->dao->update(TABLE_REVIEWISSUE)
            ->set('status')->eq($status)
            ->beginIF($status == 'resolved')->set('resolution')->eq($resolution)->set('resolutionDate')->eq(helper::now())->set('resolutionBy')->eq($this->app->user->account)->fi()
            ->where('id')->eq($issueID)
            ->exec();

        /* Determine if there are any outstanding issues. */
        $issue = $this->getByID($issueID);
        $count = $this->dao->select('COUNT(1) AS count')->from(TABLE_REVIEWISSUE)
            ->where('review')->eq($issue->review)
            ->andWhere('status')->eq('active')
            ->andWhere('deleted')->eq(0)
            ->fetch('count');

        /* If there are no outstanding issues, determine whether the review has passed automatically. */
        if($count == 0)
        {
            $review = $this->loadModel('review')->getByID($issue->review);

            if($review->result == 'needfix')
            {
                $this->dao->update(TABLE_REVIEW)
                    ->set('status')->eq('pass')
                    ->set('result')->eq('pass')
                    ->where('id')->eq($issue->review)
                    ->exec();

                $this->dao->update(TABLE_REVIEWRESULT)
                    ->set('result')->eq('pass')
                    ->where('review')->eq($issue->review)
                    ->exec();
            }

            $this->dao->update(TABLE_REVIEWRESULT)->set('remainIssue')->eq('0')->where('review')->eq($issue->review)->exec();
        }
    }

    /**
     * Get information by id.
     *
     * @param  int   $issueID
     * @return array
     */
    public function getByID($issueID)
    {
        return $this->dao->select('t1.*, t2.id as reviewID, t2.title as reviewTitle,t2.status as reviewStatus')->from(TABLE_REVIEWISSUE)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')
            ->on('t1.review=t2.id')
            ->where('t1.id')->eq($issueID)
            ->fetch();
    }

    /**
     * Get all issue for the assigned review.
     *
     * @param  int    $reviewID
     * @param  int    $projectID
     * @param  string $type
     * @param  string $status
     * @param  string $scope
     * @param  int    $approval
     * @access public
     * @return object
     */
    public function getIssueByReview($reviewID, $projectID, $type = 'review', $status = 'noclosed', $scope = 'self', $approval = 0)
    {
        return $this->dao->select('t1.*, t2.title as listID')->from(TABLE_REVIEWISSUE)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.review=t2.id')
            ->leftJoin(TABLE_REVIEWCL)->alias('t3')->on('t1.listID=t3.id')
            ->where('t1.review')->eq($reviewID)
            ->andWhere('t1.type')->eq($type)
            ->andWhere('t2.project')->eq($projectID)
            ->beginIF($scope == 'self')->andWhere('t1.createdBy')->eq($this->app->user->account)->fi()
            ->beginIF($status == 'noclosed')->andWhere('t1.status')->ne('closed')->fi()
            ->beginIF($approval)->andWhere('t1.approval')->eq($approval)->fi()
            ->fetchAll('id', false);
    }

    /**
     * Add a issue to the review.
     *
     * @param  object    $issue
     * @access public
     * @return int|false
     */
    public function create($issue)
    {
        $this->dao->insert(TABLE_REVIEWISSUE)->data($issue)->autoCheck()->exec();

        if(dao::isError()) return false;
        return $this->dao->lastInsertID();
    }

    /**
     * Update a issue.
     *
     * @param  int         $issueID
     * @param  object      $issue
     * @access public
     * @return array|false
     */
    public function update($issueID, $issue)
    {
        $oldIssue = $this->fetchByID($issueID);
        if(isset($issue->assignedTo) && $issue->assignedTo != $oldIssue->assignedTo) $issue->assignedDate = helper::now();
        $this->dao->update(TABLE_REVIEWISSUE)->data($issue)
            ->batchCheck($this->config->reviewissue->edit->requiredFields, 'notempty')
            ->where('id')->eq($issueID)->autoCheck()->exec();

        if(dao::isError()) return false;
        return common::createChanges($oldIssue, $issue);
    }

    /**
     * 指派问题
     * Assign a issue to a reviewer.
     *
     * @param  object  $oldIssue
     * @param  object  $issue
     * @access public
     * @return bool
     */
    public function assign($oldIssue, $issue)
    {
        $issueID = $oldIssue->id;
        $changes = common::createChanges($oldIssue, $issue);
        if($changes)
        {
            $this->dao->update(TABLE_REVIEWISSUE)->data($issue, 'comment')->where('id')->eq($issueID)->exec();
            if(dao::isError()) return false;
        }

        $action = !empty($issue->comment) ? 'Commented' : '';
        if($changes) $action = 'Assigned';

        if($action)
        {
            $actionID = $this->loadModel('action')->create('reviewissue', $issueID, $action, zget($issue, 'comment', ''), zget($issue, 'assignedTo', ''));
            if($changes) $this->action->logHistory($actionID, $changes);
        }
        return true;
    }

    /**
     * 判断操作按钮是否可以点击。
     * Judge an action is clickable or not.
     *
     * @param  object $issue
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($issue, $action)
    {
        $action = strtolower($action);
        if($action == 'active'   && $issue->status == 'active') return false;
        if($action == 'assignto') return $issue->status != 'closed';
        if($action == 'resolved' && in_array($issue->status, array('resolved', 'closed'))) return false;
        if($action == 'close'    && in_array($issue->status, array('active', 'closed')))   return false;
        return true;
    }

    /**
     * Access to review data based on status and results.
     *
     * @param  int    $projectID
     * @param  array  $status
     * @param  array  $result
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return object
     */
    public function getReviewList($projectID, $status, $result, $orderBy, $pager = null)
    {
        return $this->dao->select('t1.*,t2.category')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')
            ->on('t1.object=t2.id')
            ->where('t1.deleted')->eq(0)
            ->andWhere('t1.project')->eq($projectID)
            ->andWhere('t1.status')->in($status)
            ->andWhere('t1.result')->in($result)
            ->page($pager)
            ->orderBy($orderBy)
            ->fetchAll();
    }

    /**
     * Stage of project review.
     *
     * @param  int    $reviewID
     * @access public
     * @return array
     */
    public function getReviewStage($reviewID)
    {
        $review = $this->loadModel('review')->fetchByID($reviewID);
        $stages = array();
        if(!empty($review))
        {
            $project       = $this->loadModel('project')->fetchByID($review->project);
            $executionList = $this->loadModel('execution')->getByProject($project->id);
            foreach($executionList as $item) $stages[$item->id] = $item->name;
        }

        return $stages;
    }

    /**
     * Access to review category.
     *
     * @param  int    $reviewID
     * @access public
     * @return array
     */
    public function getReviewCategory($reviewID)
    {
        $review = $this->loadModel('review')->getByID($reviewID);
        $category = array();
        if(!empty($review))
        {
            $project      = $this->loadModel('project')->fetchByID($review->project);
            $objectID     = $this->dao->select('id')->from(TABLE_APPROVALFLOWOBJECT)->where('objectType')->eq($review->type)->andWhere('root')->eq($project->workflowGroup)->andWhere('objectID')->eq($review->category)->fetch('id');
            $checkData    = $this->loadModel('reviewcl')->getList($project->workflowGroup, 'byreview', (int)$objectID);
            $categoryList = $this->reviewcl->getCategories($project->workflowGroup);
            foreach($checkData as $check) $category[$check->category] = $categoryList[$check->category];
        }
        return $category;
    }

    /**
     * Access to review checklists.
     *
     * @param  int    $reviewID
     * @param  string $type
     * @access public
     * @return array
     */
    public function getReviewCheck($reviewID, $category)
    {
        $checkList = array();
        $review = $this->loadModel('review')->getByID($reviewID);
        if(!empty($review))
        {
            $project   = $this->loadModel('project')->getByID($review->project);
            $objectID  = $this->dao->select('id')->from(TABLE_APPROVALFLOWOBJECT)->where('objectType')->eq($review->type)->andWhere('root')->eq($project->workflowGroup)->andWhere('objectID')->eq($review->category)->fetch('id');
            $checkList = $this->dao->select('id, title')->from(TABLE_REVIEWCL)
                ->where('deleted')->eq('0')
                ->andWhere('workflowGroup')->eq($project->workflowGroup)
                ->andWhere('category')->eq($category)
                ->andWhere('object')->eq($objectID)
                ->fetchPairs();
        }
        return $checkList;
    }

    /**
     * Get issue created by the specified user.
     *
     * @param  int    $reviewID
     * @param  string $createdBy
     * @access public
     * @return object
     */
    public function getUserIssue($reviewID, $createdBy)
    {
        return $this->dao->select('*')->from(TABLE_REVIEWISSUE)
            ->where('deleted')->eq(0)
            ->andWhere('review')->eq($reviewID)
            ->andWhere('createdBy')->eq($createdBy)
            ->orderBy('id_desc')
            ->fetchAll();
    }

    /**
     * Get review records.
     *
     * @param  int    $projectID
     * @access public
     * @return string
     */
    public function getReviewRecord($projectID)
    {
        $reviewList = $this->dao->select('t1.id,t1.title,t2.version')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object=t2.id')
            ->where('t2.project')->eq($projectID)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t2.deleted')->eq('0')
            ->orderBy('id_desc')
            ->fetchAll('id');

        $items = array();
        foreach($reviewList as $review) $items[] = array('value' => $review->id, 'text' => $review->title . ($review->version ? '--' : '') . $review->version, 'icon' => 'folder-outline');
        $items[] = array('value' => 0, 'text' => $this->lang->exportTypeList['all'], 'icon' => 'folder-outline');

        return $items;
    }

    /**
     * Get project reviews.
     *
     * @param  int    $projectID
     * @access public
     * @return array
     */
    public function getReviews($projectID)
    {
        return $this->dao->select('t1.object,t1.title')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object=t2.id')
            ->where('t2.project')->eq($projectID)
            ->andWhere('t1.deleted')->eq(0)
            ->orderBy('t1.id_desc')
            ->fetchPairs();
    }

    /**
     * Capture all issues reviewed in the project.
     *
     * @param  int    $projectID
     * @param  string $type
     * @param  string $orderBy
     * @access public
     * @return object
     */
    public function getProjectIssue($projectID, $type, $orderBy)
    {
        return $this->dao->select('t1.id as reviewID,t1.title as reviewTitle,t2.*')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_REVIEWISSUE)->alias('t2')->on('t1.id=t2.review')
            ->where('t1.project')->eq($projectID)
            ->andWhere('t1.type')->eq($type)
            ->andWhere('t2.deleted')->eq(0)
            ->orderBy($orderBy)
            ->fetchAll();
    }

    /**
     * Build search form.
     *
     * @param  int    $projectID
     * @param  int    $queryID
     * @param  string $actionURL
     * @access public
     * @return void
     */
    public function buildSearchForm($projectID, $queryID, $actionURL)
    {
        $project = $this->loadModel('project')->fetchByID($projectID);
        if($project->model != 'ipd') unset($this->lang->reviewissue->issueType['decision']);
        if(in_array($project->model, array('scrum', 'agileplus'))) unset($this->lang->reviewissue->issueType['baseline']);

        $this->config->reviewissue->search['queryID']   = $queryID;
        $this->config->reviewissue->search['actionURL'] = $actionURL;
        $this->config->reviewissue->search['params']['review']['values'] = arrayUnion(array('' => ''), $this->getReviews($projectID));
        $this->config->reviewissue->search['params']['status']['values'] = arrayUnion(array('' => ''), $this->lang->reviewissue->statusList);
        $this->config->reviewissue->search['params']['type']['values']   = arrayUnion(array('' => ''), $this->lang->reviewissue->issueType);

        $this->loadModel('search')->setSearchParams($this->config->reviewissue->search);
    }

    /**
     * Get reviewissues by search.
     *
     * @param  int    $projectID
     * @param  int    $reviewID
     * @param  int    $queryID
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getBySearch($projectID, $reviewID = 0, $queryID = 0, $orderBy = 'id_desc', $pager = null)
    {
        $query = $queryID ? $this->loadModel('search')->getQuery($queryID) : '';
        if($query)
        {
            $this->session->set('reviewissueQuery', $query->sql);
            $this->session->set('reviewissueForm',  $query->form);
        }

        if($this->session->reviewissueQuery == false) $this->session->set('reviewissueQuery', ' 1 = 1');

        $reviewissueQuery = preg_replace('/`([^`]+)`/', 't1.$0', $this->session->reviewissueQuery);
        if(strpos($reviewissueQuery, 't1.`review`') !== false) $reviewissueQuery = str_replace('t1.`review`', 't2.`object`', $reviewissueQuery);
        if(strpos($reviewissueQuery, 't1.`type`') !== false)   $reviewissueQuery = str_replace('t1.`type`', 't2.`type`', $reviewissueQuery);

        return $this->dao->select('t1.*,t2.title as reviewtitle')->from(TABLE_REVIEWISSUE)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.review=t2.id')
            ->where($reviewissueQuery)
            ->andWhere('t1.deleted')->eq('0')
            ->andWhere('t2.project')->eq($projectID)
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('', false);
    }

    /**
     * 获取评审意见的相关人员。
     * Get review opinion related people.
     *
     * @param  object $object
     * @param  string $action
     * @access public
     * @return array
     */
    public function getToAndCcList($object, $action = '')
    {
        $toList = "{$object->assignedTo}";
        if(in_array($action, array('edited', 'resolved', 'closed', 'activated'))) $toList .= ",{$object->createdBy}";
        return array($toList, '');
    }

    /**
     * 根据用户字段，获取评审问题列表。
     * Get reviewissues by user field.
     *
     * @param  string $type    open|assignto|closed|suspended|canceled
     * @param  string $account
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getUserReviewissues($type = 'assignedTo', $account = '', $orderBy = 'id_desc', $pager = null)
    {
        if(empty($account)) $account = $this->app->user->account;

        $issues = $this->dao->select('t1.*, t3.type AS type')->from(TABLE_REVIEWISSUE)->alias('t1')
            ->leftjoin(TABLE_PROJECT)->alias('t2')->on('t1.project = t2.id')
            ->leftjoin(TABLE_REVIEW)->alias('t3')->on('t1.review = t3.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t2.deleted')->eq('0')
            ->andWhere('t1.' . $type)->eq($account)
            ->orderBy('t1.' . $orderBy)
            ->page($pager)
            ->fetchAll('', false);

        return $issues;
    }
}

<?php
/**
 * The model file of cm module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     cm
 * @version     $Id: model.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class cmModel extends model
{
    /**
     * 获取基线列表。
     * Get baseline list.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($projectID, $browseType = 'all', $orderBy = 'id_desc', $pager = null)
    {
        $baselines = $this->dao->select('t1.*, t2.id AS reviewID')->from(TABLE_OBJECT)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.id = t2.object')
            ->where('t1.project')->eq($projectID)
            ->andWhere('t1.type')->eq('taged')
            ->beginIF($browseType != 'all')->andWhere('t1.status')->eq($browseType)->fi()
            ->andWhere('t1.deleted')->eq(0)
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('', false);

        $pendingReviews = $this->loadModel('approval')->getPendingReviews('baseline');
        foreach($baselines as $baseline)
        {
            $baseline->isPending = !empty($pendingReviews[$baseline->id]);
        }

        return $baselines;
    }

    /**
     * 根据基线ID获取基线。
     * Get a baseline.
     *
     * @param  int          $baselineID
     * @access public
     * @return object|false
     */
    public function getByID($baselineID)
    {
        $baseline = $this->dao->select('t1.*, t2.id AS reviewID')->from(TABLE_OBJECT)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.id = t2.object')
            ->where('t1.id')->eq($baselineID)
            ->fetch();

        $pendingReviews = $this->loadModel('approval')->getPendingReviews('baseline');
        $baseline->isPending = !empty($pendingReviews[$baseline->id]);

        $baseline->files = $this->loadModel('file')->getByObject('cm', $baselineID);
        return $baseline;
    }

    /**
     * 获取甘特图下的基线键值。
     * Get baseline pairs.
     *
     * @param  int    $projectID
     * @param  int    $productID
     * @access public
     * @return array
     */
    public function getPairsForGantt($projectID, $productID)
    {
        return $this->dao->select('id, version')->from(TABLE_OBJECT)
            ->where('project')->eq($projectID)
            ->andWhere('product')->eq($productID)
            ->andWhere('type')->eq('taged')
            ->andWhere('category')->eq('PP')
            ->andWhere('deleted')->eq(0)
            ->fetchPairs();
    }

    /**
     * 创建基线。
     * Create a baseline.
     *
     * @param  object    $baseline
     * @access public
     * @return int|false
     */
    public function create($baseline)
    {
        if(!empty($baseline->category))
        {
            $deliverables = $this->getBaselineDeliverable($baseline->category);
            $baseline->categoryVersion = array();
            foreach(explode(',', $baseline->category) as $category)
            {
                $baseline->categoryVersion[$category] = $deliverables[$category]->review;
            }
            $baseline->categoryVersion = json_encode($baseline->categoryVersion);
        }

        foreach(explode(',', $this->config->cm->create->requiredFields) as $field) $this->lang->object->$field = $this->lang->cm->$field;
        $this->dao->insert(TABLE_OBJECT)->data($baseline, 'comment')->autoCheck()->batchCheck($this->config->cm->create->requiredFields, 'notempty')->checkFlow()->exec();
        if(dao::isError()) return false;

        $baselineID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('cm', $baselineID, 'Opened', !empty($baseline->comment) ? $baseline->comment : '');

        $project = $this->loadModel('project')->getByID($baseline->project);

        $review = new stdclass();
        $review->title        = $baseline->title;
        $review->version      = $baseline->version;
        $review->project      = $project->id;
        $review->object       = $baselineID;
        $review->type         = 'baseline';
        $review->status       = 'draft';
        $review->createdBy    = !empty($baseline->createdBy)   ? $baseline->createdBy   : $this->app->user->account;
        $review->createdDate  = !empty($baseline->createdDate) ? $baseline->createdDate : helper::today();
        $review->deadline     = !empty($baseline->end) ? $baseline->end : null;

        $this->dao->insert(TABLE_REVIEW)->data($review)->exec();
        if(dao::isError()) return false;

        $reviewID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('review', $reviewID, 'Opened', !empty($baseline->comment) ? $baseline->comment : '');

        return $baselineID;
    }

    /**
     * 更新基线。
     * Update a base line.
     *
     * @param  object $baseline
     * @access public
     * @return bool
     */
    public function update($baseline)
    {
        $oldBaseline = $this->getByID($baseline->id);
        if(!empty($baseline->category))
        {
            $deliverables = $this->getBaselineDeliverable($baseline->category);
            $baseline->categoryVersion = array();
            foreach(explode(',', $baseline->category) as $category)
            {
                $baseline->categoryVersion[$category] = $deliverables[$category]->review;
            }
            $baseline->categoryVersion = json_encode($baseline->categoryVersion);
        }

        foreach(explode(',', $this->config->cm->edit->requiredFields) as $field) $this->lang->object->$field = $this->lang->cm->$field;
        $this->dao->update(TABLE_OBJECT)->data($baseline, 'comment')->autoCheck()->batchCheck($this->config->cm->edit->requiredFields, 'notempty')->checkFlow()->where('id')->eq($baseline->id)->exec();
        if(dao::isError()) return false;

        $review = new stdclass();
        $review->version = $baseline->version;
        $review->title   = $baseline->title;
        $this->dao->update(TABLE_REVIEW)->data($review)->where('object')->eq($baseline->id)->andWhere('type')->eq('baseline')->exec();

        $changes = common::createChanges($oldBaseline, $baseline);
        if(!empty($changes) || !empty($baseline->comment))
        {
            $actionID = $this->loadModel('action')->create('cm', $baseline->id, 'Edited', !empty($baseline->comment) ? $baseline->comment : '');
            $this->action->logHistory($actionID, $changes);
        }
        return true;
    }

    /**
     * 发起基线评审。
     * Create a baseline review.
     *
     * @param  object $baseline
     * @access public
     * @return bool
     */
    public function submit($baseline)
    {
        $project = $this->loadModel('project')->getByID($baseline->project);

        if(!empty($baseline->category))
        {
            $deliverables = $this->getBaselineDeliverable($baseline->category);
            $baseline->categoryVersion = array();
            foreach(explode(',', $baseline->category) as $category)
            {
                $baseline->categoryVersion[$category] = $deliverables[$category]->review;
            }
            $baseline->categoryVersion = json_encode($baseline->categoryVersion);
        }

        $reviewers = !empty($baseline->reviewer) ? $baseline->reviewer : array();
        $ccers     = !empty($baseline->ccer)     ? $baseline->ccer     : array();
        $idList    = !empty($baseline->ids)      ? $baseline->ids      : array();
        $result    = $this->loadModel('approval')->createApprovalObject($project->id, $baseline->id, 'baseline', $reviewers, $ccers, $idList, 'baseline', 'project');

        if(!empty($result['approvalID']))
        {
            $baseline->reviewers     = '';
            $baseline->status        = 'reviewing';
            $baseline->reviewResult  = '';
            $baseline->approval      = $result['approvalID'];

            if($result['result'] === 'pass')
            {
                $baseline->status       = 'pass';
                $baseline->reviewResult = 'pass';
            }
            elseif($result['result'] === 'fail')
            {
                $baseline->status       = 'reject';
                $baseline->reviewResult = 'reject';
            }

            $reviewers = $this->approval->getCurrentReviewers($result['approvalID']);
            $baseline->reviewers = implode(',', $reviewers);

            $this->dao->update(TABLE_OBJECT)->data($baseline, 'ids,reviewer,ccer')->where('id')->eq($baseline->id)->exec();

            $review = new stdclass();
            $review->status = $baseline->status == 'reject' ? 'fail' : $baseline->status;
            if(in_array($review->status, array('pass', 'fail'))) $review->result = $review->status;
            $this->dao->update(TABLE_REVIEW)->data($review)->where('object')->eq($baseline->id)->exec();
            if(!empty($baseline->categoryVersion))
            {
                $categoryVersion = json_decode($baseline->categoryVersion, true);
                if($this->loadModel('workflowGroup')->hasFeature($project->workflowGroup, 'change')) $this->loadModel('deliverable')->setFrozen($categoryVersion, $baseline->status == 'pass' ? 'yes' : 'tmp');
                if($baseline->status == 'pass') $this->dao->update(TABLE_REVIEW)->set('isBaseline')->eq('1')->where('id')->in($categoryVersion)->exec();
            }
        }

        $reviewID = $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($baseline->id)->fetch('id');
        if($reviewID) $this->loadModel('action')->create('review', (int)$reviewID, 'submited');
        $this->loadModel('action')->create('cm', $baseline->id, 'approvalsubmit');
        return !dao::isError();
    }

    /**
     * 撤回基线评审。
     * Recall baseline review.
     *
     * @param  int    $baselineID
     * @access public
     * @return bool
     */
    public function recall($baselineID)
    {
        $this->loadModel('approval')->cancel('baseline', $baselineID);

        $baseline = new stdclass();
        $baseline->reviewers    = '';
        $baseline->reviewResult = '';
        $baseline->status       = 'wait';
        $this->dao->update(TABLE_OBJECT)->data($baseline)->where('id')->eq($baselineID)->exec();

        $review = new stdclass();
        $review->status = 'draft';
        $this->dao->update(TABLE_REVIEW)->data($review)->where('object')->eq($baselineID)->exec();

        $baseline = $this->getByID($baselineID);
        if(!empty($baseline->categoryVersion))
        {
            $categoryVersion = json_decode($baseline->categoryVersion, true);
            $workflowGroupID = $this->dao->findByID($baseline->project)->from(TABLE_PROJECT)->fetch('workflowGroup');
            if($this->loadModel('workflowGroup')->hasFeature($workflowGroupID, 'change')) $this->loadModel('deliverable')->setFrozen($categoryVersion);
        }

        $review = $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($baselineID)->andWhere('type')->eq('baseline')->fetch();
        if($review) $this->loadModel('action')->create('review', $review->id, 'recall');
        $this->loadModel('action')->create('cm', $baselineID, 'approvalcancel');
        return !dao::isError();
    }

    /**
     * 评审基线。
     * Review baseline.
     *
     * @param  object $baseline
     * @access public
     * @return bool
     */
    public function review($baseline)
    {
        $approval = new stdclass();
        $approval->id          = $baseline->id;
        $approval->opinion     = $baseline->reviewOpinion;
        $approval->createdDate = helper::today();
        $approval->setReviewer = !empty($baseline->setReviewer) ? $baseline->setReviewer : '';

        if(in_array($baseline->reviewResult, array('pass', 'conditional')))
        {
            $result = $this->loadModel('approval')->pass('baseline', $approval, '', '', $baseline->reviewResult);
        }
        else
        {
            $result = $this->loadModel('approval')->reject('baseline', $approval);
        }

        $reviewers = $this->approval->getCurrentReviewers($baseline->approval);
        if(is_array($result))
        {
            $result['result'] = $result['result'] == 'fail' ? 'reject' : '';
            $baseline->status = $result['finished'] ? $result['result'] : 'reviewing';
        }
        else
        {
            if($result === true)
            {
                $approval = $this->approval->getByObject('baseline', $baseline->id);
                $baseline->status = $approval->result == 'fail' ? 'reject' : 'pass';
            }
            else
            {
                $baseline->status = 'reviewing';
            }
        }

        $baseline->reviewers = implode(',', $reviewers);
        $this->dao->update(TABLE_OBJECT)->data($baseline, 'setReviewer,approval')->where('id')->eq($baseline->id)->exec();

        $review   = $this->dao->select('id,reviewedBy')->from(TABLE_REVIEW)->where('object')->eq($baseline->id)->fetch();
        $reviewID = isset($review->id) ? $review->id : 0;
        if($review)
        {
            $reviewers = explode(',', $review->reviewedBy);
            if(array_search($this->app->user->account, $reviewers) === false) $reviewers[] = $this->app->user->account;
            $reviewers = implode(',', $reviewers);

            $review = new stdclass();
            $review->status           = $baseline->status == 'reject' ? 'fail' : $baseline->status;
            $review->lastReviewedBy   = $this->app->user->account;
            $review->lastReviewedDate = helper::today();
            $review->reviewedBy       = $reviewers;
            if(in_array($review->status, array('pass', 'fail'))) $review->result = $review->status;
            $this->dao->update(TABLE_REVIEW)->data($review)->where('id')->eq($reviewID)->exec();
        }

        $baseline = $this->getByID($baseline->id);
        if(!empty($baseline->categoryVersion))
        {
            $categoryVersion  = json_decode($baseline->categoryVersion, true);
            $workflowGroupID  = $this->dao->findByID($baseline->project)->from(TABLE_PROJECT)->fetch('workflowGroup');
            $hasChangeFeature = $this->loadModel('workflowGroup')->hasFeature($workflowGroupID, 'change');
            if($hasChangeFeature && in_array($baseline->status, array('pass', 'reject'))) $this->loadModel('deliverable')->setFrozen($categoryVersion, $baseline->status == 'pass' ? 'yes' : '');
            if($baseline->status == 'pass') $this->dao->update(TABLE_REVIEW)->set('isBaseline')->eq('1')->where('id')->in($categoryVersion)->exec();
        }

        $approvalNodeID = $this->dao->select('*')->from(TABLE_APPROVALNODE)
            ->where('approval')->eq($baseline->approval)
            ->andWhere('type')->eq('review')
            ->andWhere('result')->eq($baseline->reviewResult == 'reject' ? 'fail' : $baseline->reviewResult)
            ->andWhere('reviewedBy')->eq($this->app->user->account)
            ->orderBy('id_desc')
            ->fetch('id');
        if($approvalNodeID) $this->loadModel('file')->saveUpload('approvalnode', $approvalNodeID);

        $this->loadModel('action')->create('cm', $baseline->id, $baseline->reviewResult == 'reject' ? 'approvalreject' : 'approvalpass');
        if($reviewID) $this->action->create('review', $reviewID, 'reviewed', $baseline->reviewOpinion, $baseline->reviewResult == 'reject' ? 'fail' : 'pass');
        return !dao::isError();
    }

    /**
     * Get report data.
     *
     * @param  int    $projectID
     * @param  string $type
     * @param  string $orderBy
     * @access public
     * @return array
     */
    public function getReportInfo($projectID, $type = 'baseline', $orderBy = 't2.id')
    {
        $project = $this->loadModel('project')->getByID($projectID);

        $issue = $this->loadModel('reviewissue')->getProjectIssue($projectID, $type, $orderBy);

        $audit = $this->dao->select('*')->from(TABLE_OBJECT)
            ->where('project')->eq($projectID)
            ->andWhere('type')->eq('taged')
            ->andWhere('status')->eq('pass')
            ->andWhere('deleted')->eq(0)
            ->fetchAll('id');

        return array('project' => $project, 'audit' => $audit, 'issue' => $issue);
    }

    /**
     * 根据基线获取基线下的交付物列表。
     * Get baseline deliverable.
     *
     * @param  object $baseline
     * @access public
     * @return array
     */
    public function getBaselineDeliverable($deliverableIds, $deliverableVersions = '')
    {
        $deliverables = $this->dao->select('t1.*,t1.name as title,t2.name,t2.systemList,t2.category,t4.items')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_DELIVERABLE)->alias('t2')->on('t1.deliverable = t2.id')
            ->leftJoin(TABLE_REVIEW)->alias('t3')->on('t1.id = t3.deliverable AND t3.id = t1.review')
            ->leftJoin(TABLE_OBJECT)->alias('t4')->on('t3.object = t4.id')
            ->where('t1.id')->in($deliverableIds)
            ->fetchAll('id');

        if(!empty($deliverableVersions))
        {
            $reviews = $this->dao->select('id,version')->from(TABLE_REVIEW)->where('deliverable')->in($deliverableIds)->fetchPairs();
            $deliverableVersions = json_decode($deliverableVersions, true);
            foreach($deliverables as $deliverable)
            {
                $deliverable->review  = $deliverableVersions[$deliverable->id];
                $deliverable->version = zget($reviews, $deliverableVersions[$deliverable->id]);
            }
        }

        return $deliverables;
    }

    /**
     * 检查按钮操作权限。
     * Judge button if can clickable.
     *
     * @param  object $baseline
     * @param  string $action
     * @access public
     * @return bool
     */
    public static function isClickable($baseline, $action)
    {
        global $app;
        $action = strtolower($action);

        if(!empty($baseline->deleted)) return false;
        if($action == 'submit')   return $baseline->status == 'wait' || $baseline->status == 'reject' || $baseline->status == 'reverting';
        if($action == 'recall')   return $baseline->status == 'reviewing' && $app->control->loadModel('approval')->canCancel($baseline);
        if($action == 'edit')     return $baseline->status == 'wait' || $baseline->status == 'reject' || $baseline->status == 'reverting';
        if($action == 'delete')   return $baseline->status != 'pass';
        if($action == 'progress') return !empty($baseline->approval);
        return true;
    }
}

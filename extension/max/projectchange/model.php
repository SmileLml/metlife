<?php
/**
 * The model file of projectchange module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2023 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.zentao.net)
 * @license     ZPL(https://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Tingting Dai <daitingting@easycorp.ltd>
 * @package     projectchange
 * @link        https://www.zentao.net
 */
class projectchangeModel extends model
{
    /**
     * 获取某个项目变更。
     * Get project change by id.
     *
     * @param  int $projectchangeID
     * @access public
     * @return object|bool
     */
    public function getByID($projectchangeID)
    {
        $projectchange = $this->dao->select('*')->from(TABLE_PROJECTCHANGE)->where('id')->eq($projectchangeID)->fetch();
        if(!$projectchange) return false;

        $projectchange->reviewID = $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($projectchangeID)->andWhere('type')->eq('projectchange')->orderBy('id_desc')->fetch('id');

        $projectchange = $this->loadModel('file')->replaceImgURL($projectchange, 'desc');
        $projectchange->files = $this->file->getByObject('projectchange', $projectchangeID);

        $pendingReviews = $this->loadModel('approval')->getPendingReviews('projectchange');
        $projectchange->isPending = !empty($pendingReviews[$projectchange->id]);

        return $projectchange;
    }

    /**
     * 获取项目变更列表。
     * Get project chanage list.
     *
     * @param  int    $projectID
     * @param  string $browseType
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getList($projectID, $browseType, $orderBy = 'id_desc', $pager = null)
    {
        $projectchanges = $this->dao->select('t1.*, t2.id AS reviewID')->from(TABLE_PROJECTCHANGE)->alias('t1')
            ->leftJoin(TABLE_REVIEW)->alias('t2')->on("t2.type = 'projectchange' AND t1.id = t2.object")
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.project')->eq($projectID)
            ->beginIF($browseType != 'all')->andWhere('t1.status')->eq($browseType)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('', false);

        $pendingReviews = $this->loadModel('approval')->getPendingReviews('projectchange');
        foreach($projectchanges as $projectchange) $projectchange->isPending = !empty($pendingReviews[$projectchange->id]);

        return $projectchanges;
    }

    /**
     *  发起项目变更。
     *  Create project change.
     *
     * @param  object $formData
     * @access public
     * @return bool|int
     */
    public function create($formData)
    {
        if(!empty($formData->deliverable))
        {
            $deliverables = $this->loadModel('cm')->getBaselineDeliverable($formData->deliverable);

            $formData->deliverableVersion = array();
            foreach(explode(',', $formData->deliverable) as $deliverable)
            {
                $formData->deliverableVersion[$deliverable] = $deliverables[$deliverable]->review;
            }
            $formData->deliverableVersion = json_encode($formData->deliverableVersion);
        }

        $this->dao->insert(TABLE_PROJECTCHANGE)->data($formData, 'comment')->autoCheck()->batchCheck($this->config->projectchange->create->requiredFields, 'notempty')->checkFlow()->exec();
        if(dao::isError()) return false;

        $projectchangeID = $this->dao->lastInsertID();

        $this->loadModel('action')->create('projectchange', $projectchangeID, 'created', $formData->comment);
        $this->loadModel('file')->saveUpload('projectchange', $projectchangeID);

        $review = new stdclass();
        $review->title        = $formData->name;
        $review->project      = $formData->project;
        $review->object       = $projectchangeID;
        $review->type         = 'projectchange';
        $review->status       = 'draft';
        $review->createdBy    = !empty($formData->createdBy)   ? $formData->createdBy   : $this->app->user->account;
        $review->createdDate  = !empty($formData->createdDate) ? $formData->createdDate : helper::today();
        $review->deadline     = !empty($formData->deadline)    ? $formData->deadline    : null;

        $this->dao->insert(TABLE_REVIEW)->data($review)->exec();
        if(dao::isError()) return false;

        $reviewID = $this->dao->lastInsertID();
        $this->loadModel('action')->create('review', $reviewID, 'Opened', $formData->comment);
        return $projectchangeID;
    }

    /**
     * 更新项目变更。
     * Update project change.
     *
     * @param  object $projectchange
     * @access public
     * @return bool
     */
    public function update($projectchange)
    {
        $oldProjectchange = $this->getByID($projectchange->id);

        if(!empty($projectchange->deliverable))
        {
            $deliverables = $this->loadModel('cm')->getBaselineDeliverable($projectchange->deliverable);

            $projectchange->deliverableVersion = array();
            foreach(explode(',', $projectchange->deliverable) as $deliverable)
            {
                $projectchange->deliverableVersion[$deliverable] = $deliverables[$deliverable]->review;
            }
            $projectchange->deliverableVersion = json_encode($projectchange->deliverableVersion);
        }

        $this->dao->update(TABLE_PROJECTCHANGE)->data($projectchange, 'comment,deleteFiles,renameFiles')->autoCheck()->batchCheck($this->config->projectchange->edit->requiredFields, 'notempty')->checkFlow()->where('id')->eq($projectchange->id)->exec();
        if(dao::isError()) return false;

        $this->loadModel('file')->saveUpload('projectchange', $projectchange->id);

        $review = new stdclass();
        $review->deadline = $projectchange->deadline;
        $review->title    = $projectchange->name;
        $this->dao->update(TABLE_REVIEW)->data($review)->where('object')->eq($projectchange->id)->andWhere('type')->eq('projectchange')->exec();

        $this->loadModel('file')->processFileDiffsForObject('projectchange', $oldProjectchange, $projectchange);

        $changes = common::createChanges($oldProjectchange, $projectchange);

        if(!empty($changes) || !empty($projectchange->comment))
        {
            $actionID = $this->loadModel('action')->create('projectchange', $projectchange->id, 'Edited', !empty($projectchange->comment) ? $projectchange->comment : '');
            $this->action->logHistory($actionID, $changes);
        }

        return true;
    }

    /**
     * 发起项目变更评审。
     * Create a project change review.
     *
     * @param  object $projectchange
     * @access public
     * @return bool
     */
    public function submit($projectchange)
    {
        if(!empty($projectchange->deliverable))
        {
            $deliverables = $this->loadModel('cm')->getBaselineDeliverable($projectchange->deliverable);

            $projectchange->deliverableVersion = array();
            foreach(explode(',', $projectchange->deliverable) as $deliverable)
            {
                $projectchange->deliverableVersion[$deliverable] = $deliverables[$deliverable]->review;
            }
            $projectchange->deliverableVersion = json_encode($projectchange->deliverableVersion);
        }

        $reviewers = !empty($projectchange->reviewer) ? $projectchange->reviewer : array();
        $ccers     = !empty($projectchange->ccer)     ? $projectchange->ccer     : array();
        $idList    = !empty($projectchange->ids)      ? $projectchange->ids      : array();
        $project   = $this->loadModel('project')->getByID($projectchange->project);

        $this->loadModel('action')->create('projectchange', $projectchange->id, 'approvalsubmit');
        $reviewID = $this->dao->select('id')->from(TABLE_REVIEW)->where('type')->eq('projectchange')->andWhere('object')->eq($projectchange->id)->fetch('id');
        if($reviewID) $this->loadModel('action')->create('review', $reviewID, 'submited');
        $result = $this->loadModel('approval')->createApprovalObject($project->id, $projectchange->id, 'projectchange', $reviewers, $ccers, $idList, 'change', 'project');

        if(!empty($result['approvalID']))
        {
            $projectchange->reviewers     = '';
            $projectchange->status        = 'reviewing';
            $projectchange->reviewResult  = '';
            $projectchange->approval      = $result['approvalID'];

            $deliverableFrozen = 'tmp';
            if($result['result'] === 'pass')
            {
                $projectchange->status       = 'pass';
                $projectchange->reviewResult = 'pass';

                $deliverableFrozen = '';
            }
            if($result['result'] === 'fail')
            {
                $projectchange->status       = 'reject';
                $projectchange->reviewResult = 'reject';

                $deliverableFrozen = 'yes';
            }

            $reviewers = $this->approval->getCurrentReviewers($result['approvalID']);
            $projectchange->reviewers = implode(',', $reviewers);

            $this->dao->update(TABLE_PROJECTCHANGE)->data($projectchange, 'ids,reviewer,ccer')->where('id')->eq($projectchange->id)->exec();

            $reviewStatus = $projectchange->status == 'reject' ? 'fail' : $projectchange->status;
            $this->dao->update(TABLE_REVIEW)->set('status')->eq($reviewStatus)->where('type')->eq('projectchange')->andWhere('object')->eq($projectchange->id)->exec();

            if($deliverableFrozen != 'yes' && !empty($projectchange->deliverableVersion))
            {
                $deliverableVersion = json_decode($projectchange->deliverableVersion, true);
                $this->loadModel('deliverable')->setFrozen($deliverableVersion, $deliverableFrozen, 'all');
            }
        }

        return !dao::isError();
    }

    /**
     * 撤回项目变更评审。
     * Recall project change review.
     *
     * @param  int    $projectchangeID
     * @access public
     * @return bool
     */
    public function recall($projectchangeID)
    {
        $this->loadModel('action')->create('projectchange', $projectchangeID, 'approvalcancel');
        $this->loadModel('approval')->cancel('projectchange', $projectchangeID);

        $reviewID = $this->dao->select('id')->from(TABLE_REVIEW)->where('type')->eq('projectchange')->andWhere('object')->eq($projectchangeID)->fetch('id');
        if($reviewID) $this->loadModel('action')->create('review', $reviewID, 'recall');

        $oldProjectchange = $this->getByID($projectchangeID);

        $projectchange = new stdclass();
        $projectchange->reviewers    = '';
        $projectchange->reviewResult = '';
        $projectchange->status       = 'wait';
        $this->dao->update(TABLE_PROJECTCHANGE)->data($projectchange)->autoCheck()->where('id')->eq($projectchangeID)->exec();

        $this->dao->update(TABLE_REVIEW)->set('status')->eq('draft')->where('type')->eq('projectchange')->andWhere('object')->eq($projectchangeID)->exec();

        if(!empty($oldProjectchange->deliverableVersion))
        {
            $deliverableVersion = json_decode($oldProjectchange->deliverableVersion, true);
            $this->loadModel('deliverable')->setFrozen($deliverableVersion, 'yes');
        }

        return !dao::isError();
    }

    /**
     * 检查操作按钮是否可点击。
     * Adjust the action is clickable.
     *
     * @param  object  $projectchange
     * @param  string  $action
     *
     * @access public
     * @return bool
     */
    public static function isClickable($projectchange, $action)
    {
        global $app;

        $action = strtolower($action);

        if($projectchange->deleted == '1') return false;

        if($action == 'edit')     return in_array($projectchange->status, array('wait', 'reject', 'reverting'));
        if($action == 'delete')   return in_array($projectchange->status, array('wait', 'reject', 'reverting'));
        if($action == 'submit')   return $projectchange->status == 'wait' || $projectchange->status == 'reject' || $projectchange->status == 'reverting';
        if($action == 'recall')   return $projectchange->status == 'reviewing' && $app->control->loadModel('approval')->canCancel($projectchange);
        if($action == 'progress') return !empty($projectchange->approval);

        return true;
    }
}

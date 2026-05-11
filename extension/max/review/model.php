<?php
/**
 * The model file of review module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     model
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class reviewModel extends model
{
    /**
     * Get review list.
     *
     * @param  int    $projectID
     * @param  string $type
     * @param  string $browseType
     * @param  string $orderBy
     * @param  object $pager
     * @param  int    $queryID
     * @access public
     * @return array
     */
    public function getList($projectID = 0, $type = '', $browseType = '', $orderBy = '', $pager = null, $queryID = 0)
    {
        if(common::isTutorialMode()) return $this->loadModel('tutorial')->getReviews();

        $reviewQuery = '';
        if($browseType == 'bysearch')
        {
            $query = $queryID ? $this->loadModel('search')->getQuery($queryID) : '';
            if($query)
            {
                $this->session->set('reviewQuery', $query->sql);
                $this->session->set('reviewForm', $query->form);
            }
            if($this->session->reviewQuery == false) $this->session->set('reviewQuery', ' 1=1');
            $reviewQuery = $this->session->reviewQuery;
            $reviewQuery = preg_replace('/`(\w+)`/', 't1.`$1`', $reviewQuery);
            $reviewQuery = preg_replace('/t1\.(`object`)/', 't2.`category`', $reviewQuery);
            $reviewQuery = preg_replace('/t1\.(`version`)/', 't2.`version`', $reviewQuery);
            $reviewQuery = preg_replace('/t1\.(`product`)/', 't2.`product`', $reviewQuery);
        }

        $orderBy = str_replace(array('version', 'categroy'), array('t1.version', 't2.category'), $orderBy);

        $pendingList['review']        = $this->loadModel('approval')->getPendingReviews('review');
        $pendingList['baseline']      = $this->approval->getPendingReviews('baseline');
        $pendingList['projectchange'] = $this->approval->getPendingReviews('projectchange');

        $project        = $this->loadModel('project')->fetchByID($projectID);
        $projectIdList  = $this->dao->select('id')->from(TABLE_PROJECT)->where('id')->eq($projectID)->orWhere('project')->eq($projectID)->fetchPairs();
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature((int)$project->workflowGroup, 'deliverable');
        $hasBaseline    = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'cm');
        $hasChange      = $this->workflowgroup->hasFeature((int)$project->workflowGroup, 'change');
        if($browseType == 'wait')
        {
            $reviews = $this->dao->select("t1.*, IF(t1.type != 'projectchange', t2.category, t3.deliverable) AS category, IF(t1.type != 'projectchange', t2.version, '') AS version, IF(t1.type != 'projectchange', t2.approval, t3.approval) AS approval")->from(TABLE_REVIEW)->alias('t1')
                ->leftJoin(TABLE_OBJECT)->alias('t2')->on("t1.object=t2.id AND t1.type != 'projectchange'")
                ->leftJoin(TABLE_PROJECTCHANGE)->alias('t3')->on("t1.object=t3.id AND t1.type = 'projectchange'")
                ->leftJoin(TABLE_PROJECT)->alias('t4')->on('t1.project=t4.id')
                ->where('t1.deleted')->eq(0)
                ->andWhere('(t1.id')->in($pendingList['review'])
                ->orWhere('t1.object')->in($pendingList['baseline'])
                ->orWhere('t1.object')->in($pendingList['projectchange'])
                ->markRight(1)
                ->andWhere('t4.deleted')->eq(0)
                ->beginIF($projectID)->andWhere('t1.project')->in($projectIdList)->fi()
                ->beginIF($type != 'all')->andWhere('t1.type')->eq($type)->fi()
                ->beginIF(!$hasDeliverable)->andWhere('t1.type')->ne('deliverable')->fi()
                ->beginIF(!$hasBaseline)->andWhere('t1.type')->ne('baseline')->fi()
                ->beginIF(!$hasChange)->andWhere('t1.type')->ne('projectchange')->fi()
                ->orderBy($orderBy)
                ->page($pager)
                ->fetchAll('id');
        }
        else
        {
            $reviews = $this->dao->select("t1.*, IF(t1.type != 'projectchange', t2.category, t3.deliverable) AS category, IF(t1.type != 'projectchange', t2.version, '') AS version, IF(t1.type != 'projectchange', t2.approval, t3.approval) AS approval")->from(TABLE_REVIEW)->alias('t1')
                ->leftJoin(TABLE_OBJECT)->alias('t2')->on("t1.object=t2.id AND t1.type != 'projectchange'")
                ->leftJoin(TABLE_PROJECTCHANGE)->alias('t3')->on("t1.object=t3.id AND t1.type = 'projectchange'")
                ->where('t1.deleted')->eq(0)
                ->beginIF($type != 'all')->andWhere('t1.type')->eq($type)->fi()
                ->beginIF($projectID)->andWhere('t1.project')->in($projectIdList)->fi()
                ->beginIF($browseType == 'reviewing')->andWhere('t1.status')->eq('reviewing')->fi()
                ->beginIF($browseType == 'done')->andWhere('t1.status')->eq('done')->fi()
                ->beginIF($browseType == 'reviewedbyme')
                ->andWhere("CONCAT(',', t1.reviewedBy, ',')")->like("%,{$this->app->user->account},%")
                ->fi()
                ->beginIF($browseType == 'createdbyme')
                ->andWhere('t1.createdBy')->eq($this->app->user->account)
                ->fi()
                ->beginIF($browseType == 'bysearch')->andWhere($reviewQuery)->fi()
                ->beginIF(!$hasDeliverable)->andWhere('t1.type')->ne('deliverable')->fi()
                ->beginIF(!$hasBaseline)->andWhere('t1.type')->ne('baseline')->fi()
                ->beginIF(!$hasChange)->andWhere('t1.type')->ne('projectchange')->fi()
                ->orderBy($orderBy)
                ->page($pager)
                ->fetchAll('id');
        }

        /* Process the sql, get the conditon partion, save it to session. */
        $this->loadModel('common')->saveQueryCondition($this->dao->get(), 'review');

        $approvals = $this->dao->select('max(approval) as approval,objectID')->from(TABLE_APPROVALOBJECT)
            ->where('objectType')->eq('review')
            ->andWhere('objectID')->in(array_keys($reviews))
            ->groupBy('objectID')
            ->fetchAll('objectID');

        foreach($reviews as $id => $review)
        {
            if(empty($reviews[$id]->approval)) $reviews[$id]->approval = isset($approvals[$id]) ? $approvals[$id]->approval : 0;

            $reviews[$id]->isPending = !empty($pendingList['review'][$id]);
            if($review->type == 'baseline')      $reviews[$id]->isPending = !empty($pendingList['baseline'][$review->object]);
            if($review->type == 'projectchange') $reviews[$id]->isPending = !empty($pendingList['projectchange'][$review->object]);
        }

        return $reviews;
    }

    /**
     * Get by list.
     *
     * @param  int    $projectID
     * @param  array  $idList
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return void
     */
    public function getByList($projectID = 0, $idList = array(), $orderBy = 'id_desc', $pager = null)
    {
        $typeList = array('decision');
        if(helper::hasFeature('cm'))             $typeList[] = 'baseline';
        if(helper::hasFeature('deliverable'))    $typeList[] = 'deliverable';
        if(helper::hasFeature('project_change')) $typeList[] = 'projectchange';

        $reviews = $this->dao->select('t1.*, t2.version, t2.category, t2.product')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')->on("t1.object=t2.id AND t1.type != 'projectchange'")
            ->leftJoin(TABLE_PROJECTCHANGE)->alias('t3')->on("t1.object=t3.id AND t1.type = 'projectchange'")
            ->leftJoin(TABLE_PROJECT)->alias('t4')->on('t1.project=t4.id')
            ->where('t1.deleted')->eq(0)
            ->andWhere('t1.type')->in($typeList)
            ->andWhere('t1.id')->in($idList)
            ->andWhere('t4.deleted')->eq(0)
            ->beginIF($projectID)->andWhere('t1.project')->eq($projectID)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id');

        $approvals = $this->dao->select('max(approval) as approval,objectID')->from(TABLE_APPROVALOBJECT)
            ->where('objectType')->eq('review')
            ->andWhere('objectID')->in(array_keys($reviews))
            ->groupBy('objectID')
            ->fetchAll('objectID');

        foreach($reviews as $id => $review)
        {
            $reviews[$id]->approval = isset($approvals[$id]) ? $approvals[$id]->approval : 0;
        }

        return $reviews;
    }

    /**
     * Get review pairs.
     *
     * @param  int    $projectID
     * @param  int    $productID
     * @param  bool   $withVersion true|false
     * @access public
     * @return void
     */
    public function getPairs($projectID, $productID, $withVersion = false)
    {
        $reviews = $this->dao->select('t1.id, t1.title, t2.version')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')
            ->on('t1.object=t2.id')
            ->where('t1.deleted')->eq(0)
            ->beginIF($projectID)->andWhere('t1.project')->eq($projectID)->fi()
            ->beginIF($productID)->andWhere('t2.product')->eq($productID)->fi()
            ->orderBy('t1.id asc')
            ->fetchAll();

        $pairs = array();
        foreach($reviews as $id => $review) $pairs[$review->id] = $withVersion ? $review->title . '-' . $review->version : $review->title;

        return $pairs;
    }

    /**
     * Get review by id.
     *
     * @param  int    $reviewID
     * @access public
     * @return object|false
     */
    public function getByID($reviewID)
    {
        if(!$reviewID) return false;

        if(common::isTutorialMode()) return $this->loadModel('tutorial')->getReview();

        $review = $this->dao->select("t1.*, IF(t1.type != 'projectchange', t2.category, t3.deliverable) AS category, IF(t1.type != 'projectchange', t2.id, 0) AS objectID, IF(t1.type != 'projectchange', t2.categoryVersion, t3.deliverableVersion) AS categoryVersion, IF(t1.type != 'projectchange', t2.data, NULL) AS data, if(t1.type != 'projectchange', t2.product, 0) AS product, t4.doc, if(t1.type != 'projectchange', t2.approval, t3.approval) AS approval")->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')->on("t1.object=t2.id AND t1.type != 'projectchange'")
            ->leftJoin(TABLE_PROJECTCHANGE)->alias('t3')->on("t1.object=t3.id AND t1.type = 'projectchange'")
            ->leftJoin(TABLE_PROJECTDELIVERABLE)->alias('t4')->on('t1.deliverable=t4.id')
            ->where('t1.id')->eq((int)$reviewID)
            ->fetch();

       $review->oldCategory = $review->type == 'deliverable' ? $this->dao->select('category')->from(TABLE_DELIVERABLE)->where('id')->eq($review->category)->fetch('category') : ''; // PP

        $pointLatestReviews = array();
        if($this->config->edition == 'ipd' && $review) $pointLatestReviews = $this->getPointLatestReviews($review->project);

        if(!empty($review))
        {
            $review->latestReview = !empty($pointLatestReviews[$review->category]) ? $pointLatestReviews[$review->category]->id : $reviewID;
            $review->files        = $this->loadModel('file')->getByObject('review', $review->id);

            $this->loadModel('approval');
            $pendingReviews['review']        = $this->approval->getPendingReviews('review');
            $pendingReviews['baseline']      = $this->approval->getPendingReviews('baseline');
            $pendingReviews['projectchange'] = $this->approval->getPendingReviews('projectchange');

            $review->isPending = !empty($pendingReviews['review'][$review->id]);
            if($review->type == 'baseline')      $review->isPending = !empty($pendingReviews['baseline'][$review->object]);
            if($review->type == 'projectchange') $review->isPending = !empty($pendingReviews['projectchange'][$review->object]);

            /* 多个交付物的情况，详情和评审页面逐条展示交付物详情。 */
            $deliverables = array();
            if($review->type == 'projectchange')
            {
                $deliverables = $this->loadModel('cm')->getBaselineDeliverable($review->category, $review->categoryVersion);
                foreach($deliverables as $deliverable)
                {
                    $baseline = $this->dao->select('id,title,version')->from(TABLE_OBJECT)->where('status')->eq('pass')->andWhere("CONCAT(',', categoryVersion, ',')")->like("%\"{$deliverable->id}\":{$deliverable->review}%")->orderBy('id_desc')->fetch();
                    $deliverable->baseline        = $baseline->title;
                    $deliverable->baselineVersion = $baseline->version;
                }
            }
            elseif($review->type == 'decision')
            {
                $categoryVersion = json_decode($review->categoryVersion, true);
                $deliverables    = $this->dao->select('t1.id, t1.name, t1.doc, t2.template, t2.version, t2.docVersion, t3.data')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
                    ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.id=t2.deliverable')
                    ->leftJoin(TABLE_OBJECT)->alias('t3')->on('t2.object=t3.id')
                    ->where('t1.id')->in(array_keys($categoryVersion))
                    ->fetchAll('id');
            }
            elseif($review->type == 'baseline')
            {
                $categoryVersion = json_decode($review->categoryVersion, true);
                $deliverables    = $this->dao->select('t1.id, t1.name, t1.doc, t2.template, t2.version, t2.docVersion, t3.data')->from(TABLE_PROJECTDELIVERABLE)->alias('t1')
                    ->leftJoin(TABLE_REVIEW)->alias('t2')->on('t1.id=t2.deliverable')
                    ->leftJoin(TABLE_OBJECT)->alias('t3')->on('t2.object=t3.id')
                    ->where('t2.id')->in($categoryVersion)
                    ->fetchAll('id');
            }

            foreach($deliverables as $deliverable)
            {
                if(!empty($deliverable->doc))
                {
                    $deliverable->doc = $this->loadModel('doc')->getById($deliverable->doc, $deliverable->docVersion);
                }
                elseif(!empty($deliverable->data))
                {
                    $deliverable->data = $this->parseDocURL($deliverable->data);
                }
            }

            $review->deliverables = $deliverables;

            if(strpos($review->data, 'tml-zentaolist') !== false)
            {
                $review->data = $this->parseDocURL($review->data);
            }
        }

        return $review;
    }

    /**
     * 获取单条评审流程信息。
     * Get review flow by id.
     *
     * @param  int          $flowID
     * @access public
     * @return object|false
     */
    public function getReviewFlowByID($flowID)
    {
        return $this->dao->select('id,root,flow,objectType,IF(objectID != 0, objectID, objectType) AS objectID, extra')->from(TABLE_APPROVALFLOWOBJECT)->where('id')->eq($flowID)->fetch();
    }

    /**
     * 获取评审流程列表。
     * Get review flow list.
     *
     * @param  int    $groupID
     * @param  string $browseType
     * @param  int    $param
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getReviewFlowList($groupID = 0, $browseType = 'deliverable', $param = 0, $orderBy = 'id_asc', $pager = null)
    {
        /* 不展示隐藏的交付物的评审流程。 */
        $hiddenDeliverables = array();
        if($browseType == 'deliverable')
        {
            $hiddenDeliverables = $this->dao->select('id')->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($groupID)->andWhere('status')->eq('hidden')->fetchPairs();
        }

        $hasBaseline = $this->loadModel('workflowgroup')->hasFeature($groupID, 'cm');
        $hasChange   = $this->workflowgroup->hasFeature($groupID, 'change');

        return $this->dao->select('id,root,flow,objectType,IF(objectID != 0, objectID, objectType) AS objectID,relatedBy,relatedDate,extra')->from(TABLE_APPROVALFLOWOBJECT)
                ->where('root')->eq($groupID)
                ->andWhere('objectType')->in('deliverable,decision,baseline,change')
                ->beginIF($browseType == 'deliverable')
                ->andWhere('objectType')->eq('deliverable')
                ->andWhere('objectID')->notin($hiddenDeliverables)
                ->fi()
                ->beginIF($browseType == 'decision')->andWhere('objectType')->eq('decision')->fi()
                ->beginIF($browseType == 'baseline')->andWhere('objectType')->eq('baseline')->fi()
                ->beginIF($browseType == 'projectchange')->andWhere('objectType')->eq('change')->fi()
                ->beginIF(!$hasBaseline)->andWhere('objectType')->ne('baseline')->fi()
                ->beginIF(!$hasChange)->andWhere('objectType')->ne('change')->fi()
                ->orderBy($orderBy)
                ->page($pager)
                ->fetchAll('id');
    }

    /**
     * 获取评审流程的键值对。
     * Get review flow pairs.
     *
     * @param  int    $groupID
     * @access public
     * @return array
     */
    public function getReviewFlowPairs($groupID)
    {
        $deliverables   = array();
        $hasDeliverable = $this->loadModel('workflowgroup')->hasFeature($groupID, 'deliverable');
        if($hasDeliverable)
        {
            $deliverables = $this->dao->select("CONCAT('deliverable', id),name")->from(TABLE_DELIVERABLE)->where('workflowGroup')->eq($groupID)->andWhere('status')->ne('hidden')->fetchPairs();
        }

        $hasBaseline = $this->loadModel('workflowgroup')->hasFeature($groupID, 'cm');
        if(!$hasBaseline) $this->lang->review->baselineReviews = array();

        $decisions    = $this->dao->select("CONCAT('decision', id),title")->from(TABLE_DECISION)->where('workflowGroup')->eq($groupID)->fetchPairs();
        $reviewFlows  = arrayUnion($deliverables, $decisions, $this->lang->review->baselineReviews);
        $reviews      = $this->getReviewFlowList($groupID, 'all');
        $reviewPairs  = array();
        foreach($reviews as $review)
        {
            $key = $review->objectType . $review->objectID;
            if($review->objectType == 'change' || $review->objectType == 'deliverable' && !isset($deliverables[$key])) continue; // 不展示隐藏的交付物的评审流程。

            $reviewPairs[$review->id] = zget($reviewFlows, $key);
            if($review->extra == 'baseline') $reviewPairs[$review->id] = zget($reviewFlows, $review->objectType);
        }

        return $reviewPairs;
    }

    /**
     * Get user review.
     *
     * @param  string $browseType
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return void
     */
    public function getUserReviews($browseType, $orderBy, $pager = null)
    {
        return $this->dao->select('t1.*, t2.version, t2.category, t2.product')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')
            ->on('t1.object=t2.id')
            ->where('t1.deleted')->eq(0)
            ->beginIF($browseType == 'reviewing')->andWhere('t1.status')->eq('reviewing')->fi()
            ->beginIF($browseType == 'done')->andWhere('t1.status')->eq('done')->fi()
            ->beginIF($browseType == 'needreview')
            ->andWhere('t1.status')->eq('reviewing')
            ->andWhere("CONCAT(',', t1.reviewedBy, ',')")->like("%,{$this->app->user->account},%")
            ->fi()
            ->beginIF($browseType == 'reviewedbyme')
            ->andWhere("CONCAT(',', t1.reviewedBy, ',')")->like("%,{$this->app->user->account},%")
            ->fi()
            ->beginIF($browseType == 'createdbyme')
            ->andWhere('t1.createdBy')->eq($this->app->user->account)
            ->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll();
    }

    /**
     * Get review result by user.
     *
     * @param  int    $reviewID
     * @param  string $type
     * @access public
     * @return void
     */
    public function getResultByUser($reviewID, $type = 'review')
    {
        $result = $this->dao->select('*')->from(TABLE_REVIEWRESULT)
            ->where('review')->eq($reviewID)
            ->andWhere('reviewer')->eq($this->app->user->account)
            ->andWhere('type')->eq($type)
            ->fetch();

        if($result) $result = $this->loadModel('file')->replaceImgURL($result, 'opinion');
        return $result;
    }

    /**
     * Get review result by user list.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function getResultByUserList($reviewID, $type = 'review')
    {
        $results = $this->dao->select('*')->from(TABLE_REVIEWRESULT)
            ->where('review')->eq($reviewID)
            ->andWhere('type')->eq($type)
            ->fetchAll('reviewer');

        foreach($results as $user => $result)
        {
            if($result) $result = $this->loadModel('file')->replaceImgURL($result, 'opinion');
            $results[$user] = $result;
        }

        return $results;
    }

    /**
     * Get review pairs of a user.
     *
     * @param  string $account
     * @param  int    $limit
     * @param  string $status all|draft|reviewing|pass|fail|auditing|done
     * @param  array  $skipProjectIDList
     * @access public
     * @return array
     */
    public function getUserReviewPairs($account, $limit = 0, $status = 'all', $skipProjectIDList = array())
    {
        $stmt = $this->dao->select('t1.id, t1.title, t2.name as project')
            ->from(TABLE_REVIEW)->alias('t1')
            ->leftjoin(TABLE_PROJECT)->alias('t2')->on('t1.project = t2.id')
            ->where("CONCAT(',', t1.reviewedBy, ',')")->like("%,{$account},%")
            ->andWhere('t1.deleted')->eq(0)
            ->beginIF($status != 'all')->andWhere('t1.status')->in($status)->fi()
            ->beginIF(!empty($skipProjectIDList))->andWhere('t1.project')->notin($skipProjectIDList)->fi()
            ->beginIF($limit)->limit($limit)->fi()
            ->query();

        $reviews = array();
        while($review = $stmt->fetch())
        {
            $reviews[$review->id] = $review->project . ' / ' . $review->title;
        }
        return $reviews;
    }

    /**
     * Get book id.
     *
     * @param  object $review
     * @access public
     * @return void
     */
    public function getBookID($review)
    {
        return $this->dao->select('id')->from(TABLE_DOC)
            ->where('product')->eq($review->product)
            ->andWhere('templateType')->eq($review->category)
            ->andWhere('lib')->ne('')->fetch('id');
    }

    /**
     * Get object scale.
     *
     * @param  object $review
     * @access public
     * @return void
     */
    public function getObjectScale($review)
    {
        $productID   = $review->product;
        $objectScale = $this->dao->select('sum(estimate) as objectScale')->from(TABLE_STORY)
            ->where('product')->eq($productID)
            ->andWhere('type')->in('story,requirement')
            ->andWhere('deleted')->eq(0)
            ->fetch('objectScale');

        return $objectScale;
    }

    /**
     * Create a review.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($projectID = 0)
    {
        $this->loadModel('cm');
        $project = $this->loadModel('project')->fetchByID($projectID);
        if($project->type != 'project') $project = $this->project->fetchByID($project->project);

        $data = fixer::input('post')
            ->setDefault('product', 0)
            ->setDefault('doc', 0)
            ->setDefault('deliverable', 0)
            ->setDefault('deadline', NULL)
            ->setDefault('begin', NULL)
            ->setDefault('version', '')
            ->join('deliverables', ',')
            ->stripTags('desc')
            ->remove('comment,uid,doclib,id')
            ->get();

        /* 不同类型的评审必填项、审批流不一样。 */
        $requiredFields = explode(',', $this->config->review->create->requiredFields);
        $flowID         = 0;
        $hasApproval    = true;
        if($data->type == 'deliverable')
        {
            $requiredFields[] = 'deliverable';
            $requiredFields[] = 'object';

            $flowID         = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'deliverable', (int)$data->object, 'project');
            $deliverable    = $this->fetchByID((int)$data->deliverable, 'projectdeliverable');
            $hasApproval    = !empty($deliverable->hasApproval);
            $existingReview = $this->dao->select('id')->from(TABLE_REVIEW)->where('deliverable')->eq($data->deliverable)->andWhere('type')->eq('deliverable')->andWhere('version')->eq($data->version)->andWhere('deleted')->eq(0)->fetch('id');
            if($existingReview) dao::$errors['version'] = sprintf($this->lang->error->repeat, $this->lang->review->version, $data->version); // 版本号去重
            if(!$hasApproval) $requiredFields[] = 'version';
        }
        elseif($data->type == 'baseline')
        {
            $requiredFields[] = 'version';
            $requiredFields[] = 'title';
            $requiredFields[] = 'deliverables';
            $this->lang->review->title        = $this->lang->review->cmTitle;
            $this->lang->review->deliverables = $this->lang->review->cm;
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'baseline', 0, 'project');

            $checkRepeat = $this->dao->select('id')->from(TABLE_OBJECT)->where('type')->eq('taged')->andWhere('project')->eq($projectID)->andWhere('title')->eq($data->title)->andWhere('version')->eq($data->version)->fetch('id');
            if($checkRepeat) dao::$errors['version'] = sprintf($this->lang->cm->repeat, $data->title, $data->version);
        }
        elseif($data->type == 'decision')
        {
            $requiredFields[] = 'object';
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'decision', (int)$data->object, 'project');
        }
        elseif($data->type == 'projectchange')
        {
            $this->loadModel('projectchange');

            $requiredFields[] = 'title';
            $requiredFields[] = 'urgency';
            $requiredFields[] = 'changeType';
            $requiredFields[] = 'owner';
            $requiredFields[] = 'reason';
            $requiredFields[] = 'desc';
            $this->lang->review->title      = $this->lang->projectchange->name;
            $this->lang->review->urgency    = $this->lang->projectchange->urgency;
            $this->lang->review->changeType = $this->lang->projectchange->type;
            $this->lang->review->owner      = $this->lang->projectchange->owner;
            $this->lang->review->reason     = $this->lang->projectchange->reason;
            $this->lang->review->desc       = $this->lang->projectchange->desc;

            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'change', 0, 'project');
        }

        /* 必填项校验。 */
        foreach($requiredFields as $requiredField)
        {
            if(empty(trim($data->$requiredField)))
            {
                $fieldName = $requiredField;
                if(isset($this->lang->review->$requiredField)) $fieldName = $this->lang->review->$requiredField;
                dao::$errors[$requiredField] = sprintf($this->lang->error->notempty, $fieldName);
            }
        }

        if(dao::isError()) return false;

        if($data->type == 'baseline')
        {
            $baseline = new stdclass();
            $baseline->title       = $data->title;
            $baseline->version     = $data->version;
            $baseline->category    = $data->deliverables;
            $baseline->end         = $data->deadline;
            $baseline->comment     = $this->post->comment;
            $baseline->type        = 'taged';
            $baseline->status      = 'wait';
            $baseline->project     = $projectID;
            $baseline->createdBy   = $this->app->user->account;
            $baseline->createdDate = helper::now();

            $baselineID = $this->cm->create($baseline);
            if(dao::isError()) return false;

            return $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($baselineID)->andWhere('type')->eq('baseline')->fetch('id');
        }
        elseif($data->type == 'projectchange')
        {
            $projectchange = new stdclass();
            $projectchange->project     = $projectID;
            $projectchange->name        = $data->title;
            $projectchange->urgency     = $data->urgency;
            $projectchange->type        = $data->changeType;
            $projectchange->deliverable = join(',', $data->deliverable);
            $projectchange->owner       = $data->owner;
            $projectchange->deadline    = $data->deadline;
            $projectchange->reason      = $data->reason;
            $projectchange->desc        = $data->desc;
            $projectchange->createdBy   = $this->app->user->account;
            $projectchange->createdDate = helper::now();
            $projectchange->comment     = $this->post->comment;

            $projectchangeID = $this->projectchange->create($projectchange);
            if(dao::isError()) return false;

            return $this->dao->select('id')->from(TABLE_REVIEW)->where('object')->eq($projectchangeID)->andWhere('type')->eq('projectchange')->fetch('id');
        }

        $objectData = [];
        if($data->type == 'deliverable')
        {
            $objectData = $this->getTemplateBlockData($data->object, $projectID);
        }

        if($data->type == 'decision')
        {
            $deliverableReview = $this->dao->select('id,review')->from(TABLE_PROJECTDELIVERABLE)->where('id')->in($data->deliverables)->fetchPairs();
            $categoryVersion = json_encode($deliverableReview);

            $objectID = $this->dao->select('id')->from(TABLE_OBJECT)->where('project')->eq($projectID)->andWhere('category')->eq($data->object)->fetch('id');

            $this->dao->update(TABLE_OBJECT)->set('categoryVersion')->eq($categoryVersion)->where('id')->eq($objectID)->exec();
        }
        else
        {
            $object = new stdclass();
            $object->project     = $projectID;
            $object->product     = $data->product;
            $object->title       = '';
            $object->version     = $data->version;
            $object->type        = 'reviewed';
            $object->data        = isset($objectData['data']) ? $objectData['data'] : '';
            $object->items       = isset($objectData['items']) ? $objectData['items'] : '';
            $object->createdBy   = $this->app->user->account;
            $object->createdDate = helper::now();

            if(isset($data->object)) $object->category = $data->object;

            $this->dao->insert(TABLE_OBJECT)->data($object)->exec();
            if(dao::isError()) return false;

            $objectID = $this->dao->lastInsertID();
        }

        $review = new stdclass();
        $review->version      = $data->version;
        $review->project      = $projectID;
        $review->object       = $objectID;
        $review->deliverable  = $data->deliverable;
        $review->type         = $data->type;
        $review->status       = 'draft';
        $review->createdBy    = $this->app->user->account;
        $review->createdDate  = helper::now();
        $review->deadline     = !empty($data->deadline) ? $data->deadline : null;

        /* 填充交付物名称到评审。 */
        if($data->type == 'deliverable')
        {
            $review->title      = $this->dao->select('name')->from(TABLE_PROJECTDELIVERABLE)->where('id')->eq($data->deliverable)->fetch('name');
            $latestDoc          = $this->dao->select('t1.title,t1.version')->from(TABLE_DOC)->alias('t1')->leftJoin(TABLE_PROJECTDELIVERABLE)->alias('t2')->on('t1.id=t2.doc')->where('t2.id')->eq($data->deliverable)->fetch();
            $review->docVersion = $latestDoc ? (int)$latestDoc->version : 0;

        }
        elseif($data->type == 'decision')
        {
            $review->title = $this->dao->select('title')->from(TABLE_OBJECT)->where('category')->eq($data->object)->andWhere('project')->eq($projectID)->fetch('title');
        }

        $this->dao->insert(TABLE_REVIEW)->data($review)->autoCheck()->batchCheck($this->config->review->create->requiredFields, 'notempty')->exec();

        $reviewID = $this->dao->lastInsertID();
        $this->loadModel('file')->saveUpload('review', $reviewID);

        if($data->type == 'deliverable')
        {
            $projectdeliverable = new stdclass();
            $projectdeliverable->review  = $reviewID;
            $projectdeliverable->status  = 'draft';
            $projectdeliverable->version = $data->version;
            if(isset($latestDoc->version)) $projectdeliverable->docVersion = (int)$latestDoc->version;
            if(isset($latestDoc->title))   $projectdeliverable->name       = $latestDoc->title;
            $this->dao->update(TABLE_PROJECTDELIVERABLE)->data($projectdeliverable)->where('id')->eq($data->deliverable)->exec();
        }

        if($reviewID) $this->loadModel('action')->create('review', $reviewID, 'approvalsubmit', $this->post->comment);
        if(!$hasApproval)
        {
            $this->dao->update(TABLE_REVIEW)->set('result')->eq('pass')->set('status')->eq('pass')->where('id')->eq($reviewID)->exec();
            if($data->deliverable) $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('status')->eq('pass')->where('id')->eq($data->deliverable)->exec();
            $this->loadModel('action')->create('projectdeliverable', $data->deliverable, 'updatedversion', $this->post->comment);
        }

        if(dao::isError()) return false;
        return $reviewID;
    }

    /**
     * Edit a review.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function update($reviewID)
    {
        $oldReview = $this->getByID($reviewID);
        $data = fixer::input('post')
            ->setDefault('template', 0)
            ->setDefault('deleteFiles', array())
            ->join('deliverables', ',')
            ->remove('comment,uid,filed')
            ->get();

        $data->deadline = !empty($data->deadline) ? $data->deadline : null;

        if($oldReview->type == 'projectchange')
        {
            $projectchange = new stdclass();
            $projectchange->urgency  = $data->urgency;
            $projectchange->type     = $data->changeType;
            $projectchange->owner    = $data->owner;
            $projectchange->deadline = $data->deadline;
            $projectchange->reason   = $data->reason;
            $projectchange->desc     = $data->desc;

            $this->dao->update(TABLE_PROJECTCHANGE)->data($projectchange)->where('id')->eq($oldReview->object)->exec();
        }
        elseif($oldReview->type == 'decision')
        {
            $deliverableReview = $this->dao->select('id,review')->from(TABLE_PROJECTDELIVERABLE)->where('id')->in($data->deliverables)->fetchPairs();
            $categoryVersion = json_encode($deliverableReview);

            $objectID = $this->dao->select('id')->from(TABLE_OBJECT)->where('project')->eq($oldReview->project)->andWhere('category')->eq($data->object)->fetch('id');

            $this->dao->update(TABLE_OBJECT)->set('status')->eq('reviewing')->set('categoryVersion')->eq($categoryVersion) ->where('id')->eq($objectID)->exec();
        }
        else
        {
            $object = new stdclass();
            $object->product = $data->product;
            $object->end     = $data->deadline;

            $this->dao->update(TABLE_OBJECT)->data($object)->where('id')->eq($oldReview->objectID)->exec();
        }

        $review = new stdclass();
        $review->deadline       = $data->deadline;
        $review->lastEditedBy   = $this->app->user->account;
        $review->lastEditedDate = helper::now();

        $this->dao->update(TABLE_REVIEW)->data($review, 'deleteFiles,deliverables')
            ->autoCheck()
            ->batchCheck($this->config->review->create->requiredFields, 'notempty')
            ->where('id')->eq($reviewID)
            ->exec();

        $review->product = $data->product;
        $data = $this->loadModel('file')->processImgURL($review, $this->config->review->editor->edit['id'], $this->post->uid);
        $this->file->processFileDiffsForObject('review', $oldReview, $data);
        if(!dao::isError()) return common::createChanges($oldReview, $data);

        return false;
    }

    /**
     * Submit a review.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function submit($reviewID)
    {
        $this->loadModel('cm');
        $oldReview = $this->getByID($reviewID);
        $review    = fixer::input('post')
            ->add('status', 'reviewing')
            ->setIF($oldReview->status == 'fail', 'status', 'reviewing')
            ->remove('comment,uid,reviewer,ccer,id,object,deliverables')
            ->get();

        if($oldReview->type == 'deliverable' && empty($review->version))
        {
            dao::$errors['version'] = sprintf($this->lang->error->notempty, $this->lang->review->version);
            return false;
        }

        if($oldReview->type == 'deliverable' && !empty($review->version))
        {
            $existingReview = $this->dao->select('id')->from(TABLE_REVIEW)->where('deliverable')->eq($oldReview->deliverable)->andWhere('type')->eq('deliverable')->andWhere('version')->eq($review->version)->andWhere('status')->eq('pass')->andWhere('deleted')->eq(0)->fetch('id');
            if($existingReview) dao::$errors['version'] = sprintf($this->lang->error->repeat, $this->lang->review->version, $review->version); // 版本号去重
        }

        if(isset($review->deadline) && empty($review->deadline)) $review->deadline = null;

        $flowID = 0;
        if($oldReview->type == 'deliverable')
        {
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($oldReview->project, 'deliverable', (int)$oldReview->category, 'project');
        }
        elseif($oldReview->type == 'baseline')
        {
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($oldReview->project, 'baseline', 0, 'project');
        }
        elseif($oldReview->type == 'decision')
        {
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($oldReview->project, 'decision', (int)$oldReview->object, 'project');
        }
        elseif($oldReview->type == 'projectchange')
        {
            $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($oldReview->project, 'change', 0, 'project');
        }

        if($flowID)
        {
            $nodes = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $oldReview->project);

            /* 检查审批人不能为空。 */
            foreach($nodes as $node)
            {
                $nodeID = $node['id'];
                if(!isset($node['required']) || $node['required'] == 'no') continue;
                if(!isset($_POST['reviewer'][$nodeID])) continue;

                if(empty(array_filter($_POST['reviewer'][$nodeID]))) dao::$errors["reviewer[$nodeID][]"] = sprintf($this->lang->error->notempty, $this->lang->approval->reviewer);
            }
        }

        if(dao::isError()) return false;

        if($oldReview->type == 'baseline')
        {
            $baseline = new stdclass();
            $baseline->id       = $oldReview->object;
            $baseline->project  = $oldReview->project;
            $baseline->category = $oldReview->category;
            $baseline->ids      = $this->post->id       ? $this->post->id       : array();
            $baseline->reviewer = $this->post->reviewer ? $this->post->reviewer : array();
            $baseline->ccer     = $this->post->ccer     ? $this->post->ccer     : array();
            return $this->cm->submit($baseline);
        }

        if($oldReview->type == 'projectchange')
        {
            $projectchange = new stdclass();
            $projectchange->id          = $oldReview->object;
            $projectchange->project     = $oldReview->project;
            $projectchange->deliverable = $oldReview->category;
            $projectchange->ids         = $this->post->id       ? $this->post->id       : array();
            $projectchange->reviewer    = $this->post->reviewer ? $this->post->reviewer : array();
            $projectchange->ccer        = $this->post->ccer     ? $this->post->ccer     : array();
            return $this->loadModel('projectchange')->submit($projectchange);
        }

        $hasApproval = true;
        if($oldReview->type == 'deliverable')
        {
            $review->title      = $this->dao->select('name')->from(TABLE_PROJECTDELIVERABLE)->where('id')->eq($oldReview->deliverable)->fetch('name');
            $latestDoc          = $this->dao->select('t1.title, t1.version')->from(TABLE_DOC)->alias('t1')->leftJoin(TABLE_PROJECTDELIVERABLE)->alias('t2')->on('t1.id=t2.doc')->where('t2.id')->eq($oldReview->deliverable)->fetch();
            $review->docVersion = $latestDoc ? (int)$latestDoc->version : 0;
            $deliverable        = $this->fetchByID((int)$oldReview->deliverable, 'projectdeliverable');
            $hasApproval        = !empty($deliverable->hasApproval);
        }
        elseif($oldReview->type == 'decision')
        {
            $review->title = $this->dao->select('title')->from(TABLE_OBJECT)->where('category')->eq($oldReview->category)->andWhere('project')->eq($oldReview->project)->fetch('title');
        }

        $this->dao->update(TABLE_REVIEW)->data($review)->where('id')->eq($reviewID)->exec();

        if($oldReview->type == 'deliverable')
        {
            /* 更新系统数据。 */
            $objectData      = $this->getTemplateBlockData((int)$oldReview->category, $oldReview->project);
            $data            = isset($objectData['data']) ? $objectData['data'] : '';
            $items           = isset($objectData['items']) ? $objectData['items'] : '';
            $review->version = isset($review->version) ? $review->version : $oldReview->version;
            $this->dao->update(TABLE_OBJECT)->set('data')->eq($data)->set('items')->eq($items)->set('version')->eq($review->version)->where('id')->eq($oldReview->object)->exec();
            if($latestDoc) $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('name')->eq($latestDoc->title)->where('id')->eq($oldReview->deliverable)->exec();
        }

        if(!dao::isError())
        {
            $changes = common::createChanges($oldReview, $review);
            $review  = $this->getByID($reviewID);

            $actionID = $this->loadModel('action')->create('review', $reviewID, 'approvalsubmit');
            if($changes) $this->action->logHistory($actionID, $changes);
            if($hasApproval)
            {
                $reviewers = $this->post->reviewer ? $this->post->reviewer : array();
                $ccers     = $this->post->ccer     ? $this->post->ccer     : array();
                $idList    = $this->post->id       ? $this->post->id       : array();

                $project   = $this->loadModel('project')->fetchByID((int)$oldReview->project);
                $result    = $this->loadModel('approval')->createApprovalObject((int)$project->id, $reviewID, 'review', $reviewers, $ccers, $idList, $oldReview->type, 'project');
            }
            else
            {
                $result = array('result' => 'pass'); // 无需评审直接通过
            }

            if(!empty($result['result']))
            {
                $this->dao->update(TABLE_REVIEW)->set('result')->eq($result['result'])->set('status')->eq($result['result'])->set('version')->eq($review->version)->where('id')->eq($reviewID)->exec();

                if($oldReview->type == 'deliverable') $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('status')->eq($result['result'])->where('id')->eq($oldReview->deliverable)->exec();
                if($oldReview->type == 'decision')    $this->dao->update(TABLE_OBJECT)->set('approval')->eq($result['approvalID'])->set('status')->eq($result['result'])->set('reviewResult')->eq($result['result'])->where('id')->eq($oldReview->object)->exec();
            }
            elseif($oldReview->type == 'deliverable')
            {
                $this->dao->update(TABLE_PROJECTDELIVERABLE)->set('status')->eq('reviewing')->set('version')->eq($review->version)->where('id')->eq($oldReview->deliverable)->exec();
            }
            elseif($oldReview->type == 'decision')
            {
                $this->dao->update(TABLE_OBJECT)->set('approval')->eq($result['approvalID'])->set('status')->eq('reviewing')->where('id')->eq($oldReview->object)->exec();
            }

            return true;
        }
        return false;
    }

    /**
     * Save review result.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function saveResult($reviewID)
    {
        $this->loadModel('approval');

        $review  = $this->getById($reviewID);
        $account = $this->app->user->account;
        $data    = fixer::input('post')
            ->setDefault('reviewer', $this->app->user->account)
            ->setDefault('setReviewer', '')
            ->setIF(is_numeric($this->post->consumed), 'consumed', (float)$this->post->consumed)
            ->stripTags($this->config->review->editor->assess['id'], $this->config->allowedTags)
            ->get();

        if($data->consumed < 0) $data->consumed = 0;

        /* 检查评审意见是否必填。 */
        $required = $this->config->review->assess->requiredFields;
        $approval = $this->loadModel('approval')->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);

        if($approval)
        {
            $doingNode  = $this->dao->select('node,COUNT(1) as count')->from(TABLE_APPROVALNODE)->where('approval')->eq($approval->id)->andWhere('status')->eq('doing')->andWhere('type')->eq('review')->groupBy('node')->fetch();
            $nodeGroups = $this->approval->getNodeOptions(json_decode($approval->nodes));
            $nodeOption = zget($nodeGroups, $doingNode->node);
            if(isset($nodeOption->commentType) && $nodeOption->commentType == 'required') $required .= ',opinion';
        }

        if(strpos(",$required,", ',setReviewer,') !== false && isset($_POST['setReviewer']) && empty($data->setReviewer)) dao::$errors['setReviewer'] = sprintf($this->lang->error->notempty, $this->lang->review->setReviewer);
        if(strpos(",$required,", ',opinion,')     !== false && isset($_POST['opinion'])     && empty($data->opinion))
        {
            dao::$errors['opinion'] = sprintf($this->lang->error->notempty, $this->lang->review->finalOpinion);
        }
        else if(!empty($data->result) && $data->result == 'fail' && isset($_POST['opinion']) && empty($data->opinion))
        {
            dao::$errors['opinion'] = sprintf($this->lang->error->notempty, $this->lang->review->finalOpinion);
        }
        if(dao::isError()) return false;

        if($review->type == 'baseline')
        {
            $baseline  = new stdclass();
            $baseline->id            = $review->object;
            $baseline->approval      = $approval->id;
            $baseline->setReviewer   = $data->setReviewer;
            $baseline->reviewResult  = $data->result == 'fail' ? 'reject' : $data->result;
            $baseline->reviewOpinion = $data->opinion;
            $this->loadModel('cm')->review($baseline);
            $this->saveReviewIssue($reviewID, $review->project, $data);
            return true;
        }

        $result = new stdclass();
        $result->consumed    = $data->consumed;
        $result->setReviewer = $data->setReviewer;
        $result->createdDate = $data->createdDate ? $data->createdDate : helper::today();
        $result->result      = $data->result;
        $result->opinion     = $data->opinion;
        $result->id          = $review->type == 'projectchange' ? $review->object : $review->id;

        if($review->type == 'projectchange') $result->status = 'reviewing';

        $result = $this->loadModel('file')->processImgURL($result, $this->config->review->editor->assess['id'], $this->post->uid);

        /* Log first for approval send message. */
        $actionID = $this->loadModel('action')->create('review', $reviewID, 'approvalreview', '', $this->lang->review->reviewResultList[$data->result]);
        if($review->type == 'projectchange') $projectchangeActionID = $this->loadModel('action')->create('projectchange', $review->object, 'approvalreview', '', $this->lang->review->reviewResultList[$data->result]);

        $reviewers = explode(',', $review->reviewedBy);
        if(array_search($account, $reviewers) === false) $reviewers[] = $account;
        $reviewers = implode(',', $reviewers);

        $this->dao->update(TABLE_REVIEW)
            ->set('lastReviewedBy')->eq($this->app->user->account)
            ->set('lastReviewedDate')->eq(helper::now())
            ->set('reviewedBy')->eq($reviewers)
            ->where('id')->eq($reviewID)
            ->exec();

        if(in_array($data->result, array('pass', 'conditional')))
        {
            $res = $this->approval->pass($review->type == 'projectchange' ? 'projectchange' : 'review', $result, $result->consumed, '', $data->result);
            $frozenStatus = 'yes';
            if($res)
            {
                /* 如果是百分比通过，并且需要所有人评审，则最后一个人即使通过，整体结果也可能是拒绝的。 */
                $reviewResult = $approval->result == 'fail' ? 'fail' : 'pass';
                $this->dao->update(TABLE_REVIEW)
                     ->set('result')->eq($reviewResult)
                     ->set('status')->eq($reviewResult)
                     ->where('id')->eq($reviewID)->exec();

                if($review->type == 'projectchange')
                {
                    $result->status = $reviewResult;

                    if($approval->result != 'fail') $frozenStatus = '';
                }
                elseif($review->type == 'deliverable')
                {
                    $bindApproval = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
                        ->where('objectType')->eq('deliverable')
                        ->andWhere('objectID')->eq((int)$review->category)
                        ->fetch('objectID');

                    $this->dao->update(TABLE_PROJECTDELIVERABLE)
                         ->set('status')->eq($reviewResult)
                         ->beginIF($reviewResult == 'pass')->set('version')->eq($review->version)->fi()
                         ->beginIF(!$bindApproval)->set('hasApproval')->eq('0')->fi()
                         ->where('id')->eq($review->deliverable)->exec();
                }
            }
        }
        elseif($data->result == 'fail')
        {
            $res = $this->approval->reject($review->type == 'projectchange' ? 'projectchange' : 'review', $result, $result->consumed);
            if($res['finished'])
            {
                $this->dao->update(TABLE_REVIEW)
                     ->set('result')->eq($res['result'])
                     ->set('status')->eq($res['result'])
                     ->where('id')->eq($reviewID)->exec();

                if($review->type == 'projectchange')
                {
                    $result->status = $res['result'] == 'fail' ? 'reject' : '';
                    if($approval->result == 'pass') $frozenStatus = '';
                }
                elseif($review->type == 'deliverable')
                {
                    $bindApproval = $this->dao->select('objectID')->from(TABLE_APPROVALFLOWOBJECT)
                        ->where('objectType')->eq('deliverable')
                        ->andWhere('objectID')->eq((int)$review->category)
                        ->fetch('objectID');

                    $this->dao->update(TABLE_PROJECTDELIVERABLE)
                         ->set('status')->eq($res['result'])
                         ->beginIF($res['result'] == 'pass')->set('version')->eq($review->version)->fi()
                         ->beginIF(!$bindApproval)->set('hasApproval')->eq('0')->fi()
                         ->where('id')->eq($review->deliverable)->exec();
                }
            }
        }

        if($review->type == 'projectchange')
        {
            $result->reviewResult  = $data->result == 'fail' ? 'reject' : $data->result;
            $result->reviewOpinion = $data->opinion;

            $reviewers = $this->approval->getCurrentReviewers($approval->id);
            $result->reviewers = implode(',', $reviewers);
            $this->dao->update(TABLE_PROJECTCHANGE)->data($result, 'setReviewer,consumed,createdDate,result,opinion')->where('id')->eq($result->id)->exec();

            if(isset($frozenStatus) && !empty($review->category))
            {
                $deliverableVersion = json_decode($review->categoryVersion, true);
                $this->loadModel('deliverable')->setFrozen($deliverableVersion, $frozenStatus, 'all');
            }
        }

        /* Save file. */
        $approvalID = $approval ? $approval->id : 0;
        $approvalNodeID = $this->dao->select('*')->from(TABLE_APPROVALNODE)
            ->where('approval')->eq($approvalID)
            ->andWhere('type')->eq('review')
            ->andWhere('result')->eq($data->result)
            ->andWhere('reviewedBy')->eq($this->app->user->account)
            ->orderBy('id_desc')
            ->fetch('id');
        if($approvalNodeID) $this->loadModel('file')->saveUpload('approvalnode', $approvalNodeID);

        $this->loadModel('effort')->create($review->type == 'projectchange' ? 'projectchange' : 'review', $reviewID, $result->consumed, $review->title, $approvalID, $result->createdDate);

        if(dao::isError())
        {
            $this->dao->delete()->from(TABLE_ACTION)->where('id')->eq($actionID)->exec();
            if($review->type == 'projectchange') $this->dao->delete()->from(TABLE_ACTION)->where('id')->eq($projectchangeActionID)->exec();
            return false;
        }

        $this->saveReviewIssue($reviewID, $review->project, $data);
    }

    /**
     * Save review issues.
     *
     * @param  int    $reviewID
     * @param  int    $projectID
     * @param  object $data
     * @access public
     * @return void
     */
    public function saveReviewIssue($reviewID, $projectID, $data)
    {
        /* Save review issues. */
        $issueResult = isset($data->issueResult) ? $data->issueResult : array();
        if(empty($issueResult)) return true;

        $checkListPairs = $this->loadModel('reviewcl')->getByList(array_keys($issueResult));

        $approval = $this->loadModel('approval')->getApprovalIDByObjectID($reviewID);
        $currentApprovalID = end($approval);

        $this->loadModel('action');
        $review = $this->fetchByID($reviewID);
        foreach($issueResult as $id => $result)
        {
            if($result != 0) continue;

            foreach($data->issueOpinion[$id] as $opinion)
            {
                if(empty(trim($opinion))) continue;

                $issue = new stdclass();
                $issue->title        = zget($checkListPairs, $id, $opinion);
                $issue->project      = $projectID;
                $issue->type         = 'review';
                $issue->review       = $reviewID;
                $issue->listID       = $id;
                $issue->status       = 'active';
                $issue->opinion      = $opinion;
                $issue->assignedTo   = $review->createdBy;
                $issue->assignedDate = helper::now();
                $issue->createdBy    = $this->app->user->account;
                $issue->createdDate  = helper::now();
                $issue->approval     = $currentApprovalID ? $currentApprovalID : 0;
                if(!empty($data->opinionDate[$id])) $issue->opinionDate = $data->opinionDate[$id];

                $this->dao->insert(TABLE_REVIEWISSUE)->data($issue)->autoCheck()->exec();
                $issueID = $this->dao->lastInsertID();
                $this->action->create('reviewissue', $issueID, 'opened', $issue->opinion);
            }
        }
    }

    /**
     * 回退评审。
     * Revert a review.
     *
     * @param  int    $reviewID
     * @access public
     * @return void
     */
    public function revert($reviewID)
    {
        $review = $this->getById($reviewID);
        $data = fixer::input('post')
            ->stripTags('revertOpinion', $this->config->allowedTags)
            ->get();

        $approval = $this->loadModel('approval')->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);

        $this->loadModel('action')->create('review', $reviewID, 'Reverted', $data->revertOpinion, $data->currentNodeID);
        $this->approval->revert($approval->id, $data->currentNodeID, $data->toNodeID, $data->revertType);

        if($data->toNodeID == 'start') $this->dao->update(TABLE_REVIEW)->set('status')->eq('reverting')->where('id')->eq($reviewID)->exec();

    }

    /**
     * Judge button if can clickable.
     *
     * @param  object $review
     * @param  string $action
     * @access public
     * @return void
     */
    public static function isClickable($review, $action)
    {
        global $app, $config;
        $action = strtolower($action);
        $status = isset($review->rawStatus) ? $review->rawStatus : zget($review, 'status' , '');

        if($action == 'create' || $action == 'submitdeliverable')
        {
            if($status == 'neednotreview') return false;
            if(in_array($app->methodName, array('deliverable', 'viewdeliverable')) && !common::hasPriv('review', 'submitDeliverable')) return false;
            if($app->moduleName == 'review')
            {
                if($review->type == 'deliverable' && !common::hasPriv('review', 'submitDeliverable')) return false;
                if($review->type == 'baseline' && !common::hasPriv('review', 'submitBaseline')) return false;
                if($review->type == 'decision' && !common::hasPriv('review', 'submitIpd')) return false;
                if($review->type == 'projectchange' && !common::hasPriv('review', 'submitProjectchange')) return false;
            }

            if(isset($review->review) && empty($review->review) && $status != 'pass') return true; // 从未发起过，可以发起。
            if($status == 'pass' && isset($review->versionStatus) && $review->versionStatus == 'updated') return true; // 交付物侧评审通过、版本更新，可以发起。
            return false;
        }

        if($action == 'submit' || $action == 'submitreview') return in_array($status, array('draft', 'fail', 'reverting')) && ((isset($review->review) && !empty($review->review)) || !isset($review->review));
        if($action == 'edit') return (in_array($status, array('draft', 'fail', 'reverting')));
        if($action == 'assess' || $action == 'reviewdeliverable')  return ($status == 'reviewing') && !empty($review->isPending);
        if($action == 'recall' || $action == 'recalldeliverable')  return $status == 'reviewing' && $app->control->loadModel('approval')->canCancel($review);
        if($action == 'report')  return $review->result;
        if($action == 'progress') return common::hasPriv('approval', 'progress') && !empty($review->approval);
        if($action == 'delete' && $config->edition == 'ipd' && in_array($review->category, $config->review->ipdPointOrder)) return $review->status != 'pass';
        if($action == 'deleteflow') return $review->objectType != 'decision' && !empty($review->extra) && $review->extra != 'baseline';
        return true;
    }

    /**
     * Build search form.
     *
     * @param  string $actionURL
     * @param  int    $queryID
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function buildSearchForm($actionURL = '', $queryID = 0, $projectID = 0)
    {
        $this->app->loadLang('baseline');

        $project  = $this->loadModel('project')->getById($projectID);
        $products = $this->loadModel('product')->getProductPairsByProject($projectID);

        $objectPairs = array();
        $categoryList = $this->project->getDeliverables((int)$project->workflowGroup, 'project', $projectID);
        foreach($categoryList as $id =>$category)
        {
            $objectPairs[$id] = $category['name'];
        }

        if($project->model == 'ipd')
        {
            $reviewedPoints = $this->getPointPairsByProjectID($projectID);

            $objectPairs = arrayUnion($objectPairs, $reviewedPoints);
        }

        $typeList = $this->lang->review->typeList;
        unset($typeList['all']);
        if($project->model != 'ipd') unset($typeList['decision']);
        if(in_array($project->model, array('scrum', 'agileplus'))) unset($typeList['projectchange'], $typeList['baseline']);

        $this->config->review->search['params']['object']['values']  = array_values($objectPairs);
        $this->config->review->search['params']['product']['values'] = $products;
        $this->config->review->search['params']['type']['values']    = $typeList;

        $this->config->review->search['actionURL'] = $actionURL;
        $this->config->review->search['queryID']   = $queryID;

        unset($this->config->review->search['params']['status']['values']['done']);
        unset($this->config->review->search['params']['status']['values']['reverting']);

        $this->loadModel('search')->setSearchParams($this->config->review->search);
    }

    /**
     * Build book tree.
     *
     * @param  object $book
     * @param  object $review
     * @param  int    $docID
     * @access public
     * @return array
     */
    public function buildBookTree($book, $review, $docID = 0)
    {
        $nodeItems = array();
        $bookID    = $book->id;
        $serials   = $this->loadModel('doc')->computeSN($bookID, 'baseline');
        $nodeList  = $this->doc->getNodeList($bookID);
        foreach($nodeList as $nodeInfo)
        {
            $nodeContent = '';
            $serial      = $nodeInfo->type != 'book' ? $serials[$nodeInfo->id] : '';
            if($nodeInfo->type == 'chapter')
            {
                $nodeContent .= "<span class='item' title='{$nodeInfo->title}'>{$serial} {$nodeInfo->title}</span>";
                if($nodeInfo->chapterType == 'system') $nodeContent .= $this->doc->getCmStructure($nodeInfo->template, $serial, $review);
            }
            elseif($nodeInfo->type == 'article')
            {
                $nodeContent .= "<span class='item' title='{$nodeInfo->title}'>{$serial} " . html::a(helper::createLink('baseline', 'view', "docID=$nodeInfo->id"), $nodeInfo->title, '', "data-app='admin'") . "</span>";
            }

            $nodeItem = array('text' => array('html' => $nodeContent));
            if(!empty($nodeInfo->children)) $nodeItem['children'] = $this->doc->getFrontCatalogItems($nodeInfo->children, $serials, $docID);
            $nodeItems[] = $nodeItem;
        }

        return array(array('content' => array('html' => "<span title='{$book->title}'></i> {$book->title}</span>"), 'icon' => 'folder-outline', 'children' => $nodeItems));
    }

    /**
     * 获取模板区块内容。
     * Get block data of template.
     *
     * @param  int    $deliverableID
     * @param  int    $projectID
     * @access public
     * @return array
     */
    public function getTemplateBlockData($deliverableID, $projectID)
    {
        $this->loadModel('doc');
        $this->loadModel('testcase');

        $stageList   = array_filter(array_keys($this->lang->testcase->stageList));
        $deliverable = $this->dao->select('t1.id, t1.category, t2.extra, t1.name, t1.systemList')->from(TABLE_DELIVERABLE)->alias('t1')
            ->leftJoin(TABLE_MODULE)->alias('t2')->on('t1.module = t2.id')
            ->where('t1.id')->eq($deliverableID)
            ->fetch();

        if(empty($deliverable->systemList)) return array();

        $blockType = '';
        if($deliverable->category == 'PP')               $blockType = 'gantt';
        if($deliverable->category == 'SRS')              $blockType = 'projectStory';
        if(in_array($deliverable->category, $stageList)) $blockType = 'projectCase';
        if($deliverable->extra == 'design')              $blockType = 'design';

        if(!$blockType) return array();

        $docblock = new stdClass();
        $docblock->type     = $blockType;
        $docblock->doc      = 0;
        $docblock->settings = helper::createLink('doc', 'buildZentaoConfig', "type=$blockType&oldBlockID={blockID}");
        $docblock->extra    = 'fromReview';

        $blockContent = new stdClass();
        $blockContent->searchTab = $blockType == 'projectStory' ? 'allstory' : 'all';
        $blockContent->project   = array($projectID);
        $blockContent->caseStage = in_array($deliverable->category, $stageList) ? $deliverable->category : '';

        $items = array();
        if($blockType == 'gantt')
        {
            $blockContent->ganttOptions = $this->doc->getGanttData($projectID);
            $blockContent->showFields   = $this->config->programplan->ganttCustom->ganttFields;
            $blockContent->ganttFields  = $this->doc->getGanttFields();

            if(!empty($blockContent->ganttOptions['data']))
            {
                $order = 1;
                foreach($blockContent->ganttOptions['data'] as $data)
                {
                    if($data->type != 'plan') continue;
                    $items[$data->id] = array('name' => $data->name, 'begin' => $data->begin, 'end' => $data->deadline, 'order' => $order);
                    $order++;
                }
            }
        }
        else
        {
            $getColsMethod = "get{$blockType}TableCols";
            $getDataMethod = "get{$blockType}TableData";
            if(method_exists($this->doc, $getColsMethod)) $blockContent->cols = call_user_func_array(array($this->doc, $getColsMethod), array());

            /* 处理设计的类型键值对。 */
            if($blockType == 'design' && isset($blockContent->cols['type']))
            {
                $project  = $this->loadModel('project')->fetchByID($projectID);
                $typeList = $this->dao->select('t1.id, t1.name')->from(TABLE_DELIVERABLE)->alias('t1')
                    ->leftJoin(TABLE_MODULE)->alias('t2')->on('t1.module=t2.id')
                    ->where('t2.root')->eq($project->workflowGroup)
                    ->andWhere('t2.extra')->eq('design')
                    ->orderBy('t1.id_asc')
                    ->fetchPairs();
                $blockContent->cols['type']['statusMap'] = $typeList;
            }

            if(method_exists($this->doc, $getDataMethod))
            {
                foreach($this->config->doc->getTableDataParams[$blockType] as $paramKey)
                {
                    if($paramKey == 'searchTab') $params[$paramKey] = 'all';
                    if($paramKey == 'project')   $params[$paramKey] = array($projectID);
                    if($paramKey == 'product')   $params[$paramKey] = array(0);
                    if($paramKey == 'caseStage') $params[$paramKey] = $blockContent->caseStage;
                    if($paramKey == 'searchTab' && $blockType == 'projectStory')  $params[$paramKey] = 'allstory';
                }

                /* 设计的类型已经变成交付物了，用交付物ID。 */
                if($blockType == 'design') $params['type'] = $deliverableID;

                $blockContent->data = call_user_func_array(array($this->doc, $getDataMethod), $params);

                foreach($blockContent->data as $data)
                {
                    $items[$data->id] = $data->version;
                }
            }
        }

        $docblock->content = json_encode($blockContent);
        $this->dao->insert(TABLE_DOCBLOCK)->data($docblock)->exec();
        $blockID = $this->dao->lastInsertID();
        if(dao::isError()) return array();

        $data = array(
            '$migrate' => 'html',
            '$data' => "<div class='tml-zentaolist' data-title='{$deliverable->name}' data-export-url='' data-fetcher=''></div>",
            'exportParams' => array(
                'param1' => $blockID
            ),
            'fetcherParams' => array(
                'param1' => $blockType,
                'param2' => $blockID
            )
        );

        return array('data' => json_encode($data), 'items' => json_encode($items));
    }

    /**
     * 获取当前审批节点。
     * Process the review for view.
     *
     * @param  object $review
     * @access public
     * @return void
     */
    public function processApprovalForView($review)
    {
        $approval  = $this->loadModel('approval')->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);
        $doingNode = $this->dao->select('node,COUNT(1) as count')->from(TABLE_APPROVALNODE)->where('approval')->eq($approval->id)->andWhere('status')->eq('doing')->andWhere('type')->eq('review')->groupBy('node')->fetch();

        if(!$doingNode) return false;

        $nodeGroups     = $this->approval->getNodeOptions(json_decode($approval->nodes));
        $currentNode    = zget($nodeGroups, $doingNode->node);
        $canRevertNodes = $this->loadModel('approval')->getCanRevertNodes($approval->id, $currentNode);

        if($currentNode->multiple == 'or' || $doingNode->count <= 1) $this->config->review->assess->requiredFields .= 'setReviewer,';
        if(isset($currentNode->commentType) && $currentNode->commentType == 'required') $this->config->review->assess->requiredFields .= 'opinion,';
        $this->config->review->assess->requiredFields = trim($this->config->review->assess->requiredFields, ',');

        return array($currentNode, $canRevertNodes);
    }

    /**
     * 获取审批节点的审批人和抄送人。
     * Get node reviewer pairs.
     *
     * @param  int    $reviewID
     * @access public
     * @return array
     */
    public function getNodeReviewerPairs($reviewID)
    {
        $nodeReviewerPairs = array();

        $review   = $this->getById($reviewID);
        $approval = $this->loadModel('approval')->getByObject(($review->type == 'baseline' || $review->type == 'projectchange') ? $review->type : 'review', ($review->type == 'baseline' || $review->type == 'projectchange') ? $review->object : $review->id);

        if(!$approval) return array();

        $nodeReviewers = $this->approval->getNodeReviewers($approval->id);
        foreach($nodeReviewers as $nodeID => $nodeList)
        {
            if(empty($nodeList['reviewers']) && empty($nodeList['ccs'])) continue;

            foreach($nodeList['reviewers'] as $user)
            {
                $nodeReviewerPairs[$nodeID]['reviewers'][] = $user['account'];
            }
            $nodeReviewerPairs[$nodeID]['ccs'] = $nodeList['ccs'];
        }

        return $nodeReviewerPairs;
    }

    /**
     * 将文档的参数解析成链接。
     * Parse document parameters to URL.
     *
     * @param  string $data
     * @access public
     * @return string
     */
    public function parseDocURL($data)
    {
        $data = json_decode($data, true);

        if(empty($data['exportParams']) && empty($data['fetcherParams'])) return json_encode($data);

        $exportParams  = $data['exportParams'];
        $fetcherParams = $data['fetcherParams'];

        $param = '';
        foreach($exportParams as $key => $value)
        {
            $param .= $key . '=' . $value . '&';
        }
        $param = trim($param, '&');
        $exportUrl = helper::createLink('doc', 'ajaxExportZentaoList', $param);

        $param = '';
        foreach($fetcherParams as $key => $value)
        {
            $param .= $key . '=' . $value . '&';
        }
        $param = trim($param, '&');
        $fetcherUrl = helper::createLink('doc', 'zentaoList', $param);

        $data['$data'] = str_replace("data-export-url=''", 'data-export-url=\'' . $exportUrl . '\'', $data['$data']);
        $data['$data'] = str_replace("data-fetcher=''", 'data-fetcher=\'' . $fetcherUrl . '\'', $data['$data']);

        unset($data['exportParams']);
        unset($data['fetcherParams']);

        return json_encode($data);
    }
}

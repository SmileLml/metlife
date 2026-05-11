<?php
/**
 * The control file of cm module of ZenTaoPMS.
 *
 * @copyright   Copyright 2009-2020 禅道软件（青岛）有限公司(ZenTao Software (Qingdao) Co., Ltd. www.cnezsoft.com)
 * @license     ZPL(http://zpl.pub/page/zplv12.html) or AGPL(https://www.gnu.org/licenses/agpl-3.0.en.html)
 * @author      Qiyu Xie <xieqiyu@easycorp.ltd>
 * @package     cm
 * @version     $Id: control.php 5107 2020-09-09 09:46:12Z xieqiyu@easycorp.ltd $
 * @link        http://www.zentao.net
 */
class cm extends control
{
    /**
     * 设置导航菜单和权限。
     * Common action.
     *
     * @param  int    $projectID
     * @param  object $baseline
     * @access public
     * @return void
     */
    public function commonAction($projectID, $baseline = null)
    {
        $this->app->loadLang('baseline');
        $this->loadModel('project')->setMenu($projectID);

        /* 按钮无法点击但通过链接强制访问或发起请求的都跳转到列表页面。 */
        if($baseline && !$this->cm->isClickable($baseline, $this->app->methodName))
        {
            if($_POST) return $this->send(array('result' => 'success', 'load' => inlink('browse', "projectID={$projectID}")));
            $this->locate(inlink('browse', "project={$projectID}"));
        }
    }

    /**
     * 基线列表。
     * Browse cm.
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
    public function browse($projectID = 0, $browseType = 'all', $orderBy = 'id_desc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        $this->commonAction($projectID);

        $this->app->loadLang('review');
        $this->app->loadClass('pager', $static = true);
        $pager = pager::init($recTotal, $recPerPage, $pageID);

        $this->view->title      = $this->lang->cm->browse;
        $this->view->projectID  = $projectID;
        $this->view->browseType = $browseType;
        $this->view->orderBy    = $orderBy;
        $this->view->pager      = $pager;
        $this->view->users      = $this->loadModel('user')->getPairs('noletter|nodeleted');
        $this->view->baselines  = $this->cm->getList($projectID, $browseType, $orderBy, $pager);
        $this->view->categories = $this->loadModel('project')->getDeliverablePairs($projectID);
        $this->display();
    }

    /**
     * 打基线。
     * Create a cm.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($projectID)
    {
        $this->commonAction($projectID);
        $flowID  = $this->loadModel('approvalflow')->getFlowIDByObject($projectID, 'baseline', 0, 'project');
        $project = $this->loadModel('project')->getByID($projectID);
        $nodes   = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $projectID);

        if($_POST)
        {
            $formData    = form::data($this->config->cm->form->create)->add('project', $projectID)->get();
            $checkRepeat = $this->dao->select('id')->from(TABLE_OBJECT)->where('type')->eq('taged')->andWhere('project')->eq($projectID)->andWhere('title')->eq($formData->title)->andWhere('version')->eq($formData->version)->fetch('id');
            if($checkRepeat) dao::$errors['version'] = sprintf($this->lang->cm->repeat, $formData->title, $formData->version);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $baselineID = $this->cm->create($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->executeHooks($baselineID);
            return $this->send(array('result' => 'success', 'load' => array('modal' => array('id' => 'submitModal', 'url' => inlink('submit', "baselineID=$baselineID")))));
        }

        $this->view->title      = $this->lang->cm->create;
        $this->view->users      = $this->loadModel('user')->getPairs('noletter|nodeleted|noclosed|all');
        $this->view->nodes      = $nodes;
        $this->view->categories = $this->loadModel('project')->getDeliverableGroupByCategory($projectID, 'pass');
        $this->view->projectID  = $projectID;
        $this->display();
    }

    /**
     * 编辑基线。
     * Edit a baseline.
     *
     * @param  int    $baselineID
     * @access public
     * @return void
     */
    public function edit($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $this->commonAction($baseline->project, $baseline);

        if($_POST)
        {
            $formData    = form::data($this->config->cm->form->edit)->add('id', $baselineID)->get();
            $checkRepeat = $this->dao->select('id')->from(TABLE_OBJECT)->where('type')->eq('taged')->andWhere('project')->eq($baseline->project)->andWhere('title')->eq($formData->title)->andWhere('version')->eq($formData->version)->andWhere('id')->ne($baselineID)->fetch('id');
            if($checkRepeat) dao::$errors['version'] = sprintf($this->lang->cm->repeat, $formData->title, $formData->version);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->cm->update($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $message = $this->executeHooks($baselineID);
            return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->title      = $this->lang->cm->edit;
        $this->view->baseline   = $baseline;
        $this->view->projectID  = $baseline->project;
        $this->view->categories = $this->loadModel('project')->getDeliverableGroupByCategory($baseline->project, 'pass');
        $this->display();
    }

    /**
     * 基线详情。
     * View a baseline.
     *
     * @param  int    $baselineID
     * @access public
     * @return void
     */
    public function view($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $this->commonAction($baseline->project);

        $this->view->title        = $this->lang->cm->view;
        $this->view->baseline     = $baseline;
        $this->view->projectID    = $baseline->project;
        $this->view->actions      = $this->loadModel('action')->getList('cm', $baselineID);
        $this->view->users        = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->deliverables = $this->cm->getBaselineDeliverable($baseline->category, $baseline->categoryVersion);
        $this->display();
    }

    /**
     * 基线对比。
     * Baseline diff.
     *
     * @param  int    $projectID
     * @param  string $baseline
     * @param  bool   $onlyChanges
     * @access public
     * @return void
     */
    public function diff($projectID, $baseline = '', $onlyChanges = false)
    {
        $this->commonAction($projectID);

        if(!empty($_POST))
        {
            $formData = form::data($this->config->cm->form->diff)->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->send(array('result' => 'success', 'load' => inlink('diff', "projectID=$projectID&baseline={$formData->baseline1},{$formData->baseline2}")));
        }

        if(!empty($baseline))
        {
            /* 基线对比结果页面。 */
            $this->view->baseline = $baseline;

            $baselineList  = $this->dao->select('id,title,category,version,categoryVersion')->from(TABLE_OBJECT)->where('id')->in($baseline)->fetchAll('id');
            $categories    = '';
            $baselines     = array();
            foreach(explode(',', $baseline) as $baselineID)
            {
                $baselineData = zget($baselineList, $baselineID);
                $categories  .= $baselineData->category . ',';
                $baselines[$baselineID] = $baselineData;
            }

            $reviews  = $this->dao->select('id,version')->from(TABLE_REVIEW)->where('deliverable')->in($categories)->fetchPairs();
            $baseline = new stdclass();
            $baseline->category = $categories;
            $deliverables = $this->cm->getBaselineDeliverable($baseline->category);
            foreach($deliverables as $key => $deliverable)
            {
                $index = 0;
                foreach($baselines as $baseline)
                {
                    $index ++;
                    $field = "baseline$index";

                    $deliverable->$field = '';
                    if(strpos(",{$baseline->category},", ",{$deliverable->id},") !== false)
                    {
                        $versions = json_decode($baseline->categoryVersion, true);
                        $deliverable->$field = zget($reviews, $versions[$deliverable->id]);
                    }
                }
                if($onlyChanges && $deliverable->baseline1 == $deliverable->baseline2) unset($deliverables[$key]);
            }

            $this->view->baselines    = $baselines;
            $this->view->deliverables = $deliverables;
        }
        else
        {
            /* 基线对比表单。 */
            $baselines = $this->dao->select("id,CONCAT(title, ' [', version, ']') as title")->from(TABLE_OBJECT)
                ->where('project')->eq($projectID)
                ->andWhere('type')->eq('taged')
                ->andWhere('deleted')->eq('0')
                ->andWhere('status')->eq('pass')
                ->fetchPairs();

            $this->view->baselines = $baselines;
        }

        $this->view->title       = $this->lang->cm->diff;
        $this->view->projectID   = $projectID;
        $this->view->onlyChanges = $onlyChanges;
        $this->display();
    }

    /**
     * 发起基线评审。
     * Submit baseline review.
     *
     * @param  int    $baselineID
     * @access public
     * @return void
     */
    public function submit($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $project  = $this->loadModel('project')->getByID($baseline->project);

        if(!empty($baseline->category))
        {
            $deliverables = $this->cm->getBaselineDeliverable($baseline->category);
            $docList      = $this->dao->select('id,version')->from(TABLE_DOC)->where('id')->in(array_filter(array_column($deliverables, 'doc')))->fetchAll('id');
            foreach(explode(',', $baseline->category) as $category)
            {
                $deliverable = $deliverables[$category];
                if($deliverable->status != 'pass')
                {
                    dao::$errors['message'][] = sprintf($this->lang->cm->checkStatus, $deliverable->name, $deliverable->title);
                    continue;
                }

                if($this->loadModel('workflowGroup')->hasFeature($project->workflowGroup, 'change'))
                {
                    $versionStatus = $this->loadModel('project')->getVersionStatus($deliverable->project, $deliverable, $docList[$deliverable->doc] ?? null);
                    if($versionStatus != 'latest')
                    {
                        $hasApproval = $deliverables[$category]->hasApproval;
                        dao::$errors['message'][] = sprintf($hasApproval ? $this->lang->cm->checkVersionTip : $this->lang->cm->noApprovalTip, $deliverable->name, $deliverable->title);
                    }
                }
            }
        }
        if(dao::isError()) return $this->send(array('result' => 'fail', 'load' => array('alert' => dao::getError(), 'locate' => true)));

        $this->commonAction($baseline->project, $baseline);

        $flowID = $this->loadModel('approvalflow')->getFlowIDByObject($project->id, 'baseline', 0, 'project');
        $nodes  = $this->loadModel('approval')->getNodesToConfirm($flowID, 0, $project->id, 0, 0, $baseline);

        if($_POST)
        {
            $formData = form::data($this->config->cm->form->submit)
                ->add('id', $baselineID)
                ->add('project', $baseline->project)
                ->add('category', $baseline->category)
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

            $this->cm->submit($formData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $message = $this->executeHooks($baselineID);
            return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => inlink('view', "baselinID={$baselineID}"), 'closeModal' => true));
        }

        $this->view->title             = $this->lang->cm->submit;
        $this->view->baseline          = $baseline;
        $this->view->users             = $this->loadModel('user')->getPairs('noletter|nodeleted|noclosed|all');
        $this->view->nodes             = $nodes;
        $this->view->projectID         = $project->id;
        $this->view->nodeReviewerPairs = !empty($baseline->reviewID) ? $this->loadModel('review')->getNodeReviewerPairs($baseline->reviewID) : array();
        $this->display();
    }

    /**
     * 撤回基线评审。
     * Recall baseline review.
     *
     * @param  int    $baselineID
     * @access public
     * @return void
     */
    public function recall($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $this->commonAction($baseline->project, $baseline);

        $this->cm->recall($baselineID);
        if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

        if(!empty($baseline->categoryVersion))
        {
            $workflowGroupID  = $this->dao->findByID($baseline->project)->from(TABLE_PROJECT)->fetch('workflowGroup');
            $hasProjectChange = $this->loadModel('workflowgroup')->hasFeature($workflowGroupID, 'change');
            if($hasProjectChange)
            {
                $categoryVersion = json_decode($baseline->categoryVersion, true);
                $this->loadModel('deliverable')->setFrozen($categoryVersion);
            }
        }

        $message = $this->executeHooks($baselineID);
        return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * 基线评审。
     * Review baseline.
     *
     * @param  int    $baselineID
     * @access public
     * @return void
     */
    public function review($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $this->commonAction($baseline->project, $baseline);

        $approval    = $this->loadModel('approval')->getByObject('baseline', $baselineID);
        $setReviewer = $this->approval->getNextPendingReviewer('baseline', $baselineID);
        $nodeGroups  = $this->approval->getNodeOptions(json_decode($approval->nodes));

        $doingNode = $this->dao->select('node,COUNT(1) as count')->from(TABLE_APPROVALNODE)
            ->where('approval')->eq($approval->id)
            ->andWhere('status')->eq('doing')
            ->andWhere('type')->eq('review')
            ->groupBy('node')
            ->fetch();

        $currentNode = $doingNode ? zget($nodeGroups, $doingNode->node) : array();

        if($_POST)
        {
            $formData = form::data($this->config->cm->form->review)->add('id', $baselineID)->add('approval', $approval->id)->get();
            $reviewerAccount = $this->approval->getReviewerByApprovalID($approval->id);
            if(strpos(',' . implode(',', $reviewerAccount) . ',', ',' . $this->app->user->account . ',') === false) dao::$errors['message'] = $this->lang->approval->cannotOperate;
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            /* 审批流相关字段必填项校验。 */
            $setReviewerRequired   = ($currentNode->multiple == 'or' && empty($currentNode->needAll)) || $doingNode->count <= 1;
            $reviewOpinionRequired = isset($currentNode->commentType) && $currentNode->commentType == 'required';
            if($setReviewer && $setReviewerRequired && empty($formData->setReviewer))  dao::$errors['setReviewer']   = sprintf($this->lang->error->notempty, $this->lang->cm->setReviewer);
            if($reviewOpinionRequired && empty($formData->reviewOpinion))              dao::$errors['reviewOpinion'] = sprintf($this->lang->error->notempty, $this->lang->cm->reviewOpinion);
            if($formData->reviewResult == 'reject' && empty($formData->reviewOpinion)) dao::$errors['reviewOpinion'] = sprintf($this->lang->error->notempty, $this->lang->cm->reviewOpinion);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->cm->review($formData);

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $message = $this->executeHooks($baselineID);
            return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => inlink('browse', "projectID={$baseline->project}")));
        }

        $this->view->title        = $this->lang->cm->review;
        $this->view->baseline     = $baseline;
        $this->view->projectID    = $baseline->project;
        $this->view->actions      = $this->loadModel('action')->getList('cm', $baselineID);
        $this->view->users        = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->deliverables = $this->cm->getBaselineDeliverable($baseline->category, $baseline->categoryVersion);
        $this->view->setReviewer  = $setReviewer;
        $this->view->currentNode  = $currentNode;
        $this->display();
    }

    /**
     * 删除基线。
     * Delete a baseline.
     *
     * @param  int    $baselineID
     * @param  string $confirm
     * @access public
     * @return void
     */
    public function delete($baselineID)
    {
        $baseline = $this->cm->getByID($baselineID);
        $this->commonAction($baseline->project, $baseline);

        $this->dao->update(TABLE_OBJECT)->set('deleted')->eq(1)->where('id')->eq($baselineID)->exec();
        $this->loadModel('action')->create('cm', $baselineID, 'deleted', '', ACTIONMODEL::CAN_UNDELETED);

        if(!empty($baseline->categoryVersion))
        {
            $workflowGroupID  = $this->dao->findByID($baseline->project)->from(TABLE_PROJECT)->fetch('workflowGroup');
            $hasProjectChange = $this->loadModel('workflowgroup')->hasFeature($workflowGroupID, 'change');
            if($hasProjectChange)
            {
                $categoryVersion = json_decode($baseline->categoryVersion, true);
                $this->loadModel('deliverable')->setFrozen($categoryVersion);
            }
        }

        $message = $this->executeHooks($baselineID);
        return $this->send(array('result' => 'success', 'message' => $message ?: $this->lang->saveSuccess, 'load' => true));
    }

    /**
     * Cm report.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function report($projectID)
    {
        $this->commonAction($projectID);

        $this->app->loadLang('reviewissue');
        $this->app->loadLang('review');
        $this->app->loadLang('project');

        $this->view->title      = $this->lang->cm->report;
        $this->view->report     = $this->cm->getReportInfo($projectID);
        $this->view->users      = $this->loadModel('user')->getPairs('noclosed|noletter');
        $this->view->projectID  = $projectID;
        $this->view->categories = $this->loadModel('project')->getDeliverablePairs($projectID);
        $this->display();
    }

    /**
     * Ajax get reviews by project id.
     *
     * @param  string $category
     * @param  int    $projectID
     * @param  int    $from
     * @access public
     * @return void
     */
    public function ajaxGetReviews($category = '', $projectID = '', $from = 0)
    {
        $reviews = $this->dao->select('t2.id, t1.title, t2.version')->from(TABLE_REVIEW)->alias('t1')
            ->leftJoin(TABLE_OBJECT)->alias('t2')->on('t1.object=t2.id')
            ->where('t2.category')->eq($category)
            ->andWhere('t1.status')->eq('done')
            ->andWhere('t1.deleted')->eq('0')
            ->beginIF($projectID)->andWhere('t1.project')->eq($projectID)->fi()
            ->fetchAll('id');
        $baselines = $this->dao->select('`from`, count(1) as count')->from(TABLE_OBJECT)
            ->where('deleted')->eq(0)
            ->andWhere('from')->in(array_keys($reviews))
            ->andWhere('type')->eq('taged')
            ->groupBy('`from`')
            ->fetchPairs();

        $pairs = array(0 => '');
        foreach($reviews as $id => $review)
        {
            if(empty($baselines[$id]) || $id == $from) $pairs[$review->id] = $review->title . '-' . $review->version;
        }

        return print(html::select('from', $pairs, '', "class='form-control chosen' onchange=getProduct(this.value)"));
    }

    public function ajaxGetProduct($objectID)
    {
        $productID = $this->dao->findByID($objectID)->from(TABLE_OBJECT)->fetch('product');
        return print($productID);
    }

    /**
     * 导出基线状态报告。
     * Export baseline status report.
     *
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function exportReport($projectID)
    {
        if($_POST)
        {
            $data = fixer::input('post')->get();
            if(empty($data->fileName)) $data->fileName = $this->lang->cm->untitled;

            if($data->fileType == 'word')
            {
                $this->exportReportWord($projectID, $data->fileName);
            }
            elseif($data->fileType == 'html')
            {
                $this->exportHTML($projectID, $data);
            }
            return $this->send(array('result' => 'success', 'closeModal' => true));

        }
        $this->display();
    }

    /**
     * 导出word格式的基线状态报告。
     * Export baseline status report in word format.
     *
     * @param  int    $projectID
     * @param  string $fileName
     * @access public
     * @return void
     */
    public function exportReportWord($projectID, $fileName)
    {
        $report     = $this->cm->getReportInfo($projectID);
        $users      = $this->loadModel('user')->getPairs('noletter|nodeleted');
        $categories = $this->loadModel('project')->getDeliverablePairs($projectID);

        $this->post->set('report', $report);
        $this->post->set('categories', $categories);
        $this->post->set('users', $users);
        $this->post->set('kind', 'cm');
        $this->post->set('fileName', $fileName);

        $this->fetch('file', 'exportcmreport', $_POST);
    }

    /**
     * 导出基线状态报告的HTML。
     * Export baseline report by html.
     *
     * @param  int    $projectID
     * @param  object $data
     * @access public
     * @return void
     */
    public function exportHTML($projectID, $data = null)
    {
        $this->session->set('notHead', true);
        $this->config->webRoot = getWebRoot(true);
        $output = $this->fetch('cm', 'report', array('projectID' => $projectID));
        $sysURL = common::getSysURL();
        $output = str_replace('<img src="', '<img src="' . $sysURL, $output);
        $output = preg_replace('/<i[^>]*>(.*?)<\/i>/s', '', $output);
        $this->session->set('notHead', false);
        $css    = '<style>' . file_get_contents($this->app->getWwwRoot() . 'js/zui3/zui.zentao.css') . '</style>';
        $css   .= "<style>#header{display: none}</style>";

        /* Get zui zentao js. */
        $jsFile  = $this->app->getWwwRoot() . 'js/zui3/zui.zentao.js';
        $jquery  = '<script>' . file_get_contents($jsFile) . '</script>';
        $jquery .= '<script>' . file_get_contents($jsFile) . '</script>';
        $jquery .= '<script>const exportNotice = "' . $this->lang->testreport->exportNotice . '";</script>';
        $content = "<!DOCTYPE html>\n<html lang='zh-cn'>\n<head>\n<meta charset='utf-8'>\n<title>{$this->lang->cm->report}</title>\n$jquery\n$css\n</head>\n<body onload='appendNotice()'>\n<h1>{$this->lang->cm->report}</h1>\n$output\n</body></html>";
        $this->fetch('file',  'sendDownHeader', array('fileName' => $data->fileName, 'fileType' => $data->fileType, 'content' =>$content));
    }
}

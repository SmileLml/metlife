<?php
class reviewZen extends review
{
    /**
     * 检查是否可以提交评审。
     * Check if review can be submitted.
     *
     * @param  object $review
     * @access public
     * @return bool
     */
    public function checkReviewForSubmit($review)
    {
        if(empty($review->type) || $review->type != 'baseline') return true;

        if(!empty($review->category))
        {
            $project      = $this->loadModel('project')->fetchByID($review->project);
            $deliverables = $this->loadModel('cm')->getBaselineDeliverable($review->category);
            $docList      = $this->dao->select('id,version')->from(TABLE_DOC)->where('id')->in(array_filter(array_column($deliverables, 'doc')))->fetchAll('id');
            foreach(explode(',', $review->category) as $category)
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
        return !dao::isError();
    }

    /**
     * 导出评审报告的word。
     * Export review report by html.
     *
     * @param  object $review
     * @param  int    $approval
     * @param  object $data
     * @access public
     * @return void
     */
    public function exportWord($review, $approvalID = 0, $data = null)
    {
        $this->loadModel('baseline');

        $approval       = $this->loadModel('approval')->getByID($approvalID);
        $approvalIDList = $this->loadModel('approval')->getApprovalIDByObjectID($review->id, 'review');
        $approvalID     = empty($approvalID) ? end($approvalIDList) : $approvalID;
        $approvalNode   = $this->approval->getApprovalNodeByApprovalID($approvalID);
        $issues         = $this->loadModel('reviewissue')->getIssueByReview($review->id, $review->project, 'review', 'all', 'all', $approvalID);

        /* Get reviewers. */
        $reviewers = array();
        foreach($approvalNode as $node)
        {
            if(!empty($node->reviewedBy) and !in_array($node->reviewedBy, $reviewers))
            {
                $reviewers[] = $node->reviewedBy;
            }
        }

        $users       = $this->loadModel('user')->getPairs('noclosed|noletter');
        $efforts     = $this->loadModel('effort')->getByObject('review', $review->id, 'id', $approvalID);
        $objectScale = $this->review->getObjectScale($review);

        $consumed    = 0;
        $accountConsumed = array();
        unset($efforts['typeList']);
        foreach($efforts as $effort)
        {
            $accountConsumed[$effort->account][] = $effort->consumed;
            $consumed += empty($effort->consumed) ? 0 : $effort->consumed;
        }

        $this->post->set('review', $review);
        $this->post->set('reviewer', $reviewers);
        $this->post->set('approval', $approval);
        $this->post->set('reviewerCount', count($reviewers));
        $this->post->set('issues', $issues);
        $this->post->set('objectScale', (float)$objectScale);
        $this->post->set('consumed', $consumed);
        $this->post->set('accountConsumed', $accountConsumed);
        $this->post->set('users', $users);
        $this->post->set('approvalNode', $approvalNode);
    }
}

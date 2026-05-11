<?php
class myTestcase extends testcase
{
    /**
     * 批量编辑用例
     * Batch edit case.
     *
     * @param  int    $productID
     * @param  string $branch
     * @param  string $type
     * @param  string $from
     * @access public
     * @return void
     */
    public function batchEdit($productID = 0, $branch = '0', $type = 'case', $from = '')
    {
        if($type == 'case') $this->checkProducts(); // 如果不存在产品，则跳转到产品创建页面。
        if(!$this->post->caseIdList && !$this->post->id) $this->locate($this->session->caseList ? $this->session->caseList : inlink('browse', "productID={$productID}"));

        $caseIdList = $this->post->caseIdList ? array_unique($this->post->caseIdList) : array_unique($this->post->id);
        $cases      = $this->testcase->getByList($caseIdList);
        $caseIdList = array_keys($cases);
        $testtasks  = $this->loadModel('testtask')->getGroupByCases($caseIdList);
        if($this->post->id)
        {
            $oldSteps    = $this->testcase->fetchStepsByList($caseIdList);
            $editedCases = $this->buildCasesForBathcEdit($cases, $oldSteps);
            $editedCases = $this->checkCasesForBatchEdit($editedCases);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            /* 更新用例。 */
            /* Update cases. */
            $caseFiles = $this->testcase->getRelatedFiles($caseIdList);
            foreach($editedCases as $caseID => $case)
            {
                $oldCase = $cases[$caseID];
                if(!isset($case->files))    $case->files    = zget($caseFiles, $caseID, array());
                if(!isset($oldCase->files)) $oldCase->files = zget($caseFiles, $caseID, array());
                if(!isset($oldCase->steps)) $oldCase->steps = zget($oldSteps, $caseID, array());
                $changes = $this->testcase->update($case, $oldCase, zget($testtasks, $caseID, array()));
                $this->executeHooks($caseID);

                if(empty($changes)) continue;
                $actionID = $this->loadModel('action')->create('case', $caseID, 'Edited');
                $this->action->logHistory($actionID, $changes);
            }

            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            $this->loadModel('score')->create('ajax', 'batchEdit');
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => $this->session->caseList));
        }

        if($this->app->tab == 'project')
        {
            $this->loadModel('project')->setMenu($this->session->project);
            $this->view->projectID = $this->session->project;
        }
        elseif($this->app->tab == 'my')
        {
            $this->loadModel('my');
            if($from == 'work' || $from == 'contribute')
            {
                $this->lang->my->menu->{$from}['subModule'] = 'testcase';
                $this->lang->my->menu->{$from}['subMenu']->testcase['subModule'] = 'testcase';
            }
        }

        $this->assignForBatchEdit($productID, $branch, $type, $cases);
        if($type == 'lib') $this->assignLibForBatchEdit($productID);

        /* 判断要编辑的用例是否太大，设置 session。 */
        /* Judge whether the editedCases is too large and set session. */
        $countInputVars  = count($cases) * (count(explode(',', $this->config->testcase->custom->batchEditFields)) + 3);
        $showSuhosinInfo = common::judgeSuhosinSetting($countInputVars);
        if($showSuhosinInfo) $this->view->suhosinInfo = extension_loaded('suhosin') ? sprintf($this->lang->suhosinInfo, $countInputVars) : sprintf($this->lang->maxVarsInfo, $countInputVars);

        $productIdList = array();
        foreach($testtasks as $testtaskGroup)
        {
            foreach($testtaskGroup as $testtask) $productIdList += array_keys($this->loadModel('testtask')->getTaskProducts($testtask->id));
        }

        $stories = $this->loadModel('story')->getProductStoryPairs($productIdList, $branch, array(), 'all', 'id_desc', 0, '', 'story', false);

        $caseStories = $this->story->getByList(array_column($cases, 'story'));
        $caseStories = $this->story->formatStories($caseStories, 'story');

        $cases = $this->processStepsAndExpectsForBatchEdit($cases);

        /* 展示变量. */
        /* Show the variables. */
        $this->view->stories         = $this->story->addGradeLabel($stories);
        $this->view->caseIdList      = $caseIdList;
        $this->view->productID       = $productID;
        $this->view->cases           = $cases;
        $this->view->caseStories     = $this->story->addGradeLabel($caseStories);
        $this->view->forceNotReview  = $this->testcase->forceNotReview();
        $this->view->testtasks       = $testtasks;
        $this->view->isLibCase       = $type == 'lib' ? true : false;
        $this->display();
    }
}

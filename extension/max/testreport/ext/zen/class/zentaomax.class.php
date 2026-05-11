<?php
class zentaomaxTestreportZen extends testreportZen
{

    /**
     * 获取测试单的测试报告数据。
     * Get testtask report data.
     *
     * @param  int       $objectID
     * @param  string    $begin
     * @param  string    $end
     * @param  int       $productID
     * @param  object    $task
     * @param  string    $method
     * @access public
     * @return array
     */
    public function assignTesttaskReportData($objectID, $begin = '', $end = '', $productID = 0, $task = null, $method = 'create')
    {
        $begin = !empty($begin) ? date("Y-m-d", strtotime($begin)) : $task->begin;
        $end   = !empty($end) ? date("Y-m-d", strtotime($end)) : $task->end;

        if($task->joint)
        {
            $taskProducts = $this->dao->select('*')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->fetchAll();
            foreach($taskProducts as $taskProduct)
            {
                $productIdList[$taskProduct->product] = $taskProduct->product;
                $buildIdList[$taskProduct->build]     = $taskProduct->build;
            }
            $builds  = $this->build->getByList($buildIdList);
            $stories = $this->testreport->getStories4Test($builds);
        }
        else
        {
            $productIdList[$productID] = $productID;
            $build   = $this->build->getById((int)$task->build);
            $builds  = !empty($build->id) ? array($build->id => $build) : array();
            $stories = empty($build->stories) ? array() : $this->story->getByList($build->stories);
        }

        $bugs      = $this->testreport->getBugs4Test($builds, $productIdList, $begin, $end);
        $tasks     = array($task->id => $task);
        $owner     = $task->owner;
        $execution = $this->execution->getById($task->execution ? $task->execution : $task->project);

        $this->setChartDatas($objectID);

        if($method == 'create')
        {
            if($this->app->tab == 'execution') $this->execution->setMenu($task->execution);
            if($this->app->tab == 'project') $this->project->setMenu($task->project);

            $this->view->title       = $task->name . $this->lang->testreport->create;
            $this->view->reportTitle = date('Y-m-d') . " TESTTASK#{$task->id} {$task->name} {$this->lang->testreport->common}";
        }
        $this->app->loadLang('bug');
        $this->app->loadLang('story');

        if($task->joint)
        {
            $products = $this->dao->select('id,name')->from(TABLE_PRODUCT)->fetchPairs();
            $this->config->testreport->story->dtable->fieldList['product']['map']    = $products;
            $this->config->testreport->bug->dtable->fieldList['product']['map']      = $products;
            $this->config->testreport->testcase->dtable->fieldList['product']['map'] = $products;
        }
        else
        {
            unset($this->config->testreport->story->dtable->fieldList['product']);
            unset($this->config->testreport->bug->dtable->fieldList['product']);
            unset($this->config->testreport->testcase->dtable->fieldList['product']);
        }
        $reportData = array('begin' => $begin, 'end' => $end, 'builds' => $builds, 'tasks' => $tasks, 'owner' => $owner, 'stories' => $stories, 'bugs' => $bugs, 'execution' => $execution, 'productIdList' => $productIdList);
        return $reportData;
    }

    /**
     * 获取创建项目 / 执行的测试报告数据。
     * Get project or execution report data for creation.
     *
     * @param  int       $objectID
     * @param  string    $objectType
     * @param  string    $extra
     * @param  string    $begin
     * @param  string    $end
     * @param  int       $executionID
     * @access public
     * @return array
     */
    public function assignProjectReportDataForCreate($objectID, $objectType, $extra, $begin = '', $end = '', $executionID = 0)
    {
        $owners        = array();
        $buildIdList   = array();
        $productIdList = array();
        $tasks         = $this->testtask->getExecutionTasks($executionID, 0, $objectType);
        $taskBegin     = '';
        $taskEnd       = '';
        foreach($tasks as $i => $task)
        {
            if($extra && strpos(",{$extra},", ",{$task->id},") === false)
            {
                unset($tasks[$i]);
                continue;
            }

            if($task->joint)
            {
                $taskProducts = $this->dao->select('*')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->fetchAll();
                foreach($taskProducts as $taskProduct)
                {
                    $productIdList[$taskProduct->product] = $taskProduct->product;
                    $buildIdList[$taskProduct->build]     = $taskProduct->build;
                }
            }
            else
            {
                $productIdList[$task->product] = $task->product;
                if($task->build != 'trunk') $buildIdList[$task->build] = $task->build;
            }

            $owners[$task->owner] = $task->owner;
            $this->setChartDatas($task->id);
            if(empty($taskBegin)) $taskBegin = $task->begin;
            if(empty($taskEnd))   $taskEnd   = $task->end;
            if($taskBegin > $task->begin) $taskBegin = $task->begin;
            if($taskEnd < $task->end)     $taskEnd   = $task->end;
        }

        $task      = $objectID ? $this->testtask->getByID((int)$extra) : key($tasks);
        $begin     = !empty($begin) ? date("Y-m-d", strtotime($begin)) : (string)$taskBegin;
        $end       = !empty($end) ? date("Y-m-d", strtotime($end)) : (string)$taskEnd;
        $builds    = $this->build->getByList($buildIdList);
        $bugs      = $this->testreport->getBugs4Test($builds, $productIdList, $begin, $end, 'execution');
        $execution = $this->execution->getById($executionID);
        $stories   = !empty($builds) ? $this->testreport->getStories4Test($builds) : $this->story->getExecutionStories($execution->id);;
        $owner     = current($owners);

        if($this->app->tab == 'qa')
        {
            $productID = $this->product->checkAccess(key($productIdList), $this->products);
            $this->loadModel('qa')->setMenu($productID);
        }
        elseif($this->app->tab == 'project')
        {
            $projects  = $this->project->getPairsByProgram();
            $projectID = $this->project->checkAccess($execution->id, $projects);
            $this->project->setMenu($projectID);
        }

        if(count($productIdList) > 1)
        {
            $products = $this->dao->select('id,name')->from(TABLE_PRODUCT)->fetchPairs();
            $this->config->testreport->story->dtable->fieldList['product']['map']    = $products;
            $this->config->testreport->bug->dtable->fieldList['product']['map']      = $products;
            $this->config->testreport->testcase->dtable->fieldList['product']['map'] = $products;
        }
        else
        {
            unset($this->config->testreport->story->dtable->fieldList['product']);
            unset($this->config->testreport->bug->dtable->fieldList['product']);
            unset($this->config->testreport->testcase->dtable->fieldList['product']);
        }
        $this->view->title       = $execution->name . $this->lang->testreport->create;
        $this->view->reportTitle = date('Y-m-d') . ' ' . strtoupper($objectType) . "#{$execution->id} {$execution->name} {$this->lang->testreport->common}";

        return array('begin' => $begin, 'end' => $end, 'builds' => $builds, 'tasks' => $tasks, 'owner' => $owner, 'stories' => $stories, 'bugs' => $bugs, 'execution' => $execution, 'productIdList' => $productIdList);
    }

    /**
     * 为创建查看测试报告数据构建报告数据。
     * Build testreport data for view.
     *
     * @param  object    $report
     * @access public
     * @return array
     */
    public function buildReportDataForView($report)
    {
        $reportData = array();
        $reportData['begin']         = $report->begin;
        $reportData['end']           = $report->end;
        $reportData['cases']         = $report->cases;
        $reportData['productIdList'] = array($report->product);
        $reportData['execution']     = $this->execution->getById($report->execution);
        $reportData['stories']       = $report->stories ? $this->story->getByList($report->stories)  : array();
        $reportData['tasks']         = $report->tasks   ? $this->testtask->getByList(explode(',', $report->tasks)) : array();
        $reportData['builds']        = $report->builds  ? $this->build->getByList(explode(',', $report->builds))   : array();
        $reportData['bugs']          = $report->bugs    ? $this->bug->getByIdList($report->bugs)     : array();
        $reportData['report']        = $report;

        $productIdList = array();
        foreach($reportData['tasks'] as $task)
        {
            $productIdList[$task->product] = $task->product;
            if($task->joint)
            {
                $taskProducts = $this->dao->select('*')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->fetchAll();
                foreach($taskProducts as $taskProduct) $productIdList[$taskProduct->product] = $taskProduct->product;
            }
        }
        $reportData['productIdList'] = $productIdList;

        if(count($productIdList) > 1)
        {
            $products = $this->dao->select('id,name')->from(TABLE_PRODUCT)->fetchPairs();
            $this->config->testreport->story->dtable->fieldList['product']['map']    = $products;
            $this->config->testreport->bug->dtable->fieldList['product']['map']      = $products;
            $this->config->testreport->testcase->dtable->fieldList['product']['map'] = $products;
        }
        else
        {
            unset($this->config->testreport->story->dtable->fieldList['product']);
            unset($this->config->testreport->bug->dtable->fieldList['product']);
            unset($this->config->testreport->testcase->dtable->fieldList['product']);
        }
        return $reportData;
    }
}

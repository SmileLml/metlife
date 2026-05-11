<?php
class zentaomaxTesttaskZen extends testtaskZen
{
    /**
     * 分配变量给一个测试单的用例列表页。
     * Assign variables for cases page of a testtask.
     *
     * @param  object    $produc
     * @param  object    $testtask
     * @param  array     $runs
     * @param  array     $scenes
     * @param  int       $moduleID
     * @param  string    $browseType
     * @param  int       $param
     * @param  string    $orderBy
     * @param  object    $pager
     * @access protected
     * @return void
     */
    public function assignForCases($product, $testtask, $runs, $scenes, $moduleID, $browseType, $param, $orderBy, $pager)
    {
        $modules     = array();
        $productList = array();
        $this->loadModel('tree');
        $products       = $this->loadModel('product')->getPairs();
        $linkedProducts = $this->testtask->getTaskProducts($testtask->id);
        $taskProducts   = $this->dao->select('*')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($testtask->id)->fetchAll();
        foreach($linkedProducts as $linkedProductID) $modules += $this->tree->getOptionMenu($linkedProductID, $viewType = 'case');
        foreach($taskProducts as $currentProduct)    $productList[$currentProduct->product] = zget($products, $currentProduct->product);
        $this->config->testcase->search['params']['module']['values']         = $modules;
        $this->config->testcase->search['params']['product']['values']        = $productList;
        $this->config->testcase->search['params']['product']['values']['all'] = $this->lang->testcase->allProduct;
        $this->loadModel('search')->setSearchParams($this->config->testcase->search);

        $suites = $this->loadModel('testsuite')->getSuitePairs(array_keys($productList));

        /* Get assignedToList based on the execution. */
        $execution = $this->loadModel('execution')->getById($testtask->execution);
        if($execution and $execution->acl == 'private')
        {
            $assignedToList = $this->loadModel('user')->getTeamMemberPairs($execution->id, 'execution', 'nodeleted');
        }
        else
        {
            $assignedToList = $this->loadModel('user')->getPairs('noclosed|noletter|nodeleted|qafirst');
        }

        $this->setDropMenu($product->id, $testtask);
        $showModule = $this->loadModel('setting')->getItem("owner={$this->app->user->account}&module=testtask&section=cases&key=showModule");
        $runs       = $this->loadModel('testcase')->appendData($runs, 'run');
        $runList    = array_merge($runs, $scenes);

        if($this->config->edition != 'open')
        {
            $caseRelatedObjectList = $this->loadModel('custom')->getRelatedObjectList(array_column($runList, 'case'), 'testcase', 'byRelation', true);
            foreach($runList as $run)
            {
                if(!empty($run->isScene)) continue;
                $run->caseID        = $run->case;
                $run->relatedObject = zget($caseRelatedObjectList, $run->case, 0);
            }
        }

        $this->view->title          = $product->name . $this->lang->hyphen . $this->lang->testtask->cases;
        $this->view->runs           = $runList;
        $this->view->users          = $this->loadModel('user')->getPairs('noclosed|qafirst|noletter');
        $this->view->moduleTree     = $this->loadModel('tree')->getTestTaskTreeMenu($testtask->id, 0, array('testtaskModel', 'createTestTaskLink'));
        $this->view->automation     = $this->loadModel('zanode')->getAutomationByProduct($product->id);
        $this->view->suiteName      = $browseType == 'bysuite' ? zget($suites, $param, $this->lang->testtask->browseBySuite) : $this->lang->testtask->browseBySuite;
        $this->view->canBeChanged   = common::canBeChanged('testtask', $testtask);
        $this->view->assignedToList = $assignedToList;
        $this->view->suites         = $suites;
        $this->view->productID      = $product->id;
        $this->view->product        = $product;
        $this->view->task           = $testtask;
        $this->view->moduleID       = $moduleID;
        $this->view->browseType     = $browseType;
        $this->view->param          = $param;
        $this->view->orderBy        = $orderBy;
        $this->view->pager          = $pager;
        $this->view->branch         = $testtask->branch;
        $this->view->modulePairs    = $showModule ? $this->tree->getModulePairs($linkedProducts, 'case', $showModule) : array();
        $this->view->iscenes        = $this->testcase->getSceneMenu($product->id, $moduleID);
        $this->view->branches       = $this->loadModel('branch')->getPairs($product->id);
    }

    /**
     * 设置测试单下拉。
     * Set testtask drop menu.
     *
     * @param  string    $caseResult
     * @param  object    $preAndNext
     * @param  int       $runID
     * @param  int       $caseID
     * @param  int       $version
     * @access protected
     * @return void
     */
    public function setDropMenu($productID, $task)
    {
        /* Set drop menu. */
        $objectType = $objectID = '';
        if(in_array($this->app->tab, array('project', 'execution')))
        {
            $objectType = $this->app->tab;
            $idField    = $objectType . 'ID';
            $objectID   = !empty($_SESSION[$this->app->tab]) ? $this->session->{$this->app->tab} : $task->{$this->app->tab};
            $this->view->{$idField}    = $objectID;
            $this->view->{$objectType} = $this->loadModel($objectType)->getByID($objectID);
        }
        $this->view->switcherParams   = "productID={$productID}&branch=&taskID={$task->id}&module=testtask&method={$this->app->rawMethod}&objectType={$objectType}&objectID={$objectID}";
        $this->view->switcherText     = $task->name;
        $this->view->switcherObjectID = $task->id;
    }

    /**
     * 根据不同情况设置菜单。
     * Set menu according to different situations.
     *
     * @param  int        $productID
     * @param  int|string $branch
     * @param  int        $projectID
     * @param  int        $executionID
     * @param  object     $testtask
     * @access public
     * @return void
     */
    public function setMenu($productID, $branch, $projectID, $executionID, $testtask = null)
    {
        if(!empty($testtask->joint))
        {
            $products   = $this->dao->select('product')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($testtask->id)->fetchPairs();
            $projects   = $this->dao->select('project')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($testtask->id)->fetchPairs();
            $executions = $this->dao->select('execution')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($testtask->id)->fetchPairs();

            if(!empty($_SESSION['product'])   && in_array($this->session->product,   $products))   $productID   = $this->session->product;
            if(!empty($_SESSION['project'])   && in_array($this->session->project,   $projects))   $projectID   = $this->session->project;
            if(!empty($_SESSION['execution']) && in_array($this->session->execution, $executions)) $executionID = $this->session->execution;

            $testtask->product = $productID;
            $testtask->project = $projectID;
            $testtask->execution = $executionID;
        }

        parent::setMenu($productID, $branch, $projectID, $executionID, $testtask);
    }
}

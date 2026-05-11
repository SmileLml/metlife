<?php
class zentaomaxTesttask extends testtaskModel
{
    /**
     * 创建一个测试单。
     * Create a test task.
     *
     * @param  object    $testtask
     * @access public
     * @return int|false
     */
    public function create($testtask)
    {
        $taskID = parent::create($testtask);
        if(dao::isError()) return false;

        if($this->post->joint == '1')
        {
            $this->loadModel('build');

            $buildIdList = array();
            foreach($this->post->builds as $builds)
            {
                foreach($builds as $buildID) $buildIdList[$buildID] = $buildID;
            }

            $products = array();
            $builds   = $this->dao->select('id,execution,project')->from(TABLE_BUILD)->where('id')->in($buildIdList)->fetchAll('id');
            foreach($this->post->products as $key => $product)
            {
                if(!$product) continue;
                if(in_array($product, $products)) continue;
                foreach(zget($this->post->builds, $key, array()) as $buildID)
                {
                    if(empty($builds[$buildID])) continue;
                    $build = $builds[$buildID];

                    $taskProduct = new stdclass();
                    $taskProduct->task      = $taskID;
                    $taskProduct->product   = $product;
                    $taskProduct->build     = $build->id;
                    $taskProduct->execution = $build->execution;
                    $taskProduct->project   = $build->project;
                    $this->dao->insert(TABLE_TESTTASKPRODUCT)->data($taskProduct)->exec();
                }
                $products[] = $product;
            }
        }
        return $taskID;
    }

    /**
     * 更新测试单。
     * Update a test task.
     *
     * @param  object $task
     * @param  object $oldTask
     * @access public
     * @return array|bool
     */
    public function update($task, $oldTask)
    {
        $changes = parent::update($task, $oldTask);
        if(dao::isError()) return false;

        if($oldTask->joint == '1')
        {
            $oldTask->product = $this->dao->select('product')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($oldTask->id)->orderBy('id_asc')->fetchPairs('product');
            $oldTask->build   = $this->dao->select('build')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($oldTask->id)->orderBy('id_asc')->fetchPairs('build');

            $this->loadModel('build');
            $this->dao->delete()->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->exec();

            $buildIdList = array();
            foreach($this->post->builds as $builds)
            {
                foreach($builds as $buildID) $buildIdList[$buildID] = $buildID;
            }

            $products = array();
            $builds   = $this->dao->select('id,execution,project')->from(TABLE_BUILD)->where('id')->in($buildIdList)->fetchAll('id');
            foreach($this->post->products as $key => $product)
            {
                if(!$product) continue;
                if(in_array($product, $products)) continue;
                foreach(zget($this->post->builds, $key, array()) as $buildID)
                {
                    if(empty($builds[$buildID])) continue;
                    $build = $builds[$buildID];

                    $taskProduct = new stdclass();
                    $taskProduct->task      = $task->id;
                    $taskProduct->product   = $product;
                    $taskProduct->build     = $build->id;
                    $taskProduct->execution = $build->execution;
                    $taskProduct->project   = $build->project;
                    $this->dao->insert(TABLE_TESTTASKPRODUCT)->data($taskProduct)->exec();
                }
                $products[] = $product;
            }

            $oldTask->product = implode(',', $oldTask->product);
            $oldTask->build   = implode(',', $oldTask->build);
            $task->product    = implode(',', $products);
            $task->build      = implode(',', $buildIdList);
            $changes = common::createChanges($oldTask, $task);
        }

        return $changes;
    }

    /**
     * 获取一个产品的测试单列表。
     * Get testtasks of a product.
     *
     * @param  int    $productID
     * @param  string $branch
     * @param  string $type
     * @param  string $begin
     * @param  string $end
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getProductTasks($productID, $branch = 'all', $type = '', $begin = '', $end = '', $orderBy = 'id_desc', $pager = null)
    {
        $tasks = parent::getProductTasks($productID, $branch, $type, $begin, $end, $orderBy, $pager);
        return $this->appendProductGroup($tasks);
    }

    /**
     * 获取一个项目的测试单列表。
     * Get testtasks of a project.
     *
     * @param  int    $projectID
     * @param  int    $productID
     * @param  string $orderBy
     * @param  object $pager
     * @param  string $status
     * @access public
     * @return array
     */
    public function getProjectTasks($projectID, $productID = 0, $orderBy = 'id_desc', $pager = null, $status = '')
    {
        $checkedItem = $this->post->checkedItem ? $this->post->checkedItem : $this->cookie->checkedItem;
        $tasks = $this->dao->select("t1.*, t1.id AS idName, t5.multiple, IF(t4.shadow = 1, t5.name, t4.name) AS productName, t3.name AS executionName, t2.name AS buildName, t2.branch AS branch, t5.name AS projectName, t4.`order` AS productOrder, CONCAT(t3.name, '/', t2.name) as executionBuild")
            ->from(TABLE_TESTTASK)->alias('t1')
            ->leftJoin(TABLE_BUILD)->alias('t2')->on('t1.build = t2.id')
            ->leftJoin(TABLE_EXECUTION)->alias('t3')->on('t1.execution = t3.id')
            ->leftJoin(TABLE_PRODUCT)->alias('t4')->on('t1.product = t4.id')
            ->leftJoin(TABLE_PROJECT)->alias('t5')->on('t3.project = t5.id')
            ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t6')->on('t1.id = t6.task')
            ->where('(t1.project')->eq((int)$projectID)
            ->orWhere('t6.project')->eq($projectID)
            ->markRight(1)
            ->andWhere('t1.auto')->ne('unit')
            ->andWhere('t1.deleted')->eq('0')
            ->beginIF($checkedItem)->andWhere('t1.id')->in(explode(',', $checkedItem))->fi()
            ->beginIF($productID)->andWhere('(t1.product')->eq($productID)->orWhere('t6.product')->eq($productID)->markRight(1)->fi()
            ->beginIF($status)->andWhere('t1.status')->eq($status)->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        return $this->appendProductGroup($tasks);
    }

    /**
     * 获取一个执行的测试单列表。
     * Get testtasks of a execution.
     *
     * @param  int    $executionID
     * @param  int    $productID
     * @param  string $objectType
     * @param  string $orderBy
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getExecutionTasks($executionID, $productID = 0, $objectType = 'execution', $orderBy = 'id_desc', $pager = null)
    {
        if(common::isTutorialMode()) return $this->loadModel('tutorial')->getTesttasks();

        $checkedItem = $this->post->checkedItem ? $this->post->checkedItem : $this->cookie->checkedItem;
        $orderBy = str_replace('product_asc,', '', $orderBy);
        $tasks   = $this->dao->select("DISTINCT t1.*, t5.multiple, IF(t2.shadow = 1, t5.name, t2.name) AS productName, t3.name as executionName, t4.name AS buildName, t4.branch AS branch, t5.name AS projectName")
            ->from(TABLE_TESTTASK)->alias('t1')
            ->leftJoin(TABLE_PRODUCT)->alias('t2')->on('t1.product = t2.id')
            ->leftJoin(TABLE_EXECUTION)->alias('t3')->on('t1.execution = t3.id')
            ->leftJoin(TABLE_BUILD)->alias('t4')->on('t1.build = t4.id')
            ->leftJoin(TABLE_PROJECT)->alias('t5')->on('t3.project = t5.id')
            ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t6')->on('t1.id = t6.task')
            ->where('t1.deleted')->eq('0')
            ->beginIF($checkedItem)->andWhere('t1.id')->in(explode(',', $checkedItem))->fi()
            ->beginIF($objectType == 'execution')->andWhere('t1.execution', true)->eq((int)$executionID)->orWhere('t6.execution')->eq((int)$executionID)->markRight(1)->fi()
            ->beginIF($objectType == 'project')->andWhere('t1.project', true)->eq((int)$executionID)->orWhere('t6.project')->eq((int)$executionID)->markRight(1)->fi()
            ->beginIF($productID)->andWhere('t1.product', true)->eq($productID)->orWhere('t6.product')->eq($productID)->markRight(1)->fi()
            ->andWhere('t1.auto')->ne('unit')
            ->orderBy($orderBy)
            ->page($pager, 't1.id')
            ->fetchAll('id', false);

        return $this->appendProductGroup($tasks);
    }

    /**
     * 获取某个用户负责的测试单列表。
     * Get testtasks that a user is responsible for.
     *
     * @param   string $account
     * @param   object $pager
     * @param   string $orderBy
     * @param   string $type
     * @access  public
     * @return  array
     */
    public function getByUser($account, $pager = null, $orderBy = 'id_desc', $type = '')
    {
        $tasks = $this->dao->select("t1.*, t2.name AS executionName, t2.multiple AS executionMultiple, t5.name AS projectName, t3.name AS buildName, t4.name AS productName, CONCAT(t2.name, '/', t3.name) AS executionBuild")
            ->from(TABLE_TESTTASK)->alias('t1')
            ->leftJoin(TABLE_EXECUTION)->alias('t2')->on('t1.execution = t2.id')
            ->leftJoin(TABLE_BUILD)->alias('t3')->on('t1.build = t3.id')
            ->leftJoin(TABLE_PRODUCT)->alias('t4')->on('t1.product = t4.id')
            ->leftJoin(TABLE_PROJECT)->alias('t5')->on('t2.project = t5.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t4.deleted')->eq('0')
            ->andWhere('t1.auto')->ne('unit')
            ->andWhere('(t1.owner')->eq($account)
            ->orWhere("FIND_IN_SET('$account', t1.members)")
            ->markRight(1)
            ->beginIF($type == 'wait')->andWhere('t1.status')->ne('done')->fi()
            ->beginIF($type == 'done')->andWhere('t1.status')->eq('done')->fi()
            ->orderBy($orderBy)
            ->page($pager)
            ->fetchAll('id', false);

        return $this->appendProductGroup($tasks);
    }

    /**
     * 追加测试单产品分组数据。
     * Append product group.
     *
     * @param  array  $tasks
     * @access public
     * @return array
     */
    public function appendProductGroup($tasks)
    {
        $taskBuilds = $this->dao->select('t1.task, t2.*, t4.multiple, t3.name as executionName, t4.name as projectName, t5.name as productName')->from(TABLE_TESTTASKPRODUCT)->alias('t1')
            ->leftJoin(TABLE_BUILD)->alias('t2')->on('t1.build = t2.id')
            ->leftJoin(TABLE_EXECUTION)->alias('t3')->on('t1.execution = t3.id')
            ->leftJoin(TABLE_PROJECT)->alias('t4')->on('t1.project = t4.id')
            ->leftJoin(TABLE_PRODUCT)->alias('t5')->on('t1.product = t5.id')
            ->where('t1.task')->in(array_keys($tasks))
            ->fetchGroup('task', 'id');

        foreach($taskBuilds as $taskID => $builds)
        {
            $tasks[$taskID]->productGroup = array();
            foreach($builds as $id => $build)
            {
                if($build->multiple)
                {
                    if($build->projectName and $build->executionName)
                    {
                        $build->executionName = $build->projectName . '/' . $build->executionName;
                    }
                    elseif(!$build->executionName)
                    {
                        $build->executionName = $build->projectName;
                    }
                }
                $tasks[$taskID]->productGroup[$build->product][$build->id] = $build;
            }
        }

        return $tasks;
    }

    /**
     * 根据不同类型获取可关联的测试用例。
     * Get linkable cases according to different typs.
     *
     * @param  int    $productID
     * @param  object $task
     * @param  string $type
     * @param  int    $param
     * @param  object $pager
     * @access public
     * @return array
     */
    public function getLinkableCases($productID, $task, $type = 'all', $param = 0, $pager = null)
    {
        if($this->session->testcaseQuery == false) $this->session->set('testcaseQuery', ' 1 = 1');
        $query = $this->session->testcaseQuery;
        $allProduct = "`product` = 'all'";
        $taskProducts = $this->getTaskProducts($task->id);
        if(strpos($query, '`product` =') === false && $type != 'bysuite') $query .= " AND `product` " . helper::dbIN($taskProducts);
        if(strpos($query, $allProduct) !== false) $query = str_replace($allProduct, '1', $query);

        $linkedCases = $this->dao->select('`case`')->from(TABLE_TESTRUN)->where('task')->eq($task->id)->fetchPairs('case');

        $builds = $this->dao->select('build')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->fetchPairs();
        if($builds) $task->build = implode(',', $builds);

        if($type == 'all')     return $this->getAllLinkableCases($task, $query, $linkedCases, $pager);
        if($type == 'bystory') return $this->getLinkableCasesByStory($taskProducts, $task, $query, $linkedCases, $pager);
        if($type == 'bybug')   return $this->getLinkableCasesByBug($taskProducts, $task, $query, $linkedCases, $pager);
        if($type == 'bysuite') return $this->getLinkableCasesBySuite($taskProducts, $task, $param, $query, $linkedCases, $pager);
        if($type == 'bybuild') return $this->getLinkableCasesByTestTask($param, $query, $linkedCases, $pager);

        return array();
    }

    /**
     * 根据测试单所属的版本关联的 Bug 获取可关联的用例。
     * Get linkable cases based on the bugs associated with the build to which the testtask belongs.
     *
     * @param  int|array $productID
     * @param  object    $task
     * @param  string    $query
     * @param  array     $linkedCases
     * @param  object    $pager
     * @access public
     * @return array
     */
    public function getLinkableCasesByBug($productID, $task, $query = '', $linkedCases = array(), $pager = null)
    {
        if(!empty($task->joint))
        {
            $bugs      = '';
            $builds    = $this->dao->select('build')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($task->id)->fetchPairs();
            $buildBugs = $this->dao->select('bugs')->from(TABLE_BUILD)->where('id')->in($builds)->fetchAll();
            foreach($buildBugs as $build) $bugs = trim($bugs . ',' . trim($build->bugs, ','), ',');
        }
        else
        {
            $bugs = $this->dao->select('bugs')->from(TABLE_BUILD)->where('id')->eq($task->build)->fetch('bugs');
        }
        if(!$bugs) return array();

        return $this->dao->select('*')->from(TABLE_CASE)
            ->where('deleted')->eq('0')
            ->andWhere('product')->in($productID)
            ->andWhere('status')->ne('wait')
            ->andWhere('fromBug')->in(trim($bugs, ','))
            ->beginIF($query)->andWhere($query)->fi()
            ->beginIF($linkedCases)->andWhere('id')->notIN($linkedCases)->fi()
            ->beginIF($task->branch !== '')->andWhere('branch')->in("0,{$task->branch}")->fi()
            ->beginIF($this->lang->navGroup->testtask != 'qa')->andWhere('project')->eq($this->session->project)->fi()
            ->orderBy('id desc')
            ->page($pager)
            ->fetchAll('id', false);
    }

    /**
     * 根据测试单所属的版本关联的需求获取可关联的用例。
     * Get linkable cases based on the stories associated with the build to which the testtask belongs.
     *
     * @param  int|array $productID
     * @param  object    $task
     * @param  string    $query
     * @param  array     $linkedCases
     * @param  object    $pager
     * @access public
     * @return array
     */
    public function getLinkableCasesByStory($productID, $task, $query = '', $linkedCases = array(), $pager = null)
    {
        $stories = $this->dao->select('stories')->from(TABLE_BUILD)->where('id')->in($task->build)->fetchPairs('stories');
        if(!$stories) return array();

        $storyIdList = '';
        foreach($stories as $storyID) $storyIdList .= $storyID . ',';
        $storyIdList = array_filter(explode(',', $storyIdList));

        $query = preg_replace('/`(\w+)`/', 't1.`$1`', $query);
        return $this->dao->select('t1.*, t2.title AS storyTitle')->from(TABLE_CASE)->alias('t1')
            ->leftJoin(TABLE_STORY)->alias('t2')->on('t1.story = t2.id')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.product')->in($productID)
            ->andWhere('t1.status')->ne('wait')
            ->andWhere('t1.story')->in($storyIdList)
            ->beginIF($query)->andWhere($query)->fi()
            ->beginIF(!empty($linkedCases))->andWhere('t1.id')->notin($linkedCases)->fi()
            ->beginIF($task->branch !== '')->andWhere('t1.branch')->in("0,{$task->branch}")->fi()
            ->beginIF($this->lang->navGroup->testtask != 'qa')->andWhere('t1.project')->eq($this->session->project)->fi()
            ->orderBy('t1.id desc')
            ->page($pager)
            ->fetchAll('id', false);
    }

    /**
     * 根据测试套件获取可关联的用例。
     * Get linkable cases by suite.
     *
     * @param  int|array $productID
     * @param  object    $task
     * @param  string    $suite
     * @param  string    $query
     * @param  array     $linkedCases
     * @param  object    $pager
     * @access public
     * @return array
     */
    public function getLinkableCasesBySuite($productID, $task, $suite, $query = '', $linkedCases = array(), $pager = null)
    {
        if(strpos($query, '`product`') !== false) $query = str_replace('`product`', 't1.`product`', $query);

        return $this->dao->select('t1.*, t2.version AS version, COALESCE(t3.title, t1.title) AS title')->from(TABLE_CASE)->alias('t1')
            ->leftJoin(TABLE_SUITECASE)->alias('t2')->on('t1.id=t2.case')
            ->leftJoin(TABLE_CASESPEC)->alias('t3')->on('t1.id=t3.case AND t2.version=t3.version')
            ->where('t1.deleted')->eq('0')
            ->andWhere('t1.product')->in($productID)
            ->andWhere('t1.status')->ne('wait')
            ->andWhere('t2.suite')->eq($suite)
            ->beginIF($query)->andWhere($query)->fi()
            ->beginIF($linkedCases)->andWhere('t1.id')->notIN($linkedCases)->fi()
            ->beginIF($task->branch !== '')->andWhere('t1.branch')->in("0,{$task->branch}")->fi()
            ->beginIF($this->lang->navGroup->testtask != 'qa')->andWhere('t1.project')->eq($this->session->project)->fi()
            ->orderBy('id desc')
            ->page($pager)
            ->fetchAll('id', false);
    }

    /**
     * 获取单元测试所属的产品。
     * Get task products.
     *
     * @param  int    $taskID
     * @access public
     * @return array
     */
    public function getTaskProducts($taskID)
    {
        $products = $this->dao->select('product')->from(TABLE_TESTTASKPRODUCT)
            ->where('task')->eq($taskID)
            ->beginIF(!$this->app->user->admin)->andWhere('product')->in($this->app->user->view->products)->fi()
            ->fetchPairs();

        if(!$products) $products = $this->dao->select('product')->from(TABLE_TESTTASK)->where('id')->eq($taskID)->fetchPairs();

        return $products;
    }
}

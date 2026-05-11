<?php
helper::importControl('testtask');
class myTesttask extends testtask
{

    /**
     * 查看当前测试单的详细信息。
     * View detail of a testtask.
     *
     * @param  int    $testtaskID
     * @access public
     * @return void
     */
    public function view($testtaskID)
    {
        /* 查询测试单详细信息。 */
        /* Query detail of a testtask. */
        $testtask = $this->testtask->getByID($testtaskID, true);
        if(!$testtask) return $this->send(array('result' => 'fail', 'load' => array('alert' => $this->lang->notFound, 'locate' => $this->createLink('qa', 'index'))));

        if($testtask->joint)
        {
            $this->app->loadLang('story');
            $buildStories = $this->dao->select('t1.id, t1.stories')->from(TABLE_BUILD)->alias('t1')
                ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t2')->on('t1.id = t2.build')
                ->where('t2.task')->eq($testtask->id)
                ->andWhere('t1.deleted')->eq('0')
                ->fetchPairs();

            $storyIdList = '';
            foreach($buildStories as $id => $stories) $storyIdList .= ',' . trim($stories, ',');

            $stories = $this->dao->select('*')->from(TABLE_STORY)->where('id')->in($storyIdList)->andWhere('deleted')->eq('0')->fetchAll('id');
            $this->view->stories = $stories;
        }

        $products = $this->dao->select('t1.id, t1.name')->from(TABLE_PRODUCT)->alias('t1')
            ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t2')->on('t1.id = t2.product')
            ->where('t2.task')->eq($testtask->id)
            ->andWhere('t1.deleted')->eq('0')
            ->fetchPairs();

        $builds = $this->dao->select('t1.id, t1.name')->from(TABLE_BUILD)->alias('t1')
            ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t2')->on('t1.id = t2.build')
            ->where('t2.task')->eq($testtask->id)
            ->andWhere('t1.deleted')->eq('0')
            ->fetchPairs();

        $executions = $this->dao->select('t1.id, t1.name')->from(TABLE_PROJECT)->alias('t1')
            ->leftJoin(TABLE_TESTTASKPRODUCT)->alias('t2')->on('t1.id = t2.execution')
            ->where('t2.task')->eq($testtask->id)
            ->andWhere('t1.deleted')->eq('0')
            ->fetchPairs();

        $this->view->products   = $products;
        $this->view->executions = $executions;
        $this->view->builds     = $builds;

        parent::view($testtaskID);
    }
}

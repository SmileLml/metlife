<?php
helper::importControl('testtask');
class myTesttask extends testtask
{
    /**
     * 编辑一个测试单。
     * Edit a testtask.
     *
     * @param  int    $taskID
     * @access public
     * @return void
     */
    public function edit($taskID)
    {
        $task = $this->testtask->getById($taskID);
        if(!empty($_POST))
        {
            if($task->joint)
            {
                if(empty(array_filter($this->post->products)))
                {
                    dao::$errors['message'] = sprintf($this->lang->error->notempty, $this->lang->testtask->product);
                    return $this->send(array('result' => 'fail', 'message' => dao::getError()));
                }
                foreach($this->post->products as $key => $product)
                {
                    if(!$product) continue;
                    $builds = zget($this->post->builds, $key, array());
                    if(empty(array_filter($builds)))
                    {
                        dao::$errors['message'] = sprintf($this->lang->error->notempty, $this->lang->testtask->build);
                        return $this->send(array('result' => 'fail', 'message' => dao::getError()));
                    }
                    $_POST['product'] = $product;
                    $_POST['build']   = reset($builds);
                }
            }
        }
        else
        {
            $productList = $this->dao->select('id,name')->from(TABLE_PRODUCT)->fetchPairs();
            $products    = $this->getProducts();

            $buildGroups   = array();
            $productBuilds = array();
            if($task->joint)
            {
                $taskProducts = $this->dao->select('*')->from(TABLE_TESTTASKPRODUCT)->where('task')->eq($taskID)->fetchAll();
                foreach($taskProducts as $product)
                {
                    if(!isset($buildGroups[$product->product])) $buildGroups[$product->product] = '';
                    $buildGroups[$product->product] .= $product->build . ',';
                    $products[$product->product] = $productList[$product->product];
                }

                $groupBuildsByProduct = $this->dao->select('*')->from(TABLE_BUILD)->orderBy('date desc,id desc')->fetchGroup('product');
                foreach($groupBuildsByProduct as $productID => $builds)
                {
                    foreach($builds as $build) $productBuilds[$productID][$build->id] = $build->name;
                }
            }

            $this->view->productList   = $products;
            $this->view->buildGroups   = $buildGroups;
            $this->view->productBuilds = $productBuilds;
        }

        parent::edit($taskID);
    }
}

<?php
helper::importControl('testtask');
class myTesttask extends testtask
{
    /**
     * 创建测试单页面和创建表单的提交。
     * Create a testtask.
     *
     * @param  int    $productID
     * @param  int    $executionID
     * @param  int    $build
     * @param  int    $projectID
     * @access public
     * @return void
     */
    public function create($productID, $executionID = 0, $build = 0, $projectID = 0)
    {
        if(!empty($_POST))
        {
            if($this->post->joint == '1')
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
            $products             = $this->getProducts();
            $this->products       = $products;
            $this->view->products = $products;
        }

        parent::create($productID, $executionID, $build, $projectID);
    }
}

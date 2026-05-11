<?php
class myWeekly extends weekly
{
    /**
     * 编辑分类。
     * Edit category.
     *
     * @param  int    $moduleID
     * @access public
     * @return void
     */
    public function editCategory($moduleID = 0)
    {
        $category = $this->weekly->fetchByID($moduleID, 'module');
        if(!empty($_POST))
        {
            $this->lang->weekly->name = $this->lang->weekly->categoryName;
            $moduleData = form::data($this->config->weekly->form->addCategory)
                ->setDefault('root', $category->root)
                ->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->weekly->updateCategory($moduleID, $moduleData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->category = $category;
        $this->display();
    }
}

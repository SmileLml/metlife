<?php
class myWeekly extends weekly
{
    /**
     * 添加分类。
     * Add category.
     *
     * @param  int    $rootID
     * @access public
     * @return void
     */
    public function addCategory($rootID = 0)
    {
        if(!empty($_POST))
        {
            $this->lang->weekly->name = $this->lang->weekly->categoryName;
            $moduleData = form::data($this->config->weekly->form->addCategory)
                ->setDefault('type', 'projectReport')
                ->setDefault('path', '')
                ->setDefault('grade', 1)
                ->setDefault('root', $rootID)
                ->get();
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));

            $this->weekly->addCategory($moduleData);
            if(dao::isError()) return $this->send(array('result' => 'fail', 'message' => dao::getError()));
            return $this->send(array('result' => 'success', 'message' => $this->lang->saveSuccess, 'load' => true));
        }

        $this->view->rootID = $rootID;
        $this->display();
    }
}

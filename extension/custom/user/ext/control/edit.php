<?php
helper::importControl('user');
class myUser extends user
{
    public function edit($userID)
    {
        $this->view->suppliers = $this->loadModel('user')->getBySupplierList();
        return parent::edit($userID);
    }
}
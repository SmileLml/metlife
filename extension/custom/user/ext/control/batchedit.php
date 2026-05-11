<?php
helper::importControl('user');
class myUser extends user
{
    public function batchEdit($deptID = 0, $type = 'inside')
    {
        $this->view->suppliers = $this->loadModel('user')->getBySupplierList();
        return parent::batchEdit($deptID, $type);
    }
}
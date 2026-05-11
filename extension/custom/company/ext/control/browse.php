<?php
helper::importControl('company');
class myCompany extends company
{
     /**
     * 浏览公司部门和人员。
     * Browse departments and users of a company.
     *
     * @param  string     $browseType
     * @param  string|int $param
     * @param  string     $type
     * @param  string     $orderBy
     * @param  int        $recTotal
     * @param  int        $recPerPage
     * @param  int        $pageID
     * @access public
     * @return void
     */
    public function browse($browseType = 'inside', $param = 0, $type = 'bydept', $orderBy = 'id_asc', $recTotal = 0, $recPerPage = 20, $pageID = 1)
    {
        
        $this->view->suppliers = $this->loadModel('user')->getBySupplierList();
        return parent::browse($browseType = 'inside', $param = 0, $type = 'bydept', $orderBy = 'id_asc', $recTotal = 0, $recPerPage = 20, $pageID = 1);
    }
}
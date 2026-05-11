<?php

public function buildSearchForm($queryID, $actionURL)
{
    parent::buildSearchForm($queryID, $actionURL);
    
    $supplierList = $this->loadModel('user')->getBySupplierList();
    
    $this->config->company->browse->search['params']['supplier']['values'] = $supplierList;
    
    $this->loadModel('search')->setSearchParams($this->config->company->browse->search);
}

<?php

public function getSupplierPairs($params = 'nodeleted', $append = '')
{
    return $this->loadExtension('metlife')->getSupplierPairs($params, $append);
}

public function getBySupplierList()
{
    return $this->loadExtension('metlife')->getBySupplierList();
}
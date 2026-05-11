<?php
public function resolve($bugID, $extra = '')
{
    return $this->loadExtension('metlife')->resolve($bugID, $extra);
}

public function batchCreate($productID, $branch = 0, $extra = '')
{
    return $this->loadExtension('metlife')->batchCreate($productID, $branch, $extra);
}


public function getByList($bugIDList = 0)
{
    return $this->dao->select('*')->from(TABLE_BUG)
        ->where('deleted')->eq(0)
        ->beginIF($bugIDList)->andWhere('id')->in($bugIDList)->fi()
        ->fetchAll('id');
}
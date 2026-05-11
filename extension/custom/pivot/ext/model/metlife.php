<?php
public function countCostProduced($begin = 0, $end = 0, $account = '', $product = 0, $project = 0, $dept = 0, $cr = '', $group = '', $status = '', $subStatus = '', $taskName = '', &$pager = null)
{
    return $this->loadExtension('metlife')->countCostProduced($begin, $end, $account, $product, $project, $dept, $cr, $group, $status, $subStatus, $taskName, $pager);
}
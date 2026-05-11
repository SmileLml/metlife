<?php
public function getAllManagerDeptIDs($user)
{
    $deptIDs = array();
    $originalDeptIDs = $this->dao->select('id')->from(TABLE_DEPT)
    ->where('manager')->eq($user)
    ->fetchPairs('id');

    foreach($originalDeptIDs as $deptID)
    {
        $deptIDs = array_merge($deptIDs, $this->getAllChildId($deptID));
    }
    return array_unique($deptIDs);
}

/**
 * Get all user pairs by dept list.
 *
 * @param  array  $deptList
 * @access public
 * @return void
 */
public function getAllDeptUserPairs($deptList)
{
    $userList = array();
    foreach($deptList as $deptID)
    {
        if($deptID == 'null') continue;
        if($deptID == 'all') $deptID = 'null';
        $userList += $this->loadModel('dept')->getDeptUserPairs((string)$deptID);
    }

    return $userList;
}
<?php
if(!isset($config->group->package->userother))
{
    $config->group->package->userother = new stdclass();
    $config->group->package->userother->order  = 99;
    $config->group->package->userother->subset = 'staffmanage';
    $config->group->package->userother->privs  = array();
}

$config->group->package->userother->subset = 'staffmanage';

$config->group->package->leave->privs['leave-rejectafterclosing'] = array('edition' => 'biz,max,ipd', 'vision' => 'rnd,lite', 'order' => 5, 'depend' => array('attend-personal', 'leave-personal'), 'recommend' => array());
$config->group->package->leave->privs['leave-cancelleaveafterexpiration'] = array('edition' => 'biz,max,ipd', 'vision' => 'rnd,lite', 'order' => 5, 'depend' => array('attend-personal', 'leave-personal'), 'recommend' => array());

$config->group->package->browseTesttask->privs['testtask-viewfiles']      = array('edition' => 'open,biz,max,ipd', 'vision' => 'rnd', 'order' => 15, 'depend' => array(), 'recommend' => array());

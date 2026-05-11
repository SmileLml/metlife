<?php
global $lang;

$config->company->user->dtable->fieldList['supplierType']['name']     = 'supplierType';
$config->company->user->dtable->fieldList['supplierType']['title']    = $lang->user->supplierType;
$config->company->user->dtable->fieldList['supplierType']['type']     = 'category';
$config->company->user->dtable->fieldList['supplierType']['map']      = $lang->user->supplierTypeList;
$config->company->user->dtable->fieldList['supplierType']['sortType'] = true;
$config->company->user->dtable->fieldList['supplierType']['group']    = '3';

$config->company->user->dtable->fieldList['supplier']['name']     = 'supplier';
$config->company->user->dtable->fieldList['supplier']['title']    = $lang->user->supplier;
$config->company->user->dtable->fieldList['supplier']['type']     = 'text';
$config->company->user->dtable->fieldList['supplier']['sortType'] = true;
$config->company->user->dtable->fieldList['supplier']['group']    = '4';

$config->company->browse->search['fields']['supplierType'] = $lang->user->supplierType;
$config->company->browse->search['fields']['supplier']    = $lang->user->supplier;

$config->company->browse->search['params']['supplierType'] = array('operator' => '=', 'control' => 'select', 'values' => $lang->user->supplierTypeList);
$config->company->browse->search['params']['supplier']    = array('operator' => '=', 'control' => 'select', 'values' => '');

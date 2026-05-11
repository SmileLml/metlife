<?php
$config->testtask->dtable->fieldList['id']['type']  = 'checkID';

$config->testtask->exportFields = 'id,name,buildName,productName,executionName,desc,pri,status,owner,createdBy,begin,end,realFinishedDate,files';
$config->testtask->dtable->fieldList['actions']['menu']     = array(array('start', 'other' => array('activate', 'close')), 'cases', 'linkCase', 'report', 'view', 'edit', 'delete', 'viewFiles');

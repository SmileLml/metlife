<?php
$filter->testtask->export = new stdClass();
$filter->testtask->export->cookie['checkedItem'] = 'reg::checked';

$filter->testreport->export = new stdClass();
$filter->testreport->export->cookie['checkedItem'] = 'reg::checked';

$config->logonMethods[] = 'azure.create';
$config->logonMethods[] = 'azure.edit';

$config->objectTables['azure'] = TABLE_PIPELINE;

$filter->repo->default->cookie['branchOrTag']     = 'reg::any';
$filter->repo->default->cookie['syncBranchOrTag'] = 'reg::any';

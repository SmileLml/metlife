<?php

$config->pivot->datatable = new stdclass();
$config->pivot->datatable->defaultField = array('id', 'name', 'planStatus', 'status', 'confirmStatus', 'type', 'stage', 'precondition','standard', 'relatedStory', 'createdBy', 'createdDate', 'actions');

/* 注册自定义列保存配置 */
$config->custom->customFields['pivot']['preview'][] = 'costProducedFields';

/**
 * Columns configuration of the costproduced table.
 */
$config->pivot->dtable->costproduced = new stdclass();
$config->pivot->dtable->costproduced->fieldList['username']['name']       = 'username';
$config->pivot->dtable->costproduced->fieldList['username']['title']      = $lang->pivot->customFields['username'];
$config->pivot->dtable->costproduced->fieldList['username']['width']      = 120;
$config->pivot->dtable->costproduced->fieldList['username']['align']      = 'left';
$config->pivot->dtable->costproduced->fieldList['username']['fixed']      = 'left';

$config->pivot->dtable->costproduced->fieldList['dept']['name']           = 'dept';
$config->pivot->dtable->costproduced->fieldList['dept']['title']          = $lang->pivot->customFields['dept'];
$config->pivot->dtable->costproduced->fieldList['dept']['width']          = 80;
$config->pivot->dtable->costproduced->fieldList['dept']['align']          = 'center';

$config->pivot->dtable->costproduced->fieldList['unitPrice']['name']      = 'unitPrice';
$config->pivot->dtable->costproduced->fieldList['unitPrice']['title']     = $lang->pivot->customFields['unitPrice'];
$config->pivot->dtable->costproduced->fieldList['unitPrice']['width']     = 80;
$config->pivot->dtable->costproduced->fieldList['unitPrice']['align']     = 'right';

$config->pivot->dtable->costproduced->fieldList['workDay']['name']        = 'workDay';
$config->pivot->dtable->costproduced->fieldList['workDay']['title']       = $lang->pivot->customFields['workDay'];
$config->pivot->dtable->costproduced->fieldList['workDay']['width']       = 80;
$config->pivot->dtable->costproduced->fieldList['workDay']['align']       = 'right';

$config->pivot->dtable->costproduced->fieldList['workFees']['name']       = 'workFees';
$config->pivot->dtable->costproduced->fieldList['workFees']['title']      = $lang->pivot->customFields['workFees'];
$config->pivot->dtable->costproduced->fieldList['workFees']['width']      = 90;
$config->pivot->dtable->costproduced->fieldList['workFees']['align']      = 'right';

$config->pivot->dtable->costproduced->fieldList['cr']['name']             = 'cr';
$config->pivot->dtable->costproduced->fieldList['cr']['title']            = $lang->pivot->customFields['cr'];
$config->pivot->dtable->costproduced->fieldList['cr']['width']            = 120;
$config->pivot->dtable->costproduced->fieldList['cr']['align']            = 'left';

$config->pivot->dtable->costproduced->fieldList['system']['name']         = 'system';
$config->pivot->dtable->costproduced->fieldList['system']['title']        = $lang->pivot->customFields['system'];
$config->pivot->dtable->costproduced->fieldList['system']['width']        = 100;
$config->pivot->dtable->costproduced->fieldList['system']['align']        = 'left';

$config->pivot->dtable->costproduced->fieldList['group']['name']          = 'group';
$config->pivot->dtable->costproduced->fieldList['group']['title']         = $lang->pivot->customFields['group'];
$config->pivot->dtable->costproduced->fieldList['group']['width']         = 80;
$config->pivot->dtable->costproduced->fieldList['group']['align']         = 'center';

$config->pivot->dtable->costproduced->fieldList['task']['name']           = 'task';
$config->pivot->dtable->costproduced->fieldList['task']['title']          = $lang->pivot->customFields['task'];
$config->pivot->dtable->costproduced->fieldList['task']['width']          = 200;
$config->pivot->dtable->costproduced->fieldList['task']['align']          = 'left';

$config->pivot->dtable->costproduced->fieldList['status']['name']         = 'status';
$config->pivot->dtable->costproduced->fieldList['status']['title']        = $lang->pivot->customFields['status'];
$config->pivot->dtable->costproduced->fieldList['status']['width']        = 80;
$config->pivot->dtable->costproduced->fieldList['status']['align']        = 'center';

$config->pivot->dtable->costproduced->fieldList['subStatus']['name']      = 'subStatus';
$config->pivot->dtable->costproduced->fieldList['subStatus']['title']     = $lang->pivot->customFields['subStatus'];
$config->pivot->dtable->costproduced->fieldList['subStatus']['width']     = 80;
$config->pivot->dtable->costproduced->fieldList['subStatus']['align']     = 'center';

$config->pivot->dtable->costproduced->fieldList['testCaseCreate']['name'] = 'testCaseCreate';
$config->pivot->dtable->costproduced->fieldList['testCaseCreate']['title'] = $lang->pivot->customFields['testCaseCreate'];
$config->pivot->dtable->costproduced->fieldList['testCaseCreate']['width'] = 80;
$config->pivot->dtable->costproduced->fieldList['testCaseCreate']['align'] = 'right';

$config->pivot->dtable->costproduced->fieldList['testCaseExec']['name']   = 'testCaseExec';
$config->pivot->dtable->costproduced->fieldList['testCaseExec']['title']  = $lang->pivot->customFields['testCaseExec'];
$config->pivot->dtable->costproduced->fieldList['testCaseExec']['width']  = 80;
$config->pivot->dtable->costproduced->fieldList['testCaseExec']['align']  = 'right';

$config->pivot->dtable->costproduced->fieldList['bug']['name']            = 'bug';
$config->pivot->dtable->costproduced->fieldList['bug']['title']           = $lang->pivot->customFields['bug'];
$config->pivot->dtable->costproduced->fieldList['bug']['width']           = 60;
$config->pivot->dtable->costproduced->fieldList['bug']['align']           = 'right';

$config->pivot->dtable->costproduced->fieldList['inputDay']['name']       = 'inputDay';
$config->pivot->dtable->costproduced->fieldList['inputDay']['title']      = $lang->pivot->customFields['inputDay'];
$config->pivot->dtable->costproduced->fieldList['inputDay']['width']      = 80;
$config->pivot->dtable->costproduced->fieldList['inputDay']['align']      = 'right';

$config->pivot->dtable->costproduced->fieldList['inputHour']['name']      = 'inputHour';
$config->pivot->dtable->costproduced->fieldList['inputHour']['title']     = $lang->pivot->customFields['inputHour'];
$config->pivot->dtable->costproduced->fieldList['inputHour']['width']     = 80;
$config->pivot->dtable->costproduced->fieldList['inputHour']['align']     = 'right';

$config->pivot->dtable->costproduced->fieldList['inputFees']['name']      = 'inputFees';
$config->pivot->dtable->costproduced->fieldList['inputFees']['title']     = $lang->pivot->customFields['inputFees'];
$config->pivot->dtable->costproduced->fieldList['inputFees']['width']     = 90;
$config->pivot->dtable->costproduced->fieldList['inputFees']['align']     = 'right';

$config->pivot->dtable->costproduced->fieldList['otherInputDay']['name']  = 'otherInputDay';
$config->pivot->dtable->costproduced->fieldList['otherInputDay']['title'] = $lang->pivot->customFields['otherInputDay'];
$config->pivot->dtable->costproduced->fieldList['otherInputDay']['width'] = 100;
$config->pivot->dtable->costproduced->fieldList['otherInputDay']['align'] = 'right';

$config->pivot->dtable->costproduced->fieldList['otherInputHour']['name'] = 'otherInputHour';
$config->pivot->dtable->costproduced->fieldList['otherInputHour']['title'] = $lang->pivot->customFields['otherInputHour'];
$config->pivot->dtable->costproduced->fieldList['otherInputHour']['width'] = 100;
$config->pivot->dtable->costproduced->fieldList['otherInputHour']['align'] = 'right';

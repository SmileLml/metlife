<?php
global $lang, $app;
$app->loadLang('azure');

$config->azure->dtable = new stdclass();

$config->azure->dtable->fieldList['id']['title']    = 'ID';
$config->azure->dtable->fieldList['id']['name']     = 'id';
$config->azure->dtable->fieldList['id']['type']     = 'number';
$config->azure->dtable->fieldList['id']['sortType'] = true;
$config->azure->dtable->fieldList['id']['checkbox'] = false;
$config->azure->dtable->fieldList['id']['width']    = '80';

$config->azure->dtable->fieldList['name']['title']    = $lang->azure->name;
$config->azure->dtable->fieldList['name']['name']     = 'name';
$config->azure->dtable->fieldList['name']['type']     = 'text';
$config->azure->dtable->fieldList['name']['sortType'] = true;
$config->azure->dtable->fieldList['name']['hint']     = true;
$config->azure->dtable->fieldList['name']['minWidth'] = '356';

$config->azure->dtable->fieldList['url']['title']    = $lang->azure->url;
$config->azure->dtable->fieldList['url']['name']     = 'url';
$config->azure->dtable->fieldList['url']['type']     = 'text';
$config->azure->dtable->fieldList['url']['sortType'] = true;
$config->azure->dtable->fieldList['url']['hint']     = true;
$config->azure->dtable->fieldList['url']['minWidth'] = '356';

$config->azure->actionList = array();
$config->azure->actionList['edit']['icon'] = 'edit';
$config->azure->actionList['edit']['text'] = $lang->azure->edit;
$config->azure->actionList['edit']['hint'] = $lang->azure->edit;
$config->azure->actionList['edit']['url']  = helper::createLink('azure', 'edit',"azureID={id}") . "#app=devops";

$config->azure->actionList['delete']['icon']       = 'trash';
$config->azure->actionList['delete']['text']       = $lang->azure->delete;
$config->azure->actionList['delete']['hint']       = $lang->azure->delete;
$config->azure->actionList['delete']['ajaxSubmit'] = true;
$config->azure->actionList['delete']['url']        = helper::createLink('azure', 'delete',"azureID={id}") . "#app=devops";

$config->azure->dtable->fieldList['actions']['name']     = 'actions';
$config->azure->dtable->fieldList['actions']['title']    = $lang->actions;
$config->azure->dtable->fieldList['actions']['type']     = 'actions';
$config->azure->dtable->fieldList['actions']['width']    = '160';
$config->azure->dtable->fieldList['actions']['sortType'] = false;
$config->azure->dtable->fieldList['actions']['fixed']    = 'right';
$config->azure->dtable->fieldList['actions']['menu']     = array('edit', 'delete');
$config->azure->dtable->fieldList['actions']['list']     = $config->azure->actionList;
